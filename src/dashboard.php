<?php
require_once 'allocation_service.php';

if (empty($_SESSION['applicant'])) {
    header('Location: index.php');
    exit;
}

$conn = get_db();
$applicant = $_SESSION['applicant'];
$applicantDbId = (int)($applicant['id'] ?? 0);

$confirmed = null;
if (function_exists('get_confirmed_booking')) {
   $confirmed = get_confirmed_booking($conn, $applicantDbId, (string)($applicant['applicant_id'] ?? ''));
}
$blocks = $conn->query("
    SELECT b.id, b.block_code, b.block_name, b.description, b.price, b.default_capacity,
           COUNT(r.id) AS total_rooms,
           COALESCE(SUM(GREATEST(r.capacity - r.occupied_count, 0)), 0) AS remaining_spaces
    FROM blocks b
    LEFT JOIN rooms r ON r.block_id = b.id
    GROUP BY b.id
    ORDER BY b.block_code ASC
")->fetch_all(MYSQLI_ASSOC);

$roomNumber = trim((string)($confirmed['room_number'] ?? ''));
if ($roomNumber === '') {
    $roomNumber = 'Pending Assignment';
}

$blockName = (string)($confirmed['block_name'] ?? $confirmed['block_code'] ?? 'Hall Block');
$capacity = (int)($confirmed['capacity'] ?? $confirmed['default_capacity'] ?? 0);
$amountPaid = (float)($confirmed['amount'] ?? $confirmed['price'] ?? 0);
$receiptRef = (string)($confirmed['reference'] ?? '');
$allocationDate = (string)($confirmed['paid_at'] ?? $confirmed['created_at'] ?? date('Y-m-d H:i:s'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Allocation Dashboard — <?= e(HALL_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <div class="brand-wrapper">
            <img src="<?= e(HALL_LOGO_URL) ?>" alt="Hall Logo" class="hall-logo" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2250%22 height=%2250%22 viewBox=%220 0 100 100%22><circle cx=%2250%22 cy=%2250%22 r=%2246%22 fill=%22%231b4d22%22 stroke=%22%23fbc02d%22 stroke-width=%224%22/><text x=%2250%25%22 y=%2255%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%23fbc02d%22 font-family=%22sans-serif%22 font-size=%2216%22 font-weight=%22bold%22>OWII</text></svg>'">
            <div class="brand-text">
                <h1><?= e(HALL_NAME) ?></h1>
                <span><?= e(HALL_CAMPUS) ?></span>
            </div>
        </div>
        <nav class="nav-group">
            <div class="nav-user-badge">
                <span>Verified Fresh: <strong><?= e($applicant['full_name'] ?? '') ?></strong> (L100)</span>
            </div>
            <a href="logout.php" class="nav-link">Logout</a>
        </nav>
    </div>
</header>

<main class="container page-content">
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="alert alert-success"><?= e($_SESSION['flash_success']) ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-error"><?= e($_SESSION['flash_error']) ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if ($confirmed): ?>
        <section class="card slip-card">
            <div class="slip-header">
                <div>
                    <span class="badge badge-success">Room Generated &amp; Confirmed</span>
                    <h1>Accommodation Allocation Slip</h1>
                    <p class="muted"><?= e(HALL_NAME) ?> &bull; <?= e(HALL_CAMPUS) ?></p>
                </div>
                <button type="button" onclick="window.print()" class="btn btn-secondary">Print Allocation Slip</button>
            </div>

            <div class="room-highlight">
                <span class="room-label">Generated Room Number</span>
                <div class="room-code"><?= e($roomNumber) ?></div>
                <span class="muted"><?= e($blockName) ?> &bull; Capacity: <?= $capacity ?> Students</span>
            </div>

            <div class="details-grid">
                <div class="details-item"><span>Student Name</span><strong><?= e($applicant['full_name'] ?? '') ?></strong></div>
                <div class="details-item"><span>Applicant ID</span><strong><?= e($applicant['applicant_id'] ?? '') ?></strong></div>
                <div class="details-item"><span>Program</span><strong><?= e($applicant['program'] ?? '') ?></strong></div>
                <div class="details-item"><span>Amount Paid</span><strong>GHS <?= number_format($amountPaid, 2) ?></strong></div>
                <div class="details-item"><span>Receipt Reference</span><strong><?= e($receiptRef) ?></strong></div>
                <div class="details-item"><span>Allocation Date</span><strong><?= e($allocationDate) ?></strong></div>
            </div>
        </section>
    <?php else: ?>
        <div class="welcome-banner">
            <div class="welcome-info">
                <h2>Welcome, <?= e($applicant['full_name'] ?? '') ?>!</h2>
                <p class="muted">Select your preferred block across Blocks A–G. Your room number is generated automatically upon payment confirmation.</p>
            </div>
            <span class="motto-badge">Motto: <?= e(HALL_MOTTO) ?></span>
        </div>

        <div class="blocks-grid">
            <?php foreach ($blocks as $block): ?>
                <?php $spaces = (int)($block['remaining_spaces'] ?? 0); ?>
                <article class="card block-card">
                    <div class="block-top">
                        <span class="block-tag">BLOCK <?= e($block['block_code'] ?? '') ?></span>
                        <span class="price-tag">GHS <?= number_format((float)($block['price'] ?? 0), 2) ?></span>
                    </div>
                    <h3><?= e($block['block_name'] ?? '') ?></h3>
                    <p class="muted"><?= e($block['description'] ?? '') ?></p>
                    <ul class="block-meta">
                        <li>Rooms: <strong><?= (int)($block['total_rooms'] ?? 0) ?></strong></li>
                        <li>Available Bed Spaces: <strong style="color: var(--primary);"><?= $spaces ?></strong></li>
                    </ul>

                    <?php if ($spaces > 0): ?>
                        <form method="POST" action="initiate_payment.php">
                            <input type="hidden" name="block_id" value="<?= (int)($block['id'] ?? 0) ?>">
                            <button type="submit" class="btn btn-primary btn-full">Proceed to Pay GHS <?= number_format((float)($block['price'] ?? 0), 2) ?></button>
                        </form>
                    <?php else: ?>
                        <button type="button" class="btn btn-disabled btn-full" disabled>Block Full</button>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>