<?php
require_once 'allocation_service.php';

if (empty($_SESSION['applicant'])) {
    header('Location: index.php');
    exit;
}

$conn = get_db();
$reference = $_GET['reference'] ?? '';

$stmt = $conn->prepare("
    SELECT p.*, b.block_id, bl.block_name, bl.block_code, a.full_name, a.applicant_id
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    JOIN blocks bl ON b.block_id = bl.id
    JOIN eligible_applicants a ON b.applicant_db_id = a.id
    WHERE p.reference = ?
    LIMIT 1
");
$stmt->bind_param("s", $reference);
$stmt->execute();
$tx = $stmt->get_result()->fetch_assoc();

if (!$tx) {
    $_SESSION['flash_error'] = 'Invalid payment reference.';
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Sandbox — <?= e(HALL_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <div class="brand-wrapper">
            <img src="<?= e(HALL_LOGO_URL) ?>" alt="Hall Logo" class="hall-logo" onerror="this.style.display='none'">
            <div class="brand-text">
                <h1><?= e(HALL_NAME) ?></h1>
                <span><?= e(HALL_CAMPUS) ?> &bull; PAYMENT SANDBOX</span>
            </div>
        </div>
    </div>
</header>

<main class="container auth-wrapper">
    <section class="card auth-card">
        <span class="badge">Payment Gateway Sandbox</span>
        <h1>Confirm Hall Fee Payment</h1>
        <p class="muted">Student: <strong><?= e($tx['full_name']) ?></strong> (<?= e($tx['applicant_id']) ?>)</p>

        <div style="text-align: left; background: #f8faf8; border: 1px solid var(--border); border-radius: 8px; padding: 1rem; margin: 1rem 0;">
            <p><strong>Block:</strong> <?= e($tx['block_name']) ?></p>
            <p><strong>Reference:</strong> <code><?= e($tx['reference']) ?></code></p>
            <p><strong>Amount:</strong> GHS <?= number_format((float)$tx['amount'], 2) ?></p>
        </div>

        <div style="display: flex; flex-direction: column; gap: 0.65rem;">
            <a href="payment_callback.php?reference=<?= urlencode($tx['reference']) ?>&sim_status=success" class="btn btn-primary btn-full">
                Simulate Successful Payment &amp; Generate Room
            </a>
            <a href="payment_callback.php?reference=<?= urlencode($tx['reference']) ?>&sim_status=failed" class="btn btn-secondary btn-full">
                Simulate Failed Payment
            </a>
        </div>
    </section>
</main>
</body>
</html>