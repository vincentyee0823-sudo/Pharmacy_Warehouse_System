<?php
session_start();
require_once 'db_connect.php';
require_once 'recovery_utils.php';

// Check if user is logged in and is admin or principal
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'principal')) {
    header("Location: index.php");
    exit();
}

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_msg'] = "No user specified for editing.";
    header("Location: manage_users.php");
    exit();
}

$user_id = intval($_GET['id']);

// Get user data
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if ($user_result->num_rows === 0) {
    $_SESSION['error_msg'] = "User not found.";
    header("Location: manage_users.php");
    exit();
}

$user = $user_result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = clean_input($_POST['full_name']);
    $role = clean_input($_POST['role']);
    $status = clean_input($_POST['status']);
    $phone = clean_input($_POST['phone'] ?? '');
    $regenerate_authenticator = isset($_POST['regenerate_authenticator']) && $_POST['regenerate_authenticator'] === '1';
    
    // Keep recovery phone unique.
    $duplicate_sql = "SELECT id FROM users WHERE id <> ? AND (phone <> '' AND phone = ?) LIMIT 1";
    $duplicate_stmt = $conn->prepare($duplicate_sql);
    $duplicate_stmt->bind_param("is", $user_id, $phone);
    $duplicate_stmt->execute();
    $duplicate_result = $duplicate_stmt->get_result();

    if ($duplicate_result->num_rows > 0) {
        $_SESSION['error_msg'] = "Phone number is already used by another user.";
    } else {
        // Update user data
        $update_sql = "UPDATE users SET full_name = ?, role = ?, status = ?, phone = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssssi", $full_name, $role, $status, $phone, $user_id);
        
        if ($update_stmt->execute()) {
            // Check if password should be updated
            if (!empty($_POST['password'])) {
                $password = clean_input($_POST['password']);
                
                $password_sql = "UPDATE users SET password = ? WHERE id = ?";
                $password_stmt = $conn->prepare($password_sql);
                $password_stmt->bind_param("si", $password, $user_id);
                $password_stmt->execute();
            }

            if ($regenerate_authenticator) {
                $newSecret = generate_totp_secret();
                $secretStmt = $conn->prepare("UPDATE users SET authenticator_secret = ? WHERE id = ? LIMIT 1");
                $secretStmt->bind_param("si", $newSecret, $user_id);
                $secretStmt->execute();

                $issuer = "WarehouseSystem";
                $otpauth = build_otpauth_uri($issuer, $user['username'], $newSecret);
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" . urlencode($otpauth);

                $_SESSION['auth_setup'] = [
                    'qr_url' => $qrUrl,
                    'secret' => $newSecret,
                    'username' => $user['username']
                ];
            }

            $_SESSION['success_msg'] = "User updated successfully!";
            header("Location: edit_user.php?id=" . $user_id);
            exit();
        } else {
            $_SESSION['error_msg'] = "Error updating user: " . $conn->error;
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
    <title>Edit User - e-RPH</title>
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
            color: #333;
            padding: 0.8rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 8px;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background-color: var(--background-color);
        }

        .page-title {
            margin-bottom: 0.5rem;
            color: #333;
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
        }

        .card-header {
            background-color: var(--blue-color) !important;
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

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }

        .required-field::after {
            content: " *";
            color: #dc3545;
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
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="logo-container">
                <img src="1234.png" alt="School Logo" class="img-fluid">
            </div>
            <ul class="nav-menu list-unstyled">
                <li class="nav-item"><a href="dashboard_admin.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="search_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-search"></i><span>Search Products</span></a></li>
                <li class="nav-item"><a href="rejected_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
                <li class="nav-item"><a href="manage_users.php" class="nav-link d-flex align-items-center"><i class="fas fa-users"></i><span>Manage Users</span></a></li>
                <li class="nav-item"><a href="admin_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <h1 class="page-title">Edit User</h1>
            <p class="page-subtitle">Update user information</p>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php 
                    echo $_SESSION['error_msg'];
                    unset($_SESSION['error_msg']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php
                    echo $_SESSION['success_msg'];
                    unset($_SESSION['success_msg']);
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

            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-edit me-2"></i>
                    Edit User: <?php echo htmlspecialchars($user['username']); ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <div class="form-text">Username cannot be changed</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Leave blank to keep current password">
                                <div class="form-text">Fill only if you want to change the password</div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label required-field">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label required-field">Role</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="user" <?php echo ($user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                                    <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label required-field">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active" <?php echo ($user['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($user['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Created On</label>
                                <input type="text" class="form-control" value="<?php echo date('F d, Y H:i', strtotime($user['created_at'])); ?>" disabled>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="0123456789">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="form-text">
                                            Authenticator status:
                                            <strong><?php echo !empty($user['authenticator_secret']) ? 'Enabled' : 'Not enabled'; ?></strong>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="1" id="regenerate_authenticator" name="regenerate_authenticator">
                                            <label class="form-check-label" for="regenerate_authenticator">
                                                Regenerate QR / secret
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-text mt-1">If checked, the old secret will be replaced.</div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mt-3">
                            <a href="manage_users.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Users
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Update User
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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