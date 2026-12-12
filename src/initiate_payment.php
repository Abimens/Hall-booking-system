<?php
require_once 'config.php';
require_once 'allocation_service.php';
require_once 'hubtel_service.php';

$applicant = $_SESSION['applicant'] ?? $_SESSION['verified_applicant'] ?? null;
if (empty($applicant)) {
    header('Location: index.php');
    exit;
}

$conn = get_db();
$blockId = (int)($_POST['block_id'] ?? $_GET['block_id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM blocks WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $blockId);
$stmt->execute();
$block = $stmt->get_result()->fetch_assoc();

if (!$block) {
    $_SESSION['flash_error'] = 'Selected hall block was not found.';
    header('Location: dashboard.php');
    exit;
}

$blockCode = (string)($block['block_code'] ?? $block['code'] ?? 'BLK');
$amount = (float)($block['price'] ?? $block['fee'] ?? $block['amount'] ?? 0);
$reference = 'OWII-' . preg_replace('/[^A-Za-z0-9]/', '', (string)($applicant['applicant_id'] ?? $applicant['id'])) . '-' . time() . rand(10, 99);

$bookingCols = as_table_columns($conn, 'bookings');
$paymentCols = as_table_columns($conn, 'payments');
$appCol = as_pick_col($bookingCols, ['applicant_db_id', 'applicant_id', 'student_id', 'user_id']);
$isIntAppCol = ($appCol && isset($bookingCols[$appCol]))
    ? (strpos(strtolower($bookingCols[$appCol]['Type']), 'int') !== false)
    : false;
$appVal = $isIntAppCol ? (int)$applicant['id'] : (string)($applicant['applicant_id'] ?? $applicant['id']);
$appBindType = $isIntAppCol ? 'i' : 's';

$conn->begin_transaction();
try {
    $bStmt = $conn->prepare("INSERT INTO bookings (`{$appCol}`, block_id, status) VALUES (?, ?, 'pending')");
    $bStmt->bind_param($appBindType . 'i', $appVal, $blockId);
    $bStmt->execute();
    $bookingId = (int)$conn->insert_id;

    $pStatusCol = as_pick_col($paymentCols, ['gateway_status', 'status', 'payment_status']) ?? 'gateway_status';
    $pStmt = $conn->prepare("INSERT INTO payments (booking_id, reference, amount, `{$pStatusCol}`) VALUES (?, ?, ?, 'pending')");
    $pStmt->bind_param("isd", $bookingId, $reference, $amount);
    $pStmt->execute();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Could not initialize booking: ' . $e->getMessage();
    header('Location: dashboard.php');
    exit;
}

$_SESSION['pending_payment_ref'] = $reference;

$rawPhone = (string)($applicant['phone'] ?? $applicant['phone_number'] ?? $applicant['mobile'] ?? '');
$phone = (defined('HUBTEL_MODE') && HUBTEL_MODE === 'sandbox') ? '0240000001' : $rawPhone;

$init = hubtel_initiate_payment(
    $reference,
    $amount,
    HALL_NAME . ' Block ' . $blockCode . ' Fee',
    (string)($applicant['full_name'] ?? ''),
    $phone
);

if (!$init['ok'] || empty($init['checkout_url'])) {
    $_SESSION['flash_error'] = 'Hubtel Checkout error: ' . ($init['message'] ?? 'Unable to start payment.');
    header('Location: dashboard.php');
    exit;
}

header('Location: ' . $init['checkout_url']);
exit;