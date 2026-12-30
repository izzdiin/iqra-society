<?php
// Akses tabel teacher_email_accounts (prepared statement mysqli).

final class TeacherEmailRepository
{
    /** Status yang masih mengikat satu pengajar (bukan riwayat final). */
    public const NON_FINAL = [
        'pending', 'approved_waiting_password', 'provisioning',
        'provisioning_failed', 'active', 'reset_approved_waiting_password',
        'suspended',
    ];

    public function __construct(private mysqli $conn) {}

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

    /** Record non-final milik user (pengajuan/mailbox yang sedang berjalan). */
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
     * Ubah status hanya bila status sekarang termasuk $from (penjaga
     * idempotensi/klik ganda). $fields: kolom tambahan => nilai (string|int|null).
     * Mengembalikan true bila baris benar-benar berubah.
     */
    public function transition(int $id, array $from, string $to, array $fields = []): bool
    {
        $sets = ['status = ?', 'updated_at = NOW()'];
        $types = 's';
        $values = [$to];
        foreach ($fields as $column => $value) {
            if (!preg_match('/^[a-z_]+$/', $column)) {
                throw new InvalidArgumentException('Kolom tidak valid: ' . $column);
            }
            if ($value === null) {
                $sets[] = $column . ' = NULL';
            } elseif ($value === 'NOW()') {
                $sets[] = $column . ' = NOW()';
            } else {
                $sets[] = $column . ' = ?';
                $types .= is_int($value) ? 'i' : 's';
                $values[] = $value;
            }
        }
        $in = "'" . implode("','", array_map(
            static fn($s) => preg_replace('/[^a-z_]/', '', $s),
            $from
        )) . "'";
        $sql = 'UPDATE teacher_email_accounts SET ' . implode(', ', $sets)
            . " WHERE id = ? AND status IN ($in)";
        $types .= 'i';
        $values[] = $id;
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return $changed;
    }

    /** Semua record + identitas pengajar, untuk halaman admin. */
    public function listAll(?string $status = null, int $limit = 200): array
    {
        $sql = 'SELECT t.*, u.fullname, u.username, u.email AS login_email, u.no_hp, u.role AS user_role
                FROM teacher_email_accounts t
                JOIN users u ON u.id = t.user_id';
        if ($status !== null) {
            $sql .= ' WHERE t.status = ?';
        }
        $sql .= ' ORDER BY FIELD(t.status, \'pending\', \'provisioning_failed\', \'approved_waiting_password\','
            . ' \'reset_approved_waiting_password\', \'provisioning\', \'active\', \'suspended\','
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
        $r = $this->conn->query("SELECT COUNT(id) FROM teacher_email_accounts WHERE status = 'pending'");
        return $r ? (int)$r->fetch_row()[0] : 0;
    }
}
