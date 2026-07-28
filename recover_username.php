<?php
session_start();

if (!isset($_SESSION['recovery'], $_SESSION['recovery_verified']) || $_SESSION['recovery']['type'] !== 'username') {
    header('Location: forgot_account.php?type=username');
    exit();
}

$username = $_SESSION['recovery']['username'] ?? '';
unset($_SESSION['recovery'], $_SESSION['recovery_verified']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recovered Username</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0b0f17; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { width: 100%; max-width: 420px; background: #121a2a; border: 1px solid #2c3a57; border-radius: 12px; padding: 24px; text-align: center; }
        h2 { margin-top: 0; color: #6ec1ff; }
        .username { font-size: 1.1rem; color: #8bd1ff; background: #0f1624; border: 1px solid #2f456a; border-radius: 8px; padding: 10px; }
        a { display: inline-block; margin-top: 14px; color: #8bcfff; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Your Username</h2>
        <p class="username"><?php echo htmlspecialchars($username); ?></p>
        <a href="index.php">Back to Login</a>
    </div>
</body>
</html>

