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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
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
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "Error updating profile.";
        }
    }
    
    // Password change functionality removed from user profile
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - e-RPH</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6a11cb;
            --primary-hover: #5a0db3;
            --background-color: #f5f5f5;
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
            color: #000 !important;
            padding: 0.8rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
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
            color: #000 !important;
        }
        .nav-link span { color:#000 !important; }
        .sidebar { overflow-y: auto; }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background-color: var(--background-color);
        }

        .header {
            background-color: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        .profile-header {
            background: linear-gradient(45deg, #2c3e50, #3498db);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background-color: white;
            border-radius: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .profile-avatar i {
            font-size: 3rem;
            color: var(--primary-color);
        }

        .card {
            background-color: #ffffff;
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }

        .card-header {
            background-color: var(--primary-color) !important;
            color: white;
            padding: 0.8rem 1.2rem;
            font-weight: 500;
            font-size: 1rem;
            border-bottom: none;
        }

        .card-header i {
            color: white;
        }

        .card-body {
            padding: 1rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.6rem 1.5rem;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        .form-control {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            border: 2px solid #eee;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
        }

        .table {
            margin-bottom: 0;
        }

        .table td, .table th {
            padding: 0.5rem;
            vertical-align: middle;
            border-bottom: 1px solid #eee;
        }

        .table tr:last-child td,
        .table tr:last-child th {
            border-bottom: none;
        }

        .badge {
            padding: 0.3rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 6px;
            font-weight: 500;
        }

        .alert {
            border-radius: 10px;
            padding: 1rem 1.5rem;
        }

        .form-label {
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .form-text {
            font-size: 0.8rem;
            margin-top: 0.2rem;
        }

        .mb-3 {
            margin-bottom: 0.8rem !important;
        }

        .btn {
            padding: 0.4rem 1rem;
            font-size: 0.9rem;
        }

        .profile-header {
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            margin-bottom: 0.8rem;
        }

        .profile-avatar i {
            font-size: 2rem;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 180px;
            color: #333;
            display: flex;
            align-items: center;
        }

        .info-label i {
            width: 20px;
            margin-right: 8px;
        }

        .info-value {
            flex: 1;
        }

        .badge-admin {
            background-color: var(--primary-color);
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: normal;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
    <!-- Sidebar Start -->
    <div class="sidebar" id="sidebar">
    <div class="logo-container">
                <img src="1234.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo isset($user['role']) ? ucfirst($user['role']) : 'User'; ?></h4>
            </div>
        <ul class="nav-menu list-unstyled">
        <li class="nav-item"><a href="dashboard_user.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
        <li class="nav-item"><a href="rejected_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
        <li class="nav-item"><a href="profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
        <li class="nav-item"><a href="index.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>logout</span></a></li>
    </ul>
    </div>
    <!-- Sidebar End -->
        <div class="main-content">
            <div class="row">
                <!-- Account Information -->
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-info-circle me-2"></i>
                            Account Information
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-user"></i>
                                    Username:
                                </div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($user['username']); ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-id-card"></i>
                                    Full Name:
                                </div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-shield-alt"></i>
                                    Role:
                                </div>
                                <div class="info-value">
                                    <span class="badge-admin">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-calendar-alt"></i>
                                    Registration Date:
                                </div>
                                <div class="info-value">
                                    <?php echo date('F d, Y', strtotime($user['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile -->
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-edit me-2"></i>
                            Edit Profile
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="username" class="form-label">
                                        <i class="fas fa-user me-2"></i>
                                        Username
                                    </label>
                                    <input type="text" class="form-control bg-light" id="username" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                    <div class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Username cannot be changed
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">
                                        <i class="fas fa-id-card me-2"></i>
                                        Full Name
                                    </label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Change Password section removed -->
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add active class to current nav item
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                if (link.getAttribute('href') === 'profile.php') {
                    link.classList.add('active');
                }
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