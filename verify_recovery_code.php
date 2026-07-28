<?php
session_start();
require_once 'recovery_utils.php';

if (!isset($_SESSION['recovery'])) {
    header('Location: forgot_account.php');
    exit();
}

$recovery = $_SESSION['recovery'];
$error = '';

if (time() > (int) $recovery['expires_at']) {
    unset($_SESSION['recovery']);
    header('Location: forgot_account.php?expired=1');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $isValid = false;
    if (($recovery['method'] ?? '') === 'authenticator') {
        $secret = $recovery['authenticator_secret'] ?? '';
        $isValid = $secret !== '' && verify_totp_code($secret, $code);
    } else {
        $isValid = isset($recovery['code']) && $code === $recovery['code'];
    }

    if ($isValid) {
        $_SESSION['recovery_verified'] = true;
        if ($recovery['type'] === 'password') {
            header('Location: reset_password.php');
        } else {
            header('Location: recover_username.php');
        }
        exit();
    }
    $error = 'Invalid verification code.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Recovery Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #fff;
            display: grid;
            place-items: center;
            min-height: 100vh;
            margin: 0;
            position: relative;
            overflow: hidden;
            background: #0b0f17;
        }

        /* Animated background layer */
        body::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url('pharmacy.webp') no-repeat center center;
            background-size: cover;
            opacity: 0.75;
            z-index: 0;
            animation: bgFloat 10s ease-in-out infinite;
        }

        @keyframes bgFloat {
            0% { transform: translate3d(0, 0, 0) scale(1.02); }
            50% { transform: translate3d(0, -10px, 0) scale(1.05); }
            100% { transform: translate3d(0, 0, 0) scale(1.02); }
        }

        .card { 
            width: 100%;
            max-width: 420px;
            background: rgba(18, 26, 42, 0.92);
            border: 1px solid #2c3a57;
            border-radius: 12px;
            padding: 24px;
            position: relative;
            z-index: 1;
        }
        h2 { margin-top: 0; color: #6ec1ff; }
        input, button { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #2f456a; background: #0f1624; color: #fff; }
        button { margin-top: 14px; background: #1c7ed6; border: none; cursor: pointer; }
        .error { color: #ff7b7b; margin-top: 10px; }
        .hint { color: #a8d9ff; font-size: 0.92rem; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Verify Code</h2>
        <p class="hint">We sent a code to: <?php echo htmlspecialchars($recovery['masked_destination'] ?? 'your contact'); ?></p>
        <form method="POST">
            <input name="code" maxlength="6" required placeholder="Enter 6-digit code from <?php echo ($recovery['method'] ?? '') === 'authenticator' ? 'your authenticator app' : 'message'; ?>">
            <button type="submit">Verify</button>
        </form>
        <?php if ($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
    </div>
</body>
</html>

