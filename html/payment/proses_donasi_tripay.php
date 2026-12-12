<?php
/**
 * PROSES DONASI TRIPAY - Buat transaksi dengan metode pilihan
 */
require_once __DIR__ . '/../includes/auth_middleware.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$order_id = sanitize($input['order_id'] ?? '');
$method = sanitize($input['method'] ?? '');

$stmt = $conn->prepare("SELECT * FROM donasi_transactions WHERE order_id = ? AND payment_type = 'tripay' AND transaction_status = 'pending' LIMIT 1");
$stmt->bind_param("s", $order_id);
$stmt->execute();
$trx = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$trx) { echo json_encode(['success' => false, 'message' => 'Tidak ditemukan.']); exit; }

$keys = [];
$kq = $conn->query("SELECT key_name, key_value FROM gateway_settings WHERE key_name IN ('tripay_merchant_code','tripay_api_key','tripay_private_key')");
while ($r = $kq->fetch_assoc()) $keys[$r['key_name']] = $r['key_value'];

foreach (['tripay_merchant_code','tripay_api_key','tripay_private_key'] as $key) {
    if (empty($keys[$key])) { http_response_code(503); exit(json_encode(['success'=>false])); }
}
$amount = (int)$trx['amount'];
$sig = hash_hmac('sha256', $keys['tripay_merchant_code'] . $order_id . $amount, $keys['tripay_private_key']);
$is_prod = (strpos($keys['tripay_api_key'], 'DEV-') !== 0);
$url = ($is_prod ? 'https://tripay.co.id/api/' : 'https://tripay.co.id/api-sandbox/') . 'transaction/create';

$payload = json_encode([
    'method' => $method, 'merchant_ref' => $order_id, 'amount' => $amount,
    'customer_name' => $trx['donor_name'], 'customer_email' => $trx['donor_email'],
    'order_items' => [['name' => 'Donasi Dakwah', 'price' => $amount, 'quantity' => 1]],
    'expired_time' => time() + 86400, 'signature' => $sig
]);
require_once __DIR__ . '/../includes/gateway_attempt_helper.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    if (!iqra_claim_gateway_attempt($conn, $order_id, 'tripay', 'donation')) {
        http_response_code(409);
        exit(json_encode(['success'=>false,'message'=>'Transaksi sudah diproses atau memerlukan rekonsiliasi.']));
    }
} catch (Throwable $e) {
    http_response_code(503);
    exit(json_encode(['success'=>false]));
}
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $keys['tripay_api_key'], 'Content-Type: application/json'], CURLOPT_TIMEOUT => 20]);
$resp = curl_exec($ch); $http = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
$data = json_decode($resp, true);

if ($http === 200 && ($data['success'] ?? false) && is_string($data['data']['reference'] ?? null) && $data['data']['reference'] !== '') {
    $d = $data['data'];
    try {
        iqra_finish_gateway_attempt($conn, $order_id, 'created', $d['reference']);
    } catch (Throwable $e) {
        error_log('[proses_donasi_tripay] finish gateway attempt failed: ' . get_class($e));
        http_response_code(503);
        exit(json_encode(['success'=>false,'message'=>'Transaksi memerlukan rekonsiliasi.']));
    }
    echo json_encode(['success' => true, 'data' => [
        'pay_code' => $d['pay_code'] ?? '', 'qr_url' => $d['qr_url'] ?? '',
        'reference' => $d['reference'] ?? ''
    ]]);
} else {
    try {
        iqra_finish_gateway_attempt($conn, $order_id, 'uncertain', null);
    } catch (Throwable $e) {
        error_log('[proses_donasi_tripay] finish gateway attempt failed: ' . get_class($e));
    }
    http_response_code(503);
    echo json_encode(['success'=>false,'message'=>'Transaksi memerlukan rekonsiliasi.']);
}
