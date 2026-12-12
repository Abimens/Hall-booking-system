<?php
require_once 'config.php';

function hubtel_normalize_ghana_phone(string $phone): string {
    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
        return '233' . substr($digits, 1);
    }
    if (strlen($digits) === 9) {
        return '233' . $digits;
    }
    return $digits;
}

function hubtel_basic_auth_header(): string {
    $apiId  = defined('HUBTEL_API_ID') ? HUBTEL_API_ID : '';
    $apiKey = defined('HUBTEL_API_KEY') ? HUBTEL_API_KEY : '';
    return 'Basic ' . base64_encode($apiId . ':' . $apiKey);
}

function hubtel_mode(): string {
    $mode = strtolower((string)(defined('HUBTEL_MODE') ? HUBTEL_MODE : 'sandbox'));
    return in_array($mode, ['log', 'sandbox', 'live'], true) ? $mode : 'sandbox';
}

function hubtel_initiate_payment(
    string $clientReference,
    float $amount,
    string $description,
    string $payeeName = '',
    string $payeeMobile = ''
): array {
    $mode = hubtel_mode();
    if ($mode === 'log') {
        return [
            'ok'           => true,
            'checkout_url' => 'payment_callback.php?ref=' . urlencode($clientReference) . '&sim=1',
            'message'      => 'Local log mode active.',
        ];
    }

    $apiId  = defined('HUBTEL_API_ID') ? HUBTEL_API_ID : '';
    $apiKey = defined('HUBTEL_API_KEY') ? HUBTEL_API_KEY : '';
    if ($apiId === '' || $apiKey === '') {
        return ['ok' => false, 'message' => 'Hubtel API ID or API Key is not configured.'];
    }

    $cleanDesc = preg_replace('/[^A-Za-z0-9 \-]/', '', $description);
    $body = [
        'totalAmount'     => round($amount, 2),
        'description'     => substr(trim((string)$cleanDesc), 0, 100),
        'callbackUrl'     => HUBTEL_CALLBACK_URL,
        'returnUrl'       => HUBTEL_RETURN_URL . '?ref=' . urlencode($clientReference),
        'cancellationUrl' => HUBTEL_RETURN_URL . '?ref=' . urlencode($clientReference) . '&cancelled=1',
        'clientReference' => substr($clientReference, 0, 32),
    ];

    if (defined('HUBTEL_COLLECTION_ACCOUNT') && HUBTEL_COLLECTION_ACCOUNT !== '') {
        $body['merchantAccountNumber'] = HUBTEL_COLLECTION_ACCOUNT;
    }
    if ($payeeName !== '') {
        $body['payeeName'] = $payeeName;
    }
    $normPhone = hubtel_normalize_ghana_phone($payeeMobile);
    if ($normPhone !== '') {
        $body['payeeMobileNumber'] = $normPhone;
    }

    $endpoint = ($mode === 'sandbox')
        ? 'https://developers.hubtel.com/sandbox/v1/payproxyapi/items/initiate'
        : 'https://payproxyapi.hubtel.com/items/initiate';

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . hubtel_basic_auth_header(),
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_TIMEOUT        => 25,
    ]);

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $err !== '') {
        return ['ok' => false, 'message' => 'Hubtel checkout request failed: ' . $err];
    }

    $data = json_decode($raw, true);
    $checkoutUrl = $data['data']['checkoutUrl'] ?? ($data['Data']['CheckoutUrl'] ?? '');
    $code = (string)($data['responseCode'] ?? ($data['ResponseCode'] ?? ''));

    if ($checkoutUrl !== '' && ($code === '0000' || $code === '00' || $code === '')) {
        return ['ok' => true, 'checkout_url' => $checkoutUrl, 'raw' => $data];
    }

    return ['ok' => false, 'message' => $data['message'] ?? ($data['Message'] ?? $raw)];
}

function hubtel_verify_payment_status(string $clientReference): array {
    $mode = hubtel_mode();
    if ($mode === 'log') {
        return ['ok' => true, 'paid' => true, 'status' => 'paid', 'raw' => ['mode' => 'log']];
    }

    $account = defined('HUBTEL_COLLECTION_ACCOUNT') ? HUBTEL_COLLECTION_ACCOUNT : '';
    if ($account === '') {
        return ['ok' => false, 'paid' => false, 'message' => 'HUBTEL_COLLECTION_ACCOUNT not configured.'];
    }

    $base = ($mode === 'sandbox')
        ? 'https://developers.hubtel.com/sandbox/v1/api-txnstatus/transactions/'
        : 'https://api-txnstatus.hubtel.com/transactions/';

    $url = $base . rawurlencode($account) . '/status?clientReference=' . rawurlencode($clientReference);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . hubtel_basic_auth_header(),
            'Accept: application/json',
        ],
        CURLOPT_TIMEOUT        => 25,
    ]);

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $err !== '') {
        return ['ok' => false, 'paid' => false, 'message' => 'Hubtel status check failed: ' . $err];
    }

    $data = json_decode($raw, true);

    $status = strtolower((string)(
        $data['data']['status']
        ?? $data['Data']['Status']
        ?? $data['status']
        ?? $data['Status']
        ?? ''
    ));

    $code = (string)(
        $data['responseCode']
        ?? $data['ResponseCode']
        ?? $data['data']['responseCode']
        ?? $data['Data']['ResponseCode']
        ?? ''
    );

    $isPaid = in_array($status, ['paid', 'success', 'successful', 'completed'], true)
        || in_array($code, ['0000', '00'], true);

    return [
        'ok'     => ($httpCode >= 200 && $httpCode < 300),
        'paid'   => $isPaid,
        'status' => $status !== '' ? $status : ($code !== '' ? $code : "http_{$httpCode}"),
        'raw'    => is_array($data) ? $data : ['raw_text' => $raw, 'http_code' => $httpCode],
    ];
}

function send_allocation_sms(
    string $phone,
    string $fullName,
    string $roomNumber,
    string $blockCode,
    string $reference,
    float $amount
): array {
    $recipient = hubtel_normalize_ghana_phone($phone);
    $hallName  = defined('HALL_NAME') ? HALL_NAME : 'OPOKU WARE II HALL';
    $senderId  = substr(defined('HUBTEL_SMS_SENDER_ID') ? HUBTEL_SMS_SENDER_ID : 'OWIIHALL', 0, 11);
    $message   = sprintf(
        "Hello %s, your payment of GHS %.2f (Ref: %s) for %s (Block %s) is confirmed. Allocated Room: %s.",
        $fullName,
        $amount,
        $reference,
        $hallName,
        $blockCode,
        $roomNumber
    );

    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0775, true);
    }

    if ($recipient === '') {
        file_put_contents(
            $logDir . '/sms_debug.log',
            sprintf("[%s] SKIPPED: Missing/invalid phone for %s (Ref: %s)\n", date('Y-m-d H:i:s'), $fullName, $reference),
            FILE_APPEND
        );
        return ['ok' => false, 'message' => 'Missing or invalid student phone number.'];
    }

    $mode = hubtel_mode();
    if ($mode === 'log') {
        $line = sprintf(
            "[%s] TO: %s | FROM: %s | MSG: %s\n",
            date('Y-m-d H:i:s'),
            $recipient,
            $senderId,
            $message
        );
        file_put_contents($logDir . '/sms.log', $line, FILE_APPEND);
        return ['ok' => true, 'message' => 'SMS logged to logs/sms.log'];
    }

    $endpoint = ($mode === 'sandbox')
        ? 'https://developers.hubtel.com/sandbox/v1/sms/v1/messages/send'
        : 'https://sms.hubtel.com/v1/messages/send';

    $payload = json_encode([
        'From'    => $senderId,
        'To'      => $recipient,
        'Content' => $message,
    ]);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . hubtel_basic_auth_header(),
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_TIMEOUT        => 20,
    ]);

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    file_put_contents(
        $logDir . '/sms_debug.log',
        sprintf(
            "[%s] MODE: %s | TO: %s | FROM: %s | HTTP: %d | ERR: %s | RAW: %s\n",
            date('Y-m-d H:i:s'),
            $mode,
            $recipient,
            $senderId,
            $httpCode,
            $err !== '' ? $err : 'none',
            $raw === false ? 'false' : $raw
        ),
        FILE_APPEND
    );

    if ($raw === false || $err !== '') {
        return ['ok' => false, 'message' => 'Hubtel SMS cURL error: ' . $err];
    }

    $data = json_decode($raw, true);
    $statusVal = $data['status'] ?? ($data['Status'] ?? null);
    if ($httpCode >= 200 && $httpCode < 300 && $statusVal !== null && (int)$statusVal === 0) {
        return ['ok' => true, 'message' => 'SMS sent via Hubtel'];
    }

    return ['ok' => false, 'message' => $data['statusDescription'] ?? ($data['Message'] ?? $raw)];
}