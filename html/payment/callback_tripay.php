<?php
/**
 * CALLBACK TRIPAY - Handler
 * URL: https://iqrasociety.id/payment/callback_tripay.php
 * Set di Dashboard TriPay > Merchant > Callback URL
 *
 * Verifikasi: X-Callback-Signature = HMAC-SHA256(raw_body, private_key)
 * Event: X-Callback-Event
 */
require_once __DIR__ . '/../includes/auth_middleware.php';

function cb_log($msg) {
    error_log('[payment_callback] ' . str_replace(["\r", "\n"], ' ', $msg));
}

$raw = file_get_contents('php://input');
$callback_sig = $_SERVER['HTTP_X_CALLBACK_SIGNATURE'] ?? '';
$callback_event = $_SERVER['HTTP_X_CALLBACK_EVENT'] ?? '';

$data = json_decode($raw, true);
if (!$data) {
    cb_log("Invalid JSON");
    http_response_code(400);
    exit;
}

// Ambil private key
$keys = [];
$kq = $conn->query("SELECT key_name, key_value FROM gateway_settings");
while ($r = $kq->fetch_assoc()) $keys[$r['key_name']] = $r['key_value'];
$private_key = $keys['tripay_private_key'] ?? '';

// Verifikasi signature
$expected = hash_hmac('sha256', $raw, $private_key);
if ($private_key === '' || !hash_equals($expected, $callback_sig)) {
    cb_log("Signature INVALID");
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
    exit;
}

$merchant_ref = $data['merchant_ref'] ?? '';
$status = strtoupper($data['status'] ?? '');
$reference = $data['reference'] ?? '';

cb_log("Callback: $merchant_ref | status: $status | event: $callback_event");

if ($callback_event !== 'payment_status' || !in_array($status, ['UNPAID', 'PAID', 'EXPIRED', 'FAILED'], true)) {
    http_response_code(422);
    exit(json_encode(['success' => false, 'message' => 'Unsupported event or status']));
}

// Mapping status Tripay -> internal
// Tripay: UNPAID, PAID, EXPIRED, FAILED, REFUND
// transactions.payment_status enum: UNPAID, PAID, EXPIRED, FAILED
$new_status = 'UNPAID';
if ($status === 'PAID') {
    $new_status = 'PAID';
} elseif ($status === 'EXPIRED') {
    $new_status = 'EXPIRED';
} elseif (in_array($status, ['FAILED', 'REFUND'], true)) {
    $new_status = 'FAILED';
}

// donasi_transactions.transaction_status memakai kosakata Midtrans:
// enum: pending, settlement, capture, deny, cancel, expire, failure
$donasi_map = [
    'PAID'   => 'settlement',
    'UNPAID' => 'pending',
    'EXPIRED' => 'expire',
    'FAILED' => 'failure',
    'REFUND' => 'cancel',
];
$donasi_status = $donasi_map[$status] ?? 'pending';

require_once __DIR__ . '/../includes/payment_integrity.php';
try {
    $handled = iqra_apply_purchase($conn, 'tripay', $merchant_ref, $new_status, iqra_tripay_order_amount($data), $reference);
    if (!$handled) {
        // Donation routing requires explicit gateway binding and fee verification.
        // Preserve legacy donation handler until its schema and gateway contract are verified.
        $stmt = $conn->prepare("UPDATE donasi_transactions SET transaction_status = ?, updated_at = NOW() WHERE order_id = ? AND transaction_status NOT IN ('settlement', 'capture') AND payment_type = 'tripay'");
        
        $stmt->bind_param('ss', $donasi_status, $merchant_ref);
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
echo json_encode(['success' => true]);
