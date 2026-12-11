<?php
/**
 * CALLBACK MIDTRANS - HTTP Notification Handler
 * URL: https://iqrasociety.id/payment/callback_midtrans.php
 * Set di Dashboard Midtrans > Settings > Configuration > Payment Notification URL
 *
 * Verifikasi: signature_key = SHA512(order_id + status_code + gross_amount + server_key)
 */
require_once __DIR__ . '/../includes/auth_middleware.php';

// Log untuk debugging
function cb_log($msg) {
    error_log('[payment_callback] ' . str_replace(["\r", "\n"], ' ', $msg));
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    cb_log("Invalid JSON");
    http_response_code(400);
    exit;
}

$order_id = $data['order_id'] ?? '';
$status_code = $data['status_code'] ?? '';
$gross_amount = $data['gross_amount'] ?? '';
$signature_key = $data['signature_key'] ?? '';
$transaction_status = $data['transaction_status'] ?? '';
$fraud_status = $data['fraud_status'] ?? '';

cb_log("Notif: $order_id | status: $transaction_status | fraud: $fraud_status");

// Ambil server key
$keys = [];
$kq = $conn->query("SELECT key_name, key_value FROM gateway_settings");
while ($r = $kq->fetch_assoc()) $keys[$r['key_name']] = $r['key_value'];
$server_key = $keys['midtrans_server_key'] ?? '';

// Verifikasi signature
$expected = hash('sha512', $order_id . $status_code . $gross_amount . $server_key);
if ($server_key === '' || !is_string($signature_key) || !hash_equals($expected, $signature_key)) {
    cb_log("Signature INVALID untuk $order_id");
    http_response_code(403);
    echo "Invalid signature";
    exit;
}

// Tentukan status baru
$new_status = null;
if ($transaction_status === 'capture') {
    if ($fraud_status !== 'accept') {
        http_response_code(200);
        exit('Review required');
    }
    $new_status = 'PAID';
} elseif ($transaction_status === 'settlement') {
    $new_status = 'PAID';
} elseif ($transaction_status === 'pending') {
    $new_status = 'UNPAID';
} elseif (in_array($transaction_status, ['deny', 'cancel', 'expire'], true)) {
    $new_status = 'FAILED';
}

if ($new_status === null) { http_response_code(422); exit('Unsupported status'); }

require_once __DIR__ . '/../includes/payment_integrity.php';
try {
    $handled = iqra_apply_purchase($conn, 'midtrans', $order_id, $new_status, $gross_amount);
    if (!$handled) {
        // Donation routing requires explicit gateway binding and fee verification.
        // Preserve legacy donation handler until its schema and gateway contract are verified.
        $stmt = $conn->prepare("UPDATE donasi_transactions SET transaction_status = ?, updated_at = NOW() WHERE order_id = ? AND transaction_status NOT IN ('settlement', 'capture') AND (payment_type IS NULL OR payment_type <> 'tripay')");
        $donasi_status = ['PAID' => 'settlement', 'UNPAID' => 'pending', 'FAILED' => 'failure'][$new_status];
        $stmt->bind_param('ss', $donasi_status, $order_id);
        $stmt->execute();
        $stmt->close();
    }
} catch (DomainException $e) {
    http_response_code(409);
    exit('Payment requires reconciliation');
} catch (Throwable $e) {
    error_log('[payment_callback] processing failed: ' . get_class($e));
    http_response_code(503);
    exit('Retry required');
}
http_response_code(200);
echo "OK";
