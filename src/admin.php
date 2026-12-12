<?php
require_once 'config.php';

if (!defined('ADMIN_PASSCODE')) {
    define('ADMIN_PASSCODE', 'OW2Admin2026');
}

$conn = get_db();
$msg = '';
$err = '';

if (isset($_POST['admin_passcode'])) {
    if ($_POST['admin_passcode'] === ADMIN_PASSCODE) {
        $_SESSION['is_admin'] = true;
    } else {
        $err = 'Invalid Hall Admin passcode.';
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['is_admin']);
    header('Location: admin.php');
    exit;
}

if (!empty($_SESSION['is_admin']) && isset($_POST['add_applicant'])) {
    $appId = strtoupper(trim($_POST['applicant_id'] ?? ''));
    $fullName = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? 'Male';
    $program = trim($_POST['program'] ?? '');
    $level = (int)($_POST['level'] ?? 100);
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($appId && $fullName && $program && $email) {
        $stmt = $conn->prepare(
            "INSERT INTO eligible_applicants (applicant_id, full_name, gender, program, level, email, phone) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssiss", $appId, $fullName, $gender, $program, $level, $email, $phone);
        try {
            $stmt->execute();
            $msg = "Added applicant {$appId} (Level {$level}).";
        } catch (Throwable $ex) {
            $err = "Could not add applicant: " . $ex->getMessage();
        }
    }
}

$fallbackLogo = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" fill="%231b4d22" stroke="%23fbc02d" stroke-width="4"/><text x="50%" y="55%" dominant-baseline="middle" text-anchor="middle" fill="%23fbc02d" font-family="sans-serif" font-size="16" font-weight="bold">OWII</text></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hall Admin — <?= e(HALL_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <div class="brand-wrapper">
            <img src="<?= e(HALL_LOGO_URL) ?>" alt="Opoku Ware II Hall Logo" class="hall-logo" onerror="this.onerror=null;this.src='<?= e($fallbackLogo) ?>';">
            <div class="brand-text">
                <h1><?= e(HALL_NAME) ?></h1>
                <span><?= e(HALL_CAMPUS) ?> &bull; ADMINISTRATION</span>
            </div>
        </div>
        <nav class="nav-group">
            <a href="index.php" class="nav-link">Student Portal</a>
            <?php if (!empty($_SESSION['is_admin'])): ?>
                <a href="admin.php?logout=1" class="nav-link">Logout</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container page-content">
<?php if (empty($_SESSION['is_admin'])): ?>
    <section class="card auth-card" style="margin: 2rem auto;">
        <img src="<?= e(HALL_LOGO_URL) ?>" alt="Opoku Ware II Hall Crest" class="auth-logo" onerror="this.onerror=null;this.src='<?= e($fallbackLogo) ?>';">
        <span class="badge">Hall Management</span>
        <h1>Admin Login</h1>
        <p class="muted">Enter the hall administrator passcode to manage applicants and monitor room occupancy.</p>
        <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
        <form method="POST" class="form-stack">
            <label for="admin_passcode">Admin Passcode</label>
            <input type="password" id="admin_passcode" name="admin_passcode" required autofocus>
            <button type="submit" class="btn btn-primary btn-full">Access Dashboard</button>
        </form>
    </section>
<?php else: ?>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

    <h1>Occupancy Summary (Blocks A – G)</h1>
    <?php
    $summary = $conn->query("
        SELECT b.block_code, b.block_name, b.price,
               COUNT(r.id) AS total_rooms,
               COALESCE(SUM(r.capacity), 0) AS total_beds,
               COALESCE(SUM(r.occupied_count), 0) AS occupied_beds
        FROM blocks b
        LEFT JOIN rooms r ON r.block_id = b.id
        GROUP BY b.id
        ORDER BY b.block_code ASC
    ")->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Block</th>
                    <th>Price (GHS)</th>
                    <th>Rooms</th>
                    <th>Total Spaces</th>
                    <th>Occupied</th>
                    <th>Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($summary as $row): ?>
                    <tr>
                        <td><strong><?= e($row['block_name']) ?></strong></td>
                        <td><?= number_format((float)$row['price'], 2) ?></td>
                        <td><?= (int)$row['total_rooms'] ?></td>
                        <td><?= (int)$row['total_beds'] ?></td>
                        <td><?= (int)$row['occupied_beds'] ?></td>
                        <td><?= (int)$row['total_beds'] - (int)$row['occupied_beds'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2>Add Applicant Record</h2>
    <div class="card">
        <form method="POST" class="grid-form">
            <input type="hidden" name="add_applicant" value="1">
            <input type="text" name="applicant_id" placeholder="Applicant ID (e.g. APP2026010)" required>
            <input type="text" name="full_name" placeholder="Full Name" required>
            <select name="gender">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            <input type="text" name="program" placeholder="Program (e.g. BSc. IT)" required>
            <select name="level">
                <option value="100" selected>Level 100 (Eligible)</option>
                <option value="200">Level 200 (Blocked)</option>
            </select>
            <input type="email" name="email" placeholder="Student Email" required>
            <input type="text" name="phone" placeholder="Phone Number" required>
            <button type="submit" class="btn btn-primary">Save Applicant</button>
        </form>
    </div>

    <h2>Confirmed Room Allocations</h2>
    <?php
    $allocs = $conn->query("
        SELECT a.applicant_id, a.full_name, a.program, bl.block_name, r.room_number, p.amount, p.reference, p.paid_at
        FROM bookings b
        JOIN eligible_applicants a ON b.applicant_db_id = a.id
        JOIN blocks bl ON b.block_id = bl.id
        JOIN rooms r ON b.room_id = r.id
        JOIN payments p ON p.booking_id = b.id AND p.gateway_status = 'success'
        WHERE b.status = 'confirmed'
        ORDER BY p.paid_at DESC
    ")->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Applicant ID</th>
                    <th>Name</th>
                    <th>Program</th>
                    <th>Block</th>
                    <th>Generated Room</th>
                    <th>Paid (GHS)</th>
                    <th>Reference</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allocs)): ?>
                    <tr><td colspan="7" class="muted">No confirmed room allocations yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($allocs as $al): ?>
                        <tr>
                            <td><code><?= e($al['applicant_id']) ?></code></td>
                            <td><?= e($al['full_name']) ?></td>
                            <td><?= e($al['program']) ?></td>
                            <td><?= e($al['block_name']) ?></td>
                            <td><strong><?= e($al['room_number']) ?></strong></td>
                            <td><?= number_format((float)$al['amount'], 2) ?></td>
                            <td><code><?= e($al['reference']) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</main>
</body>
</html>