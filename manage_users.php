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
require_once 'recovery_utils.php';

function normalize_phone_for_whatsapp($phone) {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    // Assume local MY numbers starting with 0 -> convert to 60 for WhatsApp.
    if (strpos($digits, '0') === 0) {
        return '60' . substr($digits, 1);
    }
    return $digits;
}

// Check if user is logged in and is admin or principal
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'principal')) {
    header("Location: index.php");
    exit();
}

// Get admin/principal info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND (role = 'admin' OR role = 'principal')");
$admin_info = $admin_query->fetch_assoc();

// Handle user addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    unset($_SESSION['error_msg']);
    $username = clean_input($_POST['username']);
    $password = clean_input($_POST['password']);
    $full_name = clean_input($_POST['full_name']);
    $role = clean_input($_POST['role']);
    $phone = clean_input($_POST['phone'] ?? '');
    $enable_authenticator = isset($_POST['enable_authenticator']) && $_POST['enable_authenticator'] === '1';
    $authenticator_secret = $enable_authenticator ? generate_totp_secret() : null;
    
    // Check if username already exists
    $check_sql = "SELECT id FROM users WHERE username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error_msg'] = "Username already exists. Please choose a different username.";
    }

    if (!isset($_SESSION['error_msg']) && $phone !== '') {
        $check_phone_sql = "SELECT id FROM users WHERE phone = ? LIMIT 1";
        $check_phone_stmt = $conn->prepare($check_phone_sql);
        $check_phone_stmt->bind_param("s", $phone);
        $check_phone_stmt->execute();
        if ($check_phone_stmt->get_result()->num_rows > 0) {
            $_SESSION['error_msg'] = "Phone number already in use. Please choose a different phone number.";
        }
    }

    if (!isset($_SESSION['error_msg'])) {
        // Insert new user
        $insert_sql = "INSERT INTO users (username, password, full_name, role, phone, authenticator_secret, status) VALUES (?, ?, ?, ?, ?, ?, 'active')";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ssssss", $username, $password, $full_name, $role, $phone, $authenticator_secret);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success_msg'] = "User added successfully!";

            if ($enable_authenticator && !empty($authenticator_secret)) {
                $issuer = "WarehouseSystem";
                $otpauth = build_otpauth_uri($issuer, $username, $authenticator_secret);
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" . urlencode($otpauth);
                $_SESSION['auth_setup'] = [
                    'qr_url' => $qrUrl,
                    'secret' => $authenticator_secret,
                    'username' => $username
                ];
            }
        } else {
            $_SESSION['error_msg'] = "Error adding user: " . $conn->error;
        }
    } else {
        // keep existing error message
    }
}

// Handle user deletion - only principals and admins can delete users
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    // Only principals and admins can delete users
    if ($_SESSION['role'] !== 'principal' && $_SESSION['role'] !== 'admin') {
        $_SESSION['error_msg'] = "Only principals and administrators can delete users.";
    } else {
        $user_id = intval($_GET['id']);
        
        // Don't allow deleting self
        if ($user_id == $_SESSION['user_id']) {
            $_SESSION['error_msg'] = "You cannot delete your own account.";
        } else {
            $delete_sql = "DELETE FROM users WHERE id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("i", $user_id);
            
            if ($delete_stmt->execute()) {
                $_SESSION['success_msg'] = "User deleted successfully!";
            } else {
                $_SESSION['error_msg'] = "Error deleting user: " . $conn->error;
            }
        }
    }
}

// Get all users
$users_sql = "SELECT * FROM users ORDER BY id";
$users_result = $conn->query($users_sql);
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - e-RPH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6a11cb;
            --primary-hover: #5a0db3;
            --background-color: #f5f5f5;
            --blue-color: #1976D2;
        }

        /* Fade-in animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.8s ease-out forwards;
        }

        .fade-in-delay-1 {
            animation: fadeIn 0.8s ease-out 0.2s forwards;
            opacity: 0;
        }

        .fade-in-delay-2 {
            animation: fadeIn 0.8s ease-out 0.4s forwards;
            opacity: 0;
        }

        .fade-in-delay-3 {
            animation: fadeIn 0.8s ease-out 0.6s forwards;
            opacity: 0;
        }

        body {
            background-color: var(--background-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background-color: #ffffff;
            position: fixed;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
            transform: none;
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background: var(--primary-hover);
            transform: scale(1.1);
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .logo-container {
            text-align: center;
            padding: 2rem 1rem;
            border-bottom: 1px solid #eee;
        }

        .logo-container img {
            width: 100px;
            height: auto;
            margin-bottom: 1rem;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .nav-menu {
            padding: 1rem;
        }

        .nav-link {
            color: #000;
            padding: 0.8rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: #000 !important;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 8px;
            color: #000;
        }
        
        /* Front Page Divider Styles */
        .front-page-divider {
            display: flex;
            align-items: center;
            margin: 0.8rem 0;
            padding: 0 0.3rem;
        }
        
        .divider-line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, transparent, #6a11cb, transparent);
            position: relative;
        }
        
        .divider-text {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 0 8px;
            color: #6a11cb;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            background: linear-gradient(135deg, rgba(106, 17, 203, 0.1), rgba(37, 117, 252, 0.1));
            border-radius: 15px;
            border: 1px solid rgba(106, 17, 203, 0.2);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .divider-text:hover {
            background: linear-gradient(135deg, rgba(106, 17, 203, 0.15), rgba(37, 117, 252, 0.15));
            border-color: rgba(106, 17, 203, 0.4);
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(106, 17, 203, 0.2);
        }
        
        .divider-text i {
            font-size: 0.8rem;
            color: #6a11cb;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            padding-top: 5rem;
            background-color: var(--background-color);
            transition: margin-left 0.3s ease-in-out;
        }

        .main-content.sidebar-open {
            margin-left: 280px;
        }

        .page-title {
            margin-bottom: 0.5rem;
            color: white;
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            padding: 1rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .page-subtitle {
            color: #666;
            margin-bottom: 2rem;
        }

        .card {
            background-color: #ffffff;
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .card-header {
            background-color:rgb(109, 43, 184) !important;
            color: white;
            padding: 1rem 1.5rem;
            font-weight: 500;
            border-bottom: none;
        }

        .card-body {
            padding: 1.5rem;
        }

        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .form-control {
            border-radius: 6px;
            padding: 0.6rem 1rem;
            border: 1px solid #ddd;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        .btn-blue {
            background-color: var(--blue-color);
            border-color: var(--blue-color);
            color: white;
        }

        .btn-blue:hover {
            background-color: #1565C0;
            border-color: #1565C0;
            color: white;
        }

        /* Password visibility toggle */
        .password-wrapper {
            position: relative;
        }
        .password-wrapper input[type="password"],
        .password-wrapper input[type="text"] {
            padding-right: 40px;
        }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #6a11cb;
            cursor: pointer;
            font-size: 1rem;
            line-height: 1;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            font-weight: 600;
            color: #444;
            background-color: #f9f9f9;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }

        .table td, .table th {
            padding: 1rem;
            vertical-align: middle;
        }

        .badge {
            padding: 0.5rem 0.8rem;
            border-radius: 4px;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .badge-admin {
            background-color: var(--primary-color);
            color: white;
        }

        .badge-principal {
            background-color: #6f42c1;
            color: white;
        }

        .badge-user {
            background-color: var(--blue-color);
            color: white;
        }

        .action-btn {
            color: #666;
            margin-right: 0.5rem;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .action-btn:hover {
            transform: scale(1.2);
        }

        .edit-btn {
            color: var(--blue-color);
        }

        .delete-btn {
            color: #dc3545;
        }

        .contact-links a {
            margin-right: 0.45rem;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .required-field::after {
            content: " *";
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
    <!-- Sidebar Start -->
    <div class="sidebar" id="sidebar">
    <div class="logo-container">
                <img src="1234.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo ucfirst($admin_info['role']); ?></h4>
            </div>
        <ul class="nav-menu list-unstyled">
            <li class="nav-item"><a href="dashboard_admin.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="search_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-search"></i><span>Search Products</span></a></li>
            <li class="nav-item"><a href="rejected_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
            <li class="nav-item"><a href="manage_users.php" class="nav-link d-flex align-items-center active"><i class="fas fa-users"></i><span>Manage Users</span></a></li>
            <li class="nav-item"><a href="admin_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
            <li class="nav-item"><a href="index.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>logout</span></a></li>
        </ul>
    </div>
    <!-- Sidebar End -->

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <h1 class="page-title fade-in">User Management</h1>
            <p class="page-subtitle fade-in-delay-1">Manage user accounts in the system</p>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show fade-in-delay-1" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php 
                    echo $_SESSION['success_msg'];
                    unset($_SESSION['success_msg']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show fade-in-delay-1" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php 
                    echo $_SESSION['error_msg'];
                    unset($_SESSION['error_msg']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['auth_setup'])): ?>
                <div class="card mb-3">
                    <div class="card-header" style="background-color: rgb(109, 43, 184) !important; color: white;">
                        <i class="fas fa-qrcode me-2"></i>
                        Authenticator Setup (Scan QR)
                    </div>
                    <div class="card-body text-center">
                        <p class="mb-2">User: <strong><?php echo htmlspecialchars($_SESSION['auth_setup']['username'] ?? ''); ?></strong></p>
                        <img src="<?php echo htmlspecialchars($_SESSION['auth_setup']['qr_url'] ?? ''); ?>" alt="Authenticator QR" style="width: 220px; height: 220px;" />
                        <div class="mt-3">
                            <div class="text-muted mb-1">Manual secret key (keep this safe):</div>
                            <div style="font-family: Consolas, monospace; word-break: break-all;">
                                <?php echo htmlspecialchars($_SESSION['auth_setup']['secret'] ?? ''); ?>
                            </div>
                        </div>
                        <p class="text-muted mt-3 mb-0" style="font-size: 0.9rem;">
                            After scanning, the user will get 6-digit codes in Google/Microsoft Authenticator.
                        </p>
                        <?php unset($_SESSION['auth_setup']); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Add New User -->
            <div class="card fade-in-delay-2">
                <div class="card-header">
                    <i class="fas fa-user-plus me-2"></i>
                    Add New User
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label required-field">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label required-field">Password</label>
                                <div class="password-wrapper">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button type="button" class="toggle-password" data-target="password" aria-label="Show password">&#128065;</button>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label required-field">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role">
                                    <option value="user">User</option>
                                    <option value="admin">Administrator</option>
                                    <?php if ($_SESSION['role'] === 'principal'): ?>
                                        <option value="principal">Principal</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="phone" name="phone" placeholder="0123456789">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="enable_authenticator" name="enable_authenticator">
                                    <label class="form-check-label" for="enable_authenticator">
                                        Enable Google Authenticator (generate QR)
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" name="add_user" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>
                                Add User
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- User List -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list me-2"></i>
                    User List
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Created On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($users) > 0): ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                            <td>
                                                <?php
                                                $phoneRaw = trim((string) ($user['phone'] ?? ''));
                                                $phoneTel = preg_replace('/\s+/', '', $phoneRaw);
                                                $phoneWa = normalize_phone_for_whatsapp($phoneRaw);
                                                ?>
                                                <?php if ($phoneRaw !== ''): ?>
                                                    <div><?php echo htmlspecialchars($phoneRaw); ?></div>
                                                    <div class="contact-links">
                                                        <a href="tel:<?php echo htmlspecialchars($phoneTel); ?>" title="Call">
                                                            <i class="fas fa-phone-alt"></i> Call
                                                        </a>
                                                        <a href="https://wa.me/<?php echo htmlspecialchars($phoneWa); ?>" target="_blank" rel="noopener noreferrer" title="WhatsApp">
                                                            <i class="fab fa-whatsapp"></i> WhatsApp
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['role'] == 'admin'): ?>
                                                    <span class="badge badge-admin">Administrator</span>
                                                <?php elseif ($user['role'] == 'principal'): ?>
                                                    <span class="badge badge-principal">Principal</span>
                                                <?php else: ?>
                                                    <span class="badge badge-user">User</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <?php if ($_SESSION['role'] === 'principal' || $_SESSION['role'] === 'admin'): ?>
                                                    <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="action-btn edit-btn" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <a href="manage_users.php?action=delete&id=<?php echo $user['id']; ?>" 
                                                           class="action-btn delete-btn" 
                                                           title="Delete"
                                                           onclick="return confirm('Are you sure you want to delete this user?');">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">View only</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">No users found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const current = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href') === current) {
                    link.classList.add('active');
                }
            });

            // Password eye toggle for Add User form
            document.querySelectorAll('.toggle-password').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const input = document.getElementById(btn.getAttribute('data-target'));
                    if (!input) return;
                    const hidden = input.type === 'password';
                    input.type = hidden ? 'text' : 'password';
                    btn.innerHTML = hidden ? '&#128584;' : '&#128065;';
                    btn.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
                });
            });
        });
    </script>
    <script>
        // Sidebar hover and click sounds with fallback
        (function(){
            if (window.__sidebarSoundsInit) return; window.__sidebarSoundsInit = true;
            document.addEventListener('DOMContentLoaded', function(){
                var links = document.querySelectorAll('.sidebar .nav-link');
                if (!links.length) return;
                function makeSound(primary, fallback){
                    var a = new Audio(primary);
                    a.preload = 'auto';
                    var triedFallback = false;
                    a.addEventListener('error', function(){
                        if (!triedFallback && fallback){
                            triedFallback = true;
                            a.src = fallback;
                            a.load();
                        }
                    });
                    return a;
                }
                var hoverSound = makeSound('hover.mp3', 'switch-sound.mp3');
                var clickSound = makeSound('click.mp3', 'switch-sound.mp3');
                links.forEach(function(el){
                    el.addEventListener('mouseenter', function(){ try { hoverSound.currentTime = 0; hoverSound.play(); } catch(e){} });
                    el.addEventListener('click', function(){ try { clickSound.currentTime = 0; clickSound.play(); } catch(e){} }, { capture: true });
                });
            });
        })();
    </script>
</body>
</html> 