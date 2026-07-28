<?php
session_start();
require_once 'db_connect.php';
require_once 'recovery_utils.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

$stmt = $conn->prepare("SELECT id, username, authenticator_secret FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit();
}

if (empty($user['authenticator_secret'])) {
    $newSecret = generate_totp_secret();
    $setStmt = $conn->prepare("UPDATE users SET authenticator_secret = ? WHERE id = ? LIMIT 1");
    $setStmt->bind_param("si", $newSecret, $userId);
    $setStmt->execute();
    $user['authenticator_secret'] = $newSecret;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = clean_input($_POST['code'] ?? '');
    if (verify_totp_code($user['authenticator_secret'], $code)) {
        $success = "Authenticator setup verified successfully.";
    } else {
        $error = "Invalid code. Please try again.";
    }
}

$issuer = "WarehouseSystem";
$otpauth = build_otpauth_uri($issuer, $user['username'], $user['authenticator_secret']);
$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" . urlencode($otpauth);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Authenticator</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0b0f17; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { width: 100%; max-width: 500px; background: #121a2a; border: 1px solid #2c3a57; border-radius: 12px; padding: 24px; text-align: center; }
        h2 { margin-top: 0; color: #6ec1ff; }
        .qr { background: #fff; padding: 8px; border-radius: 8px; display: inline-block; }
        .secret { font-family: Consolas, monospace; background: #0f1624; border: 1px solid #2f456a; border-radius: 8px; padding: 10px; word-break: break-all; margin-top: 12px; }
        input, button { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #2f456a; background: #0f1624; color: #fff; margin-top: 12px; }
        button { background: #1c7ed6; border: none; cursor: pointer; }
        .error { color: #ff7b7b; margin-top: 10px; }
        .success { color: #93f7a8; margin-top: 10px; }
        a { color: #8bcfff; display: inline-block; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Set Up Authenticator App</h2>
        <p>Scan the QR code with Google Authenticator / Microsoft Authenticator.</p>
        <div class="qr"><img src="<?php echo htmlspecialchars($qrUrl); ?>" alt="Authenticator QR"></div>
        <p>Manual setup key:</p>
        <div class="secret"><?php echo htmlspecialchars($user['authenticator_secret']); ?></div>

        <form method="POST">
            <input name="code" maxlength="6" required placeholder="Enter current 6-digit code to verify">
            <button type="submit">Verify Setup</button>
        </form>
        <?php if ($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p class="success"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
        <a href="index.php">Back</a>
    </div>
</body>
</html>

