<?php

function mask_contact($value) {
    $len = strlen($value);
    if ($len <= 4) {
        return str_repeat('*', $len);
    }
    return substr($value, 0, 2) . str_repeat('*', $len - 4) . substr($value, -2);
}

function send_recovery_email($to, $code) {
    $subject = "Account Recovery Verification Code";
    $message = "Your verification code is: {$code}\n\nThis code expires in 10 minutes.";
    $headers = "From: no-reply@warehouse.local\r\n" .
               "Reply-To: no-reply@warehouse.local\r\n" .
               "X-Mailer: PHP/" . phpversion();
    return @mail($to, $subject, $message, $headers);
}

function send_recovery_sms($to, $code, &$error = null) {
    $smsApiUrl = getenv('SMS_API_URL');
    $smsApiToken = getenv('SMS_API_TOKEN');

    if (!$smsApiUrl || !$smsApiToken) {
        $error = "SMS gateway is not configured.";
        return false;
    }

    $payload = json_encode([
        'to' => $to,
        'message' => "Your verification code is {$code}. It expires in 10 minutes."
    ]);

    $ch = curl_init($smsApiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $smsApiToken
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        $error = $curlError;
        return false;
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $error = "SMS API returned status {$httpCode}: {$response}";
        return false;
    }

    return true;
}

function is_sms_configured() {
    $smsApiUrl = getenv('SMS_API_URL');
    $smsApiToken = getenv('SMS_API_TOKEN');
    return !empty($smsApiUrl) && !empty($smsApiToken);
}

function generate_totp_secret($length = 32) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $secret;
}

function base32_decode_compat($encoded) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $encoded = strtoupper(preg_replace('/[^A-Z2-7]/', '', $encoded));
    $binaryString = '';
    $output = '';

    for ($i = 0; $i < strlen($encoded); $i++) {
        $value = strpos($alphabet, $encoded[$i]);
        if ($value === false) {
            return false;
        }
        $binaryString .= str_pad(decbin($value), 5, '0', STR_PAD_LEFT);
    }

    for ($i = 0; $i + 8 <= strlen($binaryString); $i += 8) {
        $output .= chr(bindec(substr($binaryString, $i, 8)));
    }

    return $output;
}

function get_totp_code($secret, $timeSlice = null) {
    if ($timeSlice === null) {
        $timeSlice = floor(time() / 30);
    }
    $secretKey = base32_decode_compat($secret);
    if ($secretKey === false) {
        return null;
    }

    $time = pack('N*', 0) . pack('N*', $timeSlice);
    $hm = hash_hmac('sha1', $time, $secretKey, true);
    $offset = ord(substr($hm, -1)) & 0x0F;
    $truncatedHash = substr($hm, $offset, 4);
    $value = unpack('N', $truncatedHash)[1] & 0x7FFFFFFF;
    $modulo = $value % 1000000;

    return str_pad((string) $modulo, 6, '0', STR_PAD_LEFT);
}

function verify_totp_code($secret, $code, $window = 1) {
    $code = preg_replace('/\D/', '', (string) $code);
    if (strlen($code) !== 6) {
        return false;
    }

    $timeSlice = floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        $calc = get_totp_code($secret, $timeSlice + $i);
        if ($calc !== null && hash_equals($calc, $code)) {
            return true;
        }
    }
    return false;
}

function build_otpauth_uri($issuer, $account, $secret) {
    $issuerEncoded = rawurlencode($issuer);
    $accountEncoded = rawurlencode($account);
    return "otpauth://totp/{$issuerEncoded}:{$accountEncoded}?secret={$secret}&issuer={$issuerEncoded}&algorithm=SHA1&digits=6&period=30";
}
