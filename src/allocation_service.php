<?php
require_once 'config.php';
require_once 'hubtel_service.php';

function as_table_columns(mysqli $conn, string $table): array {
    $cols = [];
    $res = $conn->query("SHOW COLUMNS FROM `{$table}`");
    while ($row = $res->fetch_assoc()) {
        $cols[$row['Field']] = $row;
    }
    return $cols;
}

function as_pick_col(array $cols, array $candidates): ?string {
    foreach ($candidates as $col) {
        if (isset($cols[$col])) {
            return $col;
        }
    }
    return null;
}

function verify_level100_applicant(mysqli $conn, string $applicantId): array {
    $cleanId = strtoupper(trim($applicantId));
    if ($cleanId === '') {
        return ['ok' => false, 'message' => 'Please enter your Applicant ID.'];
    }

    $stmt = $conn->prepare("SELECT * FROM eligible_applicants WHERE applicant_id = ? LIMIT 1");
    $stmt->bind_param("s", $cleanId);
    $stmt->execute();
    $applicant = $stmt->get_result()->fetch_assoc();

    if (!$applicant) {
        return ['ok' => false, 'message' => 'Applicant ID not found in Opoku Ware II Hall eligibility records.'];
    }

    if ((int)$applicant['level'] !== 100) {
        return [
            'ok' => false,
            'message' => "Access Denied: Only Level 100 Freshers can book hall accommodation (Record shows Level {$applicant['level']})."
        ];
    }

    return ['ok' => true, 'applicant' => $applicant];
}

function get_confirmed_booking(mysqli $conn, int $applicantDbId, string $applicantCode = ''): ?array {
    $bookingCols = as_table_columns($conn, 'bookings');
    $roomCols    = as_table_columns($conn, 'rooms');
    $paymentCols = as_table_columns($conn, 'payments');

    $appCol = as_pick_col($bookingCols, ['applicant_db_id', 'applicant_id', 'student_id', 'user_id']);
    if ($appCol === null) {
        return null;
    }

    $isIntCol  = (strpos(strtolower($bookingCols[$appCol]['Type']), 'int') !== false);
    $lookupVal = $isIntCol ? $applicantDbId : ($applicantCode !== '' ? $applicantCode : (string)$applicantDbId);
    $bindType  = $isIntCol ? 'i' : 's';

    $rNumCol = as_pick_col($roomCols, ['room_number', 'room_no', 'code', 'name']);
    $rCapCol = as_pick_col($roomCols, ['capacity', 'max_beds', 'total_beds']);
    $rOccCol = as_pick_col($roomCols, ['occupied_count', 'occupied_beds', 'occupants', 'current_occupancy']);

    $pStatusCol = as_pick_col($paymentCols, ['gateway_status', 'status', 'payment_status']);
    $pPaidAtCol = as_pick_col($paymentCols, ['paid_at', 'verified_at', 'updated_at', 'created_at']);

    $roomJoin = "LEFT JOIN rooms r ON 1=0";
    if (isset($bookingCols['room_id']) && isset($bookingCols['room_number']) && $rNumCol) {
        $roomJoin = "LEFT JOIN rooms r ON (r.id = b.room_id OR r.`{$rNumCol}` = b.room_number)";
    } elseif (isset($bookingCols['room_id'])) {
        $roomJoin = "LEFT JOIN rooms r ON r.id = b.room_id";
    } elseif (isset($bookingCols['room_number']) && $rNumCol) {
        $roomJoin = "LEFT JOIN rooms r ON r.`{$rNumCol}` = b.room_number";
    }

    $payJoin = "LEFT JOIN payments p ON p.booking_id = b.id";
    if ($pStatusCol) {
        $payJoin .= " AND p.`{$pStatusCol}` IN ('success', 'paid', 'completed')";
    }

    if (isset($bookingCols['room_number']) && $rNumCol) {
        $roomNumExpr = "COALESCE(NULLIF(b.room_number, ''), r.`{$rNumCol}`)";
    } elseif (isset($bookingCols['room_number'])) {
        $roomNumExpr = "b.room_number";
    } elseif ($rNumCol) {
        $roomNumExpr = "r.`{$rNumCol}`";
    } else {
        $roomNumExpr = "NULL";
    }

    $roomIdSelect = isset($bookingCols['room_id']) ? "b.room_id," : "NULL AS room_id,";
    $capExpr      = $rCapCol ? "COALESCE(r.`{$rCapCol}`, bl.default_capacity, 0)" : "COALESCE(bl.default_capacity, 0)";
    $occExpr      = $rOccCol ? "COALESCE(r.`{$rOccCol}`, 0)" : "0";
    $paidAtExpr   = $pPaidAtCol ? "p.`{$pPaidAtCol}`" : "NULL";

    $sql = "
        SELECT b.id AS booking_id, {$roomIdSelect} b.status, b.created_at,
               bl.id AS block_id, bl.block_code, bl.block_name, bl.price,
               {$roomNumExpr} AS room_number,
               {$capExpr} AS capacity,
               {$occExpr} AS occupied_count,
               p.reference, p.amount, {$paidAtExpr} AS paid_at
        FROM bookings b
        JOIN blocks bl ON b.block_id = bl.id
        {$roomJoin}
        {$payJoin}
        WHERE b.`{$appCol}` = ? AND b.status = 'confirmed'
        ORDER BY b.id DESC
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($bindType, $lookupVal);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        return null;
    }

    if (empty($row['room_number']) && $rNumCol && !empty($row['block_id'])) {
        $blockId = (int)$row['block_id'];
        $rSql = "SELECT id, `{$rNumCol}` AS room_number" . ($rCapCol ? ", `{$rCapCol}` AS capacity" : "") . " FROM rooms WHERE block_id = ? ORDER BY id ASC LIMIT 1";
        $rStmt = $conn->prepare($rSql);
        $rStmt->bind_param("i", $blockId);
        $rStmt->execute();
        if ($rRow = $rStmt->get_result()->fetch_assoc()) {
            $row['room_number'] = $rRow['room_number'] ?? '';
            if (!empty($rRow['capacity'])) {
                $row['capacity'] = (int)$rRow['capacity'];
            }
            if (empty($row['room_id']) && isset($bookingCols['room_id']) && !empty($rRow['id'])) {
                $assignedRoomId = (int)$rRow['id'];
                $bookingId = (int)$row['booking_id'];
                $upd = $conn->prepare("UPDATE bookings SET room_id = ? WHERE id = ?");
                $upd->bind_param("ii", $assignedRoomId, $bookingId);
                $upd->execute();
            }
        }
    }

    return $row;
}

function allocate_room_after_payment(mysqli $conn, string $reference, string $gatewayRawResponse = 'Hubtel Verified'): array {
    $conn->begin_transaction();

    try {
        $bookingCols   = as_table_columns($conn, 'bookings');
        $roomCols      = as_table_columns($conn, 'rooms');
        $paymentCols   = as_table_columns($conn, 'payments');
        $applicantCols = as_table_columns($conn, 'eligible_applicants');

        $rNumCol = as_pick_col($roomCols, ['room_number', 'room_no', 'code', 'name']) ?? 'room_number';
        $rCapCol = as_pick_col($roomCols, ['capacity', 'max_beds', 'total_beds']) ?? 'capacity';
        $rOccCol = as_pick_col($roomCols, ['occupied_count', 'occupied_beds', 'occupants', 'current_occupancy']) ?? 'occupied_count';
        $pStatusCol = as_pick_col($paymentCols, ['gateway_status', 'status', 'payment_status']) ?? 'gateway_status';
        $pPaidAtCol = as_pick_col($paymentCols, ['paid_at', 'verified_at', 'updated_at', 'created_at']);

        $nameCol  = as_pick_col($applicantCols, ['full_name', 'name', 'student_name']);
        $phoneCol = as_pick_col($applicantCols, ['phone', 'mobile', 'contact', 'contact_number', 'phone_no', 'mobile_number']);

        $appCol = as_pick_col($bookingCols, ['applicant_db_id', 'applicant_id', 'student_id', 'user_id']);
        $isIntAppCol = ($appCol && isset($bookingCols[$appCol]))
            ? (strpos(strtolower($bookingCols[$appCol]['Type']), 'int') !== false)
            : false;

        $appJoin = '';
        $appSelect = "'' AS full_name, '' AS phone";
        if ($appCol) {
            if ($isIntAppCol) {
                $appJoin = "LEFT JOIN eligible_applicants ea ON ea.id = b.`{$appCol}`";
            } else {
                $appJoin = "LEFT JOIN eligible_applicants ea ON ea.applicant_id = b.`{$appCol}`";
            }
            $nameExpr  = $nameCol ? "COALESCE(ea.`{$nameCol}`, '')" : "''";
            $phoneExpr = $phoneCol ? "COALESCE(ea.`{$phoneCol}`, '')" : "''";
            $appSelect = "{$nameExpr} AS full_name, {$phoneExpr} AS phone";
        }

        $payStmt = $conn->prepare("
            SELECT p.*, b.block_id, b.status AS booking_status, bl.block_code, {$appSelect}
            FROM payments p
            JOIN bookings b ON p.booking_id = b.id
            JOIN blocks bl ON b.block_id = bl.id
            {$appJoin}
            WHERE p.reference = ?
            FOR UPDATE
        ");
        $payStmt->bind_param("s", $reference);
        $payStmt->execute();
        $payment = $payStmt->get_result()->fetch_assoc();

        if (!$payment) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Payment reference not found.'];
        }

        $existingRoomId = isset($bookingCols['room_id']) ? (int)($payment['room_id'] ?? 0) : 0;
        if (($payment[$pStatusCol] ?? '') === 'success' && ($payment['booking_status'] ?? '') === 'confirmed' && $existingRoomId > 0) {
            $conn->commit();
            return [
                'ok'          => true,
                'message'     => 'Room already allocated.',
                'booking_id'  => (int)$payment['booking_id'],
                'room_number' => (string)($payment['room_number'] ?? ''),
                'block_code'  => (string)($payment['block_code'] ?? ''),
                'amount'      => (float)($payment['amount'] ?? 0),
                'full_name'   => (string)($payment['full_name'] ?? 'Student'),
                'phone'       => (string)($payment['phone'] ?? ''),
            ];
        }

        $roomStmt = $conn->prepare("
            SELECT id, `{$rNumCol}` AS room_number, `{$rCapCol}` AS capacity, `{$rOccCol}` AS occupied_count
            FROM rooms
            WHERE block_id = ? AND `{$rOccCol}` < `{$rCapCol}`
            ORDER BY id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $blockId = (int)$payment['block_id'];
        $roomStmt->bind_param("i", $blockId);
        $roomStmt->execute();
        $room = $roomStmt->get_result()->fetch_assoc();

        if (!$room) {
            $paySql = "UPDATE payments SET `{$pStatusCol}` = 'success'" . ($pPaidAtCol && $pPaidAtCol !== 'created_at' ? ", `{$pPaidAtCol}` = NOW()" : "") . " WHERE id = ?";
            $updPay = $conn->prepare($paySql);
            $payId = (int)$payment['id'];
            $updPay->bind_param("i", $payId);
            $updPay->execute();

            $bookingId = (int)$payment['booking_id'];
            $updBook = $conn->prepare("UPDATE bookings SET status = 'refund_needed' WHERE id = ?");
            $updBook->bind_param("i", $bookingId);
            $updBook->execute();

            $conn->commit();
            return ['ok' => false, 'message' => 'Block reached full capacity while processing payment. Flagged for refund/manual assignment.'];
        }

        $newOccupied = (int)$room['occupied_count'] + 1;
        $roomId = (int)$room['id'];
        $updRoom = $conn->prepare("UPDATE rooms SET `{$rOccCol}` = ? WHERE id = ?");
        $updRoom->bind_param("ii", $newOccupied, $roomId);
        $updRoom->execute();

        $paySql = "UPDATE payments SET `{$pStatusCol}` = 'success'" . ($pPaidAtCol && $pPaidAtCol !== 'created_at' ? ", `{$pPaidAtCol}` = NOW()" : "") . " WHERE id = ?";
        $updPay = $conn->prepare($paySql);
        $payId = (int)$payment['id'];
        $updPay->bind_param("i", $payId);
        $updPay->execute();

        $bookSets = ["status = 'confirmed'"];
        $bookTypes = '';
        $bookParams = [];
        if (isset($bookingCols['room_id'])) {
            $bookSets[] = "`room_id` = ?";
            $bookTypes .= 'i';
            $bookParams[] = $roomId;
        }
        if (isset($bookingCols['room_number'])) {
            $bookSets[] = "`room_number` = ?";
            $bookTypes .= 's';
            $bookParams[] = (string)$room['room_number'];
        }
        $bookingId = (int)$payment['booking_id'];
        $bookTypes .= 'i';
        $bookParams[] = $bookingId;

        $updBook = $conn->prepare("UPDATE bookings SET " . implode(', ', $bookSets) . " WHERE id = ?");
        $updBook->bind_param($bookTypes, ...$bookParams);
        $updBook->execute();

        $conn->commit();

        return [
            'ok'          => true,
            'message'     => 'Room allocated successfully.',
            'room_number' => (string)$room['room_number'],
            'block_code'  => (string)($payment['block_code'] ?? ''),
            'amount'      => (float)($payment['amount'] ?? 0),
            'full_name'   => (string)($payment['full_name'] ?? 'Student'),
            'phone'       => (string)($payment['phone'] ?? ''),
            'booking_id'  => $bookingId,
        ];
    } catch (Throwable $ex) {
        $conn->rollback();
        return ['ok' => false, 'message' => 'Allocation error: ' . $ex->getMessage()];
    }
}

function finalize_booking_and_notify(mysqli $conn, string $reference, string $gatewayRawResponse = 'Hubtel Verified'): array {
    $alloc = allocate_room_after_payment($conn, $reference, $gatewayRawResponse);
    if (!$alloc['ok']) {
        return $alloc;
    }

    $sms = send_allocation_sms(
        (string)($alloc['phone'] ?? ''),
        (string)($alloc['full_name'] ?? 'Student'),
        (string)($alloc['room_number'] ?? ''),
        (string)($alloc['block_code'] ?? ''),
        $reference,
        (float)($alloc['amount'] ?? 0)
    );

    $alloc['sms'] = $sms;
    return $alloc;
}