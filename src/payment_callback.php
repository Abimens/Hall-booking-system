<?php
require_once 'config.php';
require_once 'allocation_service.php';
require_once 'hubtel_service.php';

$conn = get_db();

$reference = trim((string)(
    $_GET['ref']
    ?? $_GET['clientReference']
    ?? $_GET['reference']
    ?? $_POST['ref']
    ?? $_POST['clientReference']
    ?? $_POST['reference']
    ?? ($_SESSION['pending_payment_ref'] ?? '')
));

$cancelled = isset($_GET['cancelled']);

if ($reference === '') {
    $_SESSION['flash_error'] = 'Missing payment reference.';
    header('Location: dashboard.php');
    exit;
}

if ($cancelled) {
    unset($_SESSION['pending_payment_ref']);
    $_SESSION['flash_error'] = 'Payment was cancelled before completion.';
    header('Location: dashboard.php');
    exit;
}

$verify = hubtel_verify_payment_status($reference);
if (!$verify['ok'] || !$verify['paid']) {
    $_SESSION['flash_error'] = 'Payment not yet confirmed by Hubtel (Status: ' . ($verify['status'] ?? 'pending') . ').';
    header('Location: dashboard.php');
    exit;
}

$result = finalize_booking_and_notify($conn, $reference, json_encode($verify['raw'] ?? []));
if ($result['ok']) {
    unset($_SESSION['pending_payment_ref']);
    $smsNote = !empty($result['sms']['ok'])
        ? ' SMS confirmation sent.'
        : ' (SMS note: ' . ($result['sms']['message'] ?? 'not sent') . ')';
    $_SESSION['flash_success'] = 'Payment confirmed! Allocated Room: ' . ($result['room_number'] ?? '') . '.' . $smsNote;
} else {
    $_SESSION['flash_error'] = $result['message'] ?? 'Allocation failed.';
}

header('Location: dashboard.php');
exit;