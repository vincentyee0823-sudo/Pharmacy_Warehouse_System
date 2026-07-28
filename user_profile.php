<?php
session_start();
// Auto-logout after 5 minutes of inactivity
$timeout_duration = 300;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: index.php?timeout=1");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();
require_once 'db_connect.php';

// Only allow logged-in users with role 'user'
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: index.php");
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = clean_input($_POST['full_name']);

        $update_sql = "UPDATE users SET full_name = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $full_name, $user_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Profile updated successfully!";
            header("Location: user_profile.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "Error updating profile.";
        }
    }
    // Password change functionality is intentionally not available for user role.
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - e-RPH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { --primary-color: #6a11cb; --primary-hover: #5a0db3; --background-color: #f5f5f5; }
        body { background-color: var(--background-color); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background-color: #ffffff; position: fixed; height: 100vh; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; }
        .logo-container { text-align: center; padding: 2rem 1rem; border-bottom: 1px solid #eee; }
        .logo-container img { width: 100px; height: auto; margin-bottom: 1rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .nav-menu { padding: 1rem; }
        .nav-link { color: #000 !important; padding: 0.8rem 1rem; margin-bottom: 0.5rem; border-radius: 8px; transition: all 0.3s ease; display: flex; align-items: center; }
        .nav-link:hover, .nav-link.active { background-color: var(--primary-color); color: white !important; transform: translateX(5px); }
        .nav-link i { width: 24px; text-align: center; margin-right: 8px; color: #000 !important; }
        .nav-link span { color:#000 !important; }
        .main-content { flex: 1; margin-left: 280px; padding: 2rem; background-color: var(--background-color); }
        .card { background-color: #ffffff; border: none; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 1rem; }
        .card-header { background-color: var(--primary-color) !important; color: white; padding: 0.8rem 1.2rem; font-weight: 500; font-size: 1rem; border-bottom: none; }
        .info-row { display: flex; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid #eee; }
        .info-row:last-child { border-bottom: none; }
        .info-label { width: 180px; color: #333; display: flex; align-items: center; }
        .info-label i { width: 20px; margin-right: 8px; }
        .info-value { flex: 1; }
        .badge-user { background-color: var(--primary-color); color: white; padding: 0.2rem 0.8rem; border-radius: 4px; font-size: 0.85rem; font-weight: normal; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar" id="sidebar">
            <div class="logo-container">
                <img src="1234.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0">User</h4>
            </div>
            <ul class="nav-menu list-unstyled">
                <li class="nav-item"><a href="dashboard_user.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="user_rejected_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
                <li class="nav-item"><a href="user_profile.php" class="nav-link d-flex align-items-center active"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </div>
        <div class="main-content">
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-info-circle me-2"></i>
                            Account Information
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-user"></i>Username:</div>
                                <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-id-card"></i>Full Name:</div>
                                <div class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-shield-alt"></i>Role:</div>
                                <div class="info-value"><span class="badge-user"><?php echo ucfirst($user['role']); ?></span></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label"><i class="fas fa-calendar-alt"></i>Registration Date:</div>
                                <div class="info-value"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-edit me-2"></i>
                            Edit Profile
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="username" class="form-label"><i class="fas fa-user me-2"></i>Username</label>
                                    <input type="text" class="form-control bg-light" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    <div class="form-text text-muted"><i class="fas fa-info-circle me-1"></i>Username cannot be changed</div>
                                </div>
                                <div class="mb-3">
                                    <label for="full_name" class="form-label"><i class="fas fa-id-card me-2"></i>Full Name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <button type="submit" name="update_profile" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Changes</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === 'user_profile.php') {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>

