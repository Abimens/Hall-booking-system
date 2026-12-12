<?php
require_once 'config.php';
require_once 'allocation_service.php';
require_once 'hubtel_service.php';

header('Content-Type: application/json');

$rawBody = file_get_contents('php://input');
$payload = json_decode((string)$rawBody, true);

$reference = trim((string)(
    $payload['Data']['ClientReference']
    ?? $payload['data']['clientReference']
    ?? $payload['ClientReference']
    ?? $_GET['clientReference']
    ?? ''
));

if ($reference === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Missing clientReference']);
    exit;
}

$verify = hubtel_verify_payment_status($reference);
if ($verify['ok'] && $verify['paid']) {
    $res = finalize_booking_and_notify($conn, $reference, (string)$rawBody);
    echo json_encode(['ok' => $res['ok'], 'message' => $res['message'] ?? 'Processed']);
    exit;
}

echo json_encode(['ok' => true, 'status' => $verify['status'] ?? 'received']);