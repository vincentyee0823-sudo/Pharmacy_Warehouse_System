<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['recovery'], $_SESSION['recovery_verified']) || $_SESSION['recovery']['type'] !== 'password') {
    header('Location: forgot_account.php?type=password');
    exit();
}

$error = '';
$success = '';
$recovery = $_SESSION['recovery'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = clean_input($_POST['new_password'] ?? '');
    $confirmPassword = clean_input($_POST['confirm_password'] ?? '');

    if ($newPassword === '' || $confirmPassword === '') {
        $error = 'Please fill in both password fields.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $query = "UPDATE users SET password = ? WHERE id = ? LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $newPassword, $recovery['user_id']);
        if ($stmt->execute()) {
            unset($_SESSION['recovery'], $_SESSION['recovery_verified']);
            header('Location: index.php?password_reset=1');
            exit();
        }
        $error = 'Unable to reset password right now.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        body { font-family: Arial, sans-serif; background: #0b0f17; color: #fff; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { width: 100%; max-width: 420px; background: #121a2a; border: 1px solid #2c3a57; border-radius: 12px; padding: 24px; }
        h2 { margin-top: 0; color: #6ec1ff; }
        label { display: block; margin: 12px 0 6px; }
        input, button { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #2f456a; background: #0f1624; color: #fff; }
        button { margin-top: 14px; background: #1c7ed6; border: none; cursor: pointer; }
        .error { color: #ff7b7b; margin-top: 10px; }
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 40px; }
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #9ecfff;
            font-size: 1rem;
            cursor: pointer;
            width: auto;
            padding: 0;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Reset Password</h2>
        <form method="POST">
            <label for="new_password">New Password</label>
            <div class="password-wrapper">
                <input type="password" id="new_password" name="new_password" required>
                <button type="button" class="toggle-password" data-target="new_password" aria-label="Show password">&#128065;</button>
            </div>
            <label for="confirm_password">Confirm Password</label>
            <div class="password-wrapper">
                <input type="password" id="confirm_password" name="confirm_password" required>
                <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Show password">&#128065;</button>
            </div>
            <button type="submit">Update Password</button>
        </form>
        <?php if ($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
    </div>
    <script>
        document.querySelectorAll('.toggle-password').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('data-target'));
                const hidden = input.type === 'password';
                input.type = hidden ? 'text' : 'password';
                btn.innerHTML = hidden ? '&#128584;' : '&#128065;';
                btn.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
            });
        });
    </script>
</body>
</html>

