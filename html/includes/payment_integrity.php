<?php
require_once __DIR__ . '/earnings_helper.php';
require_once __DIR__ . '/fulfillment_helper.php';

// Compare decimal strings without floating-point rounding.
function iqra_payment_minor($value): string {
    if (!is_string($value) && !is_int($value)) throw new DomainException('Invalid amount');
    if (!preg_match('/\A([0-9]{1,15})(?:\.([0-9]{1,2}))?\z/', (string)$value, $m)) throw new DomainException('Invalid amount');
    return ltrim($m[1] . str_pad($m[2] ?? '', 2, '0'), '0') ?: '0';
}

function iqra_apply_purchase(mysqli $conn, string $gateway, string $ref, string $status, $amount, string $reference = ''): bool {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->begin_transaction();
    try {
        $st = $conn->prepare('SELECT id, user_id, amount, payment_status, payment_gateway, reference_id, item_type FROM transactions WHERE merchant_ref = ? FOR UPDATE');
        $st->bind_param('s', $ref);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        if (!$rows) {
            $conn->rollback();
            return false;
        }
        if (count($rows) !== 1) throw new DomainException('Ambiguous order');
        $t = $rows[0];
        if ($t['payment_gateway'] !== $gateway || iqra_payment_minor($t['amount']) !== iqra_payment_minor($amount)) throw new DomainException('Order mismatch');
        if ($gateway === 'tripay' && ($reference === '' || $reference !== $t['reference_id'])) throw new DomainException('Reference mismatch');
        if (!in_array($t['item_type'], ['kelas', 'buku'], true)) throw new DomainException('Unsupported purchase');
        if ($t['payment_status'] === 'PAID') {
            // Historical paid rows require separate reconciliation; do not replay earnings blindly.
            $conn->commit();
            return true;
        }
        if ($status !== 'PAID' && $t['payment_status'] !== 'UNPAID') {
            $conn->commit();
            return true;
        }
        $st = $conn->prepare('UPDATE transactions SET payment_status = ?, updated_at = NOW() WHERE id = ?');
        $st->bind_param('si', $status, $t['id']);
        $st->execute();
        $st->close();
        if ($status === 'PAID') {
            earn_record($conn, $ref);
            if (!iqra_fulfill_paid($conn, $ref)) throw new RuntimeException('Fulfillment failed');
        }
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
