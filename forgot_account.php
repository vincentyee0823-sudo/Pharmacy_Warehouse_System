<?php
session_start();
require_once 'db_connect.php';
require_once 'recovery_utils.php';

$type = 'password';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = 'authenticator';
    $contact = clean_input($_POST['contact'] ?? '');

    if ($contact === '' && $error === '') {
        $error = 'Please enter your username.';
    } else {
        $hasStatus = false;
        $statusColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'status'");
        if ($statusColumn && $statusColumn->num_rows > 0) {
            $hasStatus = true;
        }

        $contactColumn = 'username';

        $columnCheck = $conn->query("SHOW COLUMNS FROM users LIKE '" . $conn->real_escape_string($contactColumn) . "'");
        if (!$columnCheck || $columnCheck->num_rows === 0) {
            $error = ucfirst($contactColumn) . " recovery is not available yet. Please contact administrator.";
        } else {
            $query = "SELECT id, username, authenticator_secret FROM users WHERE username = ? AND authenticator_secret IS NOT NULL AND authenticator_secret <> ''";
            if ($hasStatus) {
                $query .= " AND status = 'active'";
            }
            $query .= " LIMIT 1";

            $stmt = $conn->prepare($query);
            if (!$stmt) {
                error_log("Forgot account prepare failed: " . $conn->error);
                $error = 'Unable to process recovery request right now.';
            } else {
                $stmt->bind_param("s", $contact);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
            }
        }

        if ($error === '' && !$user) {
            $error = 'No active account found for that contact.';
        } elseif ($error === '') {
            $_SESSION['recovery'] = [
                'user_id' => (int) $user['id'],
                'username' => $user['username'],
                'type' => $type,
                'method' => $method,
                'masked_destination' => 'your authenticator app',
                'authenticator_secret' => $user['authenticator_secret'],
                'expires_at' => time() + 600
            ];
            header('Location: verify_recovery_code.php');
            exit();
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
    <title>Recover Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: url('pharmacy.webp') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
            display: grid;
            place-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .card { width: 100%; max-width: 420px; background: #121a2a; border: 1px solid #2c3a57; border-radius: 12px; padding: 24px; }
        h2 { margin-top: 0; color: #6ec1ff; }
        label { display: block; margin: 12px 0 6px; }
        input, select, button { width: 100%; box-sizing: border-box; padding: 10px; border-radius: 8px; border: 1px solid #2f456a; background: #0f1624; color: #fff; }
        button { margin-top: 14px; background: #1c7ed6; border: none; cursor: pointer; }
        .error { color: #ff7b7b; margin-top: 10px; }
        .row { margin-top: 12px; text-align: center; }
        a { color: #8bcfff; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Recover Password</h2>
        <p>Use your Authenticator App code to reset your password.</p>
        <form method="POST">
            <label for="contact">Username</label>
            <input id="contact" name="contact" required placeholder="Enter your username">

            <button type="submit">Continue</button>
        </form>
        <?php if ($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <div class="row"><a href="index.php">Back to Login</a></div>
    </div>
</body>
</html>

