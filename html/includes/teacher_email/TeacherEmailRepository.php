<?php
// Akses tabel teacher_email_accounts (prepared statement mysqli).

final class TeacherEmailRepository
{
    /** Status yang masih mengikat satu pengajar (bukan riwayat final). */
    public const NON_FINAL = [
        'pending', 'approved_waiting_password', 'provisioning',
        'provisioning_failed', 'active', 'reset_approved_waiting_password',
        'resetting', 'suspending', 'reactivating', 'needs_reconciliation',
        'suspended',
    ];

    /**
     * Kait simulasi kegagalan simpan lokal untuk tes rekonsiliasi.
     * Hanya berfungsi bila konstanta TEACHER_EMAIL_TEST_MODE === true;
     * tidak pernah aktif di produksi.
     */
    public bool $simulateCompleteFailureOnce = false;

    /** Kait simulasi kegagalan markApiSucceeded untuk tes. */
    public bool $simulateMarkApiSucceededFailureOnce = false;

    /**
     * Kait fault injection tes: query pencatatan/finalisasi benar-benar
     * melempar mysqli_sql_exception (bukan mengembalikan false), meniru
     * mysqli_report STRICT saat koneksi/DB bermasalah sesudah API sukses.
     * Hanya berfungsi bila TEACHER_EMAIL_TEST_MODE === true.
     */
    public bool $simulateMarkApiSucceededExceptionOnce = false;
    public bool $simulateCompleteExceptionOnce = false;
    public bool $simulateNeedsReconciliationExceptionOnce = false;

    public function __construct(private mysqli $conn) {}

    private function testMode(): bool
    {
        return defined('TEACHER_EMAIL_TEST_MODE') && TEACHER_EMAIL_TEST_MODE === true;
    }

    private function throwSimulatedSqlException(string $where): void
    {
        throw new mysqli_sql_exception(
            'Simulasi SQL exception tes pada ' . $where . ': koneksi database terputus'
        );
    }

    public function tableExists(): bool
    {
        $r = $this->conn->query("SHOW TABLES LIKE 'teacher_email_accounts'");
        return $r !== false && $r->num_rows > 0;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM teacher_email_accounts WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function findByEmail(string $emailAddress): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM teacher_email_accounts WHERE email_address = ?');
        $stmt->bind_param('s', $emailAddress);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function findNonFinalForUser(int $userId): ?array
    {
        $in = "'" . implode("','", self::NON_FINAL) . "'";
        $stmt = $this->conn->prepare(
            "SELECT * FROM teacher_email_accounts WHERE user_id = ? AND status IN ($in) ORDER BY id DESC LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function latestForUser(int $userId): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM teacher_email_accounts WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** Role terkini user dari DB (bukan session), untuk cek role revocation. */
    public function userRole(int $userId): ?string
    {
        $stmt = $this->conn->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? (string)$row['role'] : null;
    }

    public function insert(int $userId, string $localPart, string $emailAddress, string $provider): int
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO teacher_email_accounts
                (user_id, local_part, email_address, provider, status, requested_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, \'pending\', NOW(), NOW(), NOW())'
        );
        $stmt->bind_param('isss', $userId, $localPart, $emailAddress, $provider);
        $stmt->execute();
        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    /**
     * Bangun klausa SET dari $fields (kolom => string|int|null|'NOW()'|
     * ['raw' => 'SQL literal internal']).
     * @return array{0:string,1:string,2:array}
     */
    private function buildSets(array $fields): array
    {
        $sets = [];
        $types = '';
        $values = [];
        foreach ($fields as $column => $value) {
            if (!preg_match('/^[a-z_]+$/', $column)) {
                throw new InvalidArgumentException('Kolom tidak valid: ' . $column);
            }
            if ($value === null) {
                $sets[] = $column . ' = NULL';
            } elseif ($value === 'NOW()') {
                $sets[] = $column . ' = NOW()';
            } elseif (is_array($value) && isset($value['raw'])) {
                $sets[] = $column . ' = ' . $value['raw'];
            } else {
                $sets[] = $column . ' = ?';
                $types .= is_int($value) ? 'i' : 's';
                $values[] = $value;
            }
        }
        return [implode(', ', $sets), $types, $values];
    }

    private function runUpdate(string $sql, string $types, array $values): bool
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    public function transition(
        int $id,
        array $from,
        string $to,
        array $fields = [],
        string $extraWhere = '',
        string $extraTypes = '',
        array $extraValues = []
    ): bool {
        [$setSql, $types, $values] = $this->buildSets(array_merge(
            ['status' => $to, 'updated_at' => 'NOW()'],
            $fields
        ));
        $in = "'" . implode("','", array_map(
            static fn($s) => preg_replace('/[^a-z_]/', '', $s),
            $from
        )) . "'";
        $sql = "UPDATE teacher_email_accounts SET $setSql WHERE id = ? AND status IN ($in)";
        $types .= 'i';
        $values[] = $id;
        if ($extraWhere !== '') {
            $sql .= ' AND (' . $extraWhere . ')';
            $types .= $extraTypes;
            $values = array_merge($values, $extraValues);
        }
        return $this->runUpdate($sql, $types, $values);
    }

    public function updateWhere(
        int $id,
        array $fields,
        string $extraWhere,
        string $extraTypes = '',
        array $extraValues = []
    ): bool {
        [$setSql, $types, $values] = $this->buildSets(array_merge(
            ['updated_at' => 'NOW()'],
            $fields
        ));
        $sql = "UPDATE teacher_email_accounts SET $setSql WHERE id = ? AND ($extraWhere)";
        $types .= 'i' . $extraTypes;
        $values = array_merge($values, [$id], $extraValues);
        return $this->runUpdate($sql, $types, $values);
    }

    /**
     * Klaim operasi provider secara atomik: satu pemenang saja.
     * Syarat: status termasuk $from dan belum ada operasi berjalan.
     * Klaim kedaluwarsa TIDAK diambil alih di sini; hanya lewat
     * rekonsiliasi admin.
     */
    public function claimOperation(
        int $id,
        array $from,
        string $toStatus,
        string $operationId,
        string $operationType,
        int $actorId,
        array $fields = []
    ): bool {
        return $this->transition($id, $from, $toStatus, array_merge($fields, [
            'operation_id' => $operationId,
            'operation_type' => $operationType,
            'operation_status' => 'claimed',
            'operation_actor_id' => $actorId,
            'operation_claimed_at' => 'NOW()',
            'operation_expires_at' => ['raw' => 'DATE_ADD(NOW(), INTERVAL 10 MINUTE)'],
            'operation_result_provider_user_id' => null,
            'operation_result_status' => null,
            'operation_api_succeeded' => 0,
            'last_operation' => $operationType,
            'last_error_code' => null,
            'last_error_message' => null,
        ]), 'operation_id IS NULL');
    }

    /** Catat hasil API sukses sebelum finalisasi lokal. */
    public function markApiSucceeded(int $id, string $operationId, ?string $providerUserId, ?string $resultStatus): bool
    {
        if ($this->simulateMarkApiSucceededExceptionOnce && $this->testMode()) {
            $this->simulateMarkApiSucceededExceptionOnce = false;
            $this->throwSimulatedSqlException('markApiSucceeded');
        }
        if ($this->simulateMarkApiSucceededFailureOnce && $this->testMode()) {
            $this->simulateMarkApiSucceededFailureOnce = false;
            return false;
        }
        return $this->updateWhere($id, [
            'operation_status' => 'api_succeeded',
            'operation_api_succeeded' => 1,
            'operation_result_provider_user_id' => $providerUserId,
            'operation_result_status' => $resultStatus,
        ], 'operation_id = ? AND operation_status = \'claimed\'', 's', [$operationId]);
    }

    public static function clearedOperationFields(): array
    {
        return [
            'operation_id' => null,
            'operation_type' => null,
            'operation_status' => null,
            'operation_actor_id' => null,
            'operation_claimed_at' => null,
            'operation_expires_at' => null,
            'operation_result_provider_user_id' => null,
            'operation_result_status' => null,
            'operation_api_succeeded' => 0,
        ];
    }

    /**
     * Finalisasi operasi: hanya pemilik operation_id yang sama boleh
     * menyelesaikan. False = klaim bukan miliknya / simpan gagal;
     * pemanggil wajib masuk needs_reconciliation.
     */
    public function completeOperation(
        int $id,
        array $from,
        string $toStatus,
        string $operationId,
        array $fields = []
    ): bool {
        if ($this->simulateCompleteExceptionOnce && $this->testMode()) {
            $this->simulateCompleteExceptionOnce = false;
            $this->throwSimulatedSqlException('completeOperation');
        }
        if ($this->simulateCompleteFailureOnce && $this->testMode()) {
            $this->simulateCompleteFailureOnce = false;
            return false;
        }
        return $this->transition(
            $id,
            $from,
            $toStatus,
            array_merge($fields, self::clearedOperationFields()),
            'operation_id = ?',
            's',
            [$operationId]
        );
    }

    /**
     * Tandai perlu rekonsiliasi; operation_id dipertahankan.
     * $fields opsional: bukti hasil API (operation_api_succeeded, result
     * provider id/status) yang belum sempat tercatat karena query
     * pencatatan sebelumnya gagal/melempar exception.
     */
    public function markNeedsReconciliation(
        int $id,
        array $from,
        string $operationId,
        string $errorCode,
        string $errorMessage,
        array $fields = []
    ): bool {
        if ($this->simulateNeedsReconciliationExceptionOnce && $this->testMode()) {
            $this->simulateNeedsReconciliationExceptionOnce = false;
            $this->throwSimulatedSqlException('markNeedsReconciliation');
        }
        return $this->transition($id, $from, 'needs_reconciliation', array_merge([
            // Hasil API yang sudah tercatat sukses tidak ditimpa: rekonsiliasi
            // reset membutuhkannya untuk membedakan sukses vs tidak diketahui.
            'operation_status' => ['raw' => "CASE WHEN operation_status = 'api_succeeded' "
                . "THEN operation_status ELSE 'needs_reconciliation' END"],
            'last_error_code' => $errorCode,
            'last_error_message' => substr($errorMessage, 0, 500),
        ], $fields), 'operation_id = ?', 's', [$operationId]);
    }

    /**
     * Klaim rekonsiliasi secara atomik untuk SATU admin.
     *
     * operation_id dirotasi ke lease rekonsiliasi baru ($newOperationId)
     * dengan operation_status='reconciling' dan masa berlaku 10 menit.
     * Predikat menuntut operation_id lama persis yang dibaca pemanggil,
     * sehingga admin kedua yang membaca record yang sama selalu kalah:
     * operation_id sudah berubah. Rekonsiliasi yang sedang berjalan
     * (reconciling belum kedaluwarsa) tidak dapat diambil alih; lease
     * kedaluwarsa boleh diklaim ulang. Finalisasi hanya oleh pemilik
     * lease baru lewat completeOperation.
     */
    public function claimReconciliation(
        int $id,
        string $expectedOperationId,
        string $newOperationId,
        int $adminId
    ): bool {
        return $this->updateWhere($id, [
            'operation_id' => $newOperationId,
            'operation_status' => 'reconciling',
            'operation_actor_id' => $adminId,
            'operation_claimed_at' => 'NOW()',
            'operation_expires_at' => ['raw' => 'DATE_ADD(NOW(), INTERVAL 10 MINUTE)'],
        ], "operation_id = ? AND ("
            . "(status = 'needs_reconciliation' AND (operation_status IS NULL "
            . "OR operation_status <> 'reconciling' OR operation_expires_at < NOW())) "
            . "OR (status IN ('provisioning','resetting','suspending','reactivating') "
            . "AND operation_expires_at < NOW()))",
            's', [$expectedOperationId]);
    }

    /**
     * Lepas lease rekonsiliasi tanpa finalisasi (pemeriksaan provider
     * gagal / konflik menunggu konfirmasi): record kembali
     * needs_reconciliation dan lease langsung kedaluwarsa agar admin
     * berikutnya dapat mengklaim. Hanya pemilik lease yang dapat melepas.
     * operation_status api_succeeded dipertahankan.
     */
    public function releaseReconciliationClaim(int $id, string $operationId): bool
    {
        return $this->transition($id, [
            'needs_reconciliation', 'provisioning', 'resetting', 'suspending', 'reactivating',
        ], 'needs_reconciliation', [
            'operation_status' => ['raw' => "CASE WHEN operation_status = 'api_succeeded' "
                . "THEN operation_status ELSE 'needs_reconciliation' END"],
            'operation_expires_at' => ['raw' => 'DATE_SUB(NOW(), INTERVAL 1 SECOND)'],
        ], "operation_id = ? AND operation_status = 'reconciling'", 's', [$operationId]);
    }

    public function listAll(?string $status = null, int $limit = 200): array
    {
        $sql = 'SELECT t.*, u.fullname, u.username, u.email AS login_email, u.no_hp, u.role AS user_role
                FROM teacher_email_accounts t
                JOIN users u ON u.id = t.user_id';
        if ($status !== null) {
            $sql .= ' WHERE t.status = ?';
        }
        $sql .= ' ORDER BY FIELD(t.status, \'needs_reconciliation\', \'pending\', \'provisioning_failed\','
            . ' \'approved_waiting_password\', \'reset_approved_waiting_password\', \'provisioning\','
            . ' \'resetting\', \'suspending\', \'reactivating\', \'active\', \'suspended\','
            . ' \'rejected\', \'cancelled\', \'closed\'), t.requested_at ASC LIMIT ?';
        $stmt = $this->conn->prepare($sql);
        if ($status !== null) {
            $stmt->bind_param('si', $status, $limit);
        } else {
            $stmt->bind_param('i', $limit);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function countPending(): int
    {
        if (!$this->tableExists()) {
            return 0;
        }
        $r = $this->conn->query(
            "SELECT COUNT(id) FROM teacher_email_accounts
             WHERE status = 'pending' OR reset_requested_at IS NOT NULL
                OR status = 'needs_reconciliation'"
        );
        return $r ? (int)$r->fetch_row()[0] : 0;
    }
}
