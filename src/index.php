<?php
require_once 'allocation_service.php';
$conn = get_db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $check = verify_level100_applicant($conn, $_POST['applicant_id'] ?? '');
    if ($check['ok']) {
        $_SESSION['applicant'] = $check['applicant'];
        header('Location: dashboard.php');
        exit;
    }
    $error = $check['message'];
}

$fallbackLogo = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" fill="%231b4d22" stroke="%23fbc02d" stroke-width="4"/><text x="50%" y="55%" dominant-baseline="middle" text-anchor="middle" fill="%23fbc02d" font-family="sans-serif" font-size="16" font-weight="bold">OWII</text></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(HALL_NAME) ?> — Level 100 Room Booking Portal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <div class="brand-wrapper">
            <img src="<?= e(HALL_LOGO_URL) ?>" alt="Opoku Ware II Hall Logo" class="hall-logo" onerror="this.onerror=null;this.src='<?= e($fallbackLogo) ?>';">
            <div class="brand-text">
                <h1><?= e(HALL_NAME) ?></h1>
                <span><?= e(HALL_CAMPUS) ?> &bull; ROOM BOOKING</span>
            </div>
        </div>
        <nav class="nav-group">
            <a href="admin.php" class="nav-link">Hall Administration</a>
        </nav>
    </div>
</header>

<main class="container auth-wrapper">
    <section class="card auth-card">
        <img src="<?= e(HALL_LOGO_URL) ?>" alt="Opoku Ware II Hall Crest" class="auth-logo" onerror="this.onerror=null;this.src='<?= e($fallbackLogo) ?>';">
        <span class="badge">Level 100 Freshers Only</span>
        <h1>Room Booking Portal</h1>
        <p class="muted">Enter your Applicant ID to verify eligibility, browse Blocks A–G, pay hall fees, and generate your room allocation.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php" class="form-stack">
            <label for="applicant_id">Applicant ID</label>
            <input type="text" id="applicant_id" name="applicant_id" placeholder="e.g. APP2026001" required autofocus>
            <button type="submit" class="btn btn-primary btn-full">Verify Applicant ID</button>
        </form>

        <div style="margin-top: 1.5rem; text-align: left; font-size: 0.82rem; background: #f0f7ed; padding: 0.75rem; border-radius: 6px; border: 1px solid var(--border);">
            <strong>Test Applicant IDs:</strong>
            <ul style="margin-left: 1.1rem; margin-top: 0.25rem;">
                <li><code>APP2026001</code> — Level 100 (Eligible)</li>
                <li><code>APP2026002</code> — Level 100 (Eligible)</li>
                <li><code>APP2025999</code> — Level 200 (Access Denied)</li>
            </ul>
        </div>
    </section>
</main>
</body>
</html>