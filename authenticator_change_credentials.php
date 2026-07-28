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

$userStmt = $conn->prepare("SELECT id, username, authenticator_secret FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

if (!$user) {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit();
}

if (empty($user['authenticator_secret'])) {
    $error = "Authenticator is not set up yet. Please configure it first.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $newUsername = clean_input($_POST['new_username'] ?? '');
    $newPassword = clean_input($_POST['new_password'] ?? '');
    $confirmPassword = clean_input($_POST['confirm_password'] ?? '');
    $totpCode = clean_input($_POST['totp_code'] ?? '');

    if ($newUsername === '' || $newPassword === '' || $confirmPassword === '' || $totpCode === '') {
        $error = "Please fill in all fields.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (!verify_totp_code($user['authenticator_secret'], $totpCode)) {
        $error = "Invalid authenticator code.";
    } else {
        $dupStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
        $dupStmt->bind_param("si", $newUsername, $userId);
        $dupStmt->execute();
        $duplicate = $dupStmt->get_result()->fetch_assoc();

        if ($duplicate) {
            $error = "Username already exists.";
        } else {
            $updateStmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE id = ? LIMIT 1");
            $updateStmt->bind_param("ssi", $newUsername, $newPassword, $userId);
            if ($updateStmt->execute()) {
                $_SESSION['username'] = $newUsername;
                $success = "Credentials updated successfully.";
            } else {
                $error = "Failed to update credentials.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Username & Password (Authenticator)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0b0f17; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { width: 100%; max-width: 460px; background: #121a2a; border: 1px solid #2c3a57; border-radius: 12px; padding: 24px; }
        h2 { margin-top: 0; color: #6ec1ff; }
        label { display: block; margin: 12px 0 6px; }
        input, button { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #2f456a; background: #0f1624; color: #fff; }
        button { margin-top: 14px; background: #1c7ed6; border: none; cursor: pointer; }
        .error { color: #ff7b7b; margin-top: 10px; }
        .success { color: #93f7a8; margin-top: 10px; }
        a { color: #8bcfff; display: inline-block; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Change Username & Password</h2>
        <p>Authorize with your Authenticator App code to update credentials.</p>
        <form method="POST">
            <label for="new_username">New Username</label>
            <input type="text" id="new_username" name="new_username" value="<?php echo htmlspecialchars($user['username']); ?>" required>

            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" required>

            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>

            <label for="totp_code">Authenticator Code</label>
            <input type="text" id="totp_code" name="totp_code" maxlength="6" required placeholder="Enter 6-digit code">

            <button type="submit">Update Credentials</button>
        </form>
        <?php if ($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <?php if ($success): ?><p class="success"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>
        <a href="index.php">Back</a>
    </div>
</body>
</html>

