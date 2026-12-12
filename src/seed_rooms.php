<?php
require_once 'config.php';

$conn = get_db();
$blocksResult = $conn->query("SELECT id, block_code, default_capacity FROM blocks ORDER BY block_code ASC");

$insertStmt = $conn->prepare(
    "INSERT IGNORE INTO rooms (block_id, room_number, capacity, occupied_count, status) VALUES (?, ?, ?, 0, 'available')"
);

$totalInserted = 0;
while ($block = $blocksResult->fetch_assoc()) {
    for ($i = 1; $i <= 50; $i++) {
        $roomNumber = sprintf("%s-%03d", $block['block_code'], 100 + $i);
        $insertStmt->bind_param("isi", $block['id'], $roomNumber, $block['default_capacity']);
        $insertStmt->execute();
        if ($insertStmt->affected_rows > 0) {
            $totalInserted++;
        }
    }
}

echo "Successfully seeded {$totalInserted} rooms across Blocks A-G (50 rooms per block = 350 rooms total).";