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

function iqra_tripay_order_amount(array $data): string {
    // TriPay closed payment: total_amount includes customer fee.
    // Fail closed if fee metadata is absent; confirm with sandbox fixtures before release.
    $total = iqra_payment_minor($data['total_amount'] ?? null);
    $fee = iqra_payment_minor($data['fee_customer'] ?? null);
    $net = (int)$total - (int)$fee;
    if ($net <= 0) throw new DomainException('Invalid Tripay amount');
    return intdiv($net, 100) . '.' . str_pad((string)($net % 100), 2, '0', STR_PAD_LEFT);
}

function iqra_apply_donation(mysqli $conn, string $gateway, string $ref, string $status, $amount, string $reference = ''): bool {
    $conn->begin_transaction();
    try {
        $st = $conn->prepare('SELECT order_id, amount, payment_type, transaction_status FROM donasi_transactions WHERE order_id = ? FOR UPDATE');
        $st->bind_param('s', $ref);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        if (count($rows) !== 1) throw new DomainException('Unknown or ambiguous donation');
        $d = $rows[0];
        // Legacy Midtrans donation rows were created with NULL payment_type.
        // Require explicit migration before accepting those rows.
        if ($d['payment_type'] !== $gateway || iqra_payment_minor($d['amount']) !== iqra_payment_minor($amount)) throw new DomainException('Donation mismatch');
        if ($gateway === 'tripay') {
            $st = $conn->prepare("SELECT gateway_reference FROM gateway_creation_attempts WHERE order_ref=? AND gateway='tripay' AND order_kind='donation' AND state='created' FOR UPDATE");
            $st->bind_param('s', $ref);
            $st->execute();
            $attempt = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$attempt || $reference === '' || $attempt['gateway_reference'] !== $reference) throw new DomainException('Donation reference mismatch');
        }
        if (!in_array($d['transaction_status'], ['settlement', 'capture'], true) &&
            ($status === 'settlement' || $d['transaction_status'] === 'pending')) {
            $st = $conn->prepare('UPDATE donasi_transactions SET transaction_status = ?, updated_at = NOW() WHERE order_id = ?');
            $st->bind_param('ss', $status, $ref);
            $st->execute();
            $st->close();
        }
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
