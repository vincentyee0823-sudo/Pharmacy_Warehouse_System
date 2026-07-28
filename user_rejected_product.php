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

$user_id = $_SESSION['user_id'];
$user_query = $conn->query("SELECT * FROM users WHERE id = $user_id AND role = 'user'");
$user_info = $user_query ? $user_query->fetch_assoc() : null;

// Fetch rejected products (view-only for users)
$sql = "SELECT p.*, u.full_name AS created_by_name
        FROM products p
        LEFT JOIN users u ON p.created_by = u.id
        WHERE p.status = 'rejected'
        ORDER BY p.updated_at DESC, p.created_at DESC";
$result = $conn->query($sql);
$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rejected Products (User)</title>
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
        .nav-link { color: #333; padding: 0.8rem 1rem; margin-bottom: 0.5rem; border-radius: 8px; transition: all 0.3s ease; }
        .nav-link:hover, .nav-link.active { background-color: var(--primary-color); color: white !important; transform: translateX(5px); }
        .nav-link i { width: 24px; text-align: center; margin-right: 8px; }
        .main-content { flex: 1; margin-left: 280px; padding: 2rem; padding-top: 5rem; }
        .page-title { margin-bottom: 0.5rem; color: white; background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); padding: 1rem 1.5rem; border-radius: 10px; font-weight: 600; }
        .page-subtitle { color: #666; margin-bottom: 2rem; }
        .card { border: none; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .card-header { background-color: rgb(109, 43, 184) !important; color: white; padding: 1rem 1.5rem; font-weight: 500; border-bottom: none; }
    </style>
    <script>
        // Hard-block accidental form submissions triggering restore in other contexts
        document.addEventListener('submit', function(e){ e.preventDefault(); }, true);
    </script>
    <noscript>
        <!-- No JS dependency for view-only page -->
    </noscript>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar" id="sidebar">
            <div class="logo-container">
                <img src="1234.png" alt="Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo isset($user_info['role']) ? ucfirst($user_info['role']) : 'User'; ?></h4>
            </div>
            <ul class="nav-menu list-unstyled">
                <li class="nav-item"><a href="dashboard_user.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="user_rejected_product.php" class="nav-link d-flex align-items-center active"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
                <li class="nav-item"><a href="user_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </div>

        <div class="main-content" id="mainContent">
            <h1 class="page-title">Rejected Products</h1>
            <p class="page-subtitle">View the list of rejected products.</p>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list me-2"></i>
                    Rejected Product List
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Picture</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Quantity</th>
                                    <th>Location</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (count($products) > 0): ?>
                                <?php $rowNumber = 1; foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $rowNumber++; ?></td>
                                    <td>
                                        <?php if (!empty($product['picture']) && file_exists($product['picture'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['picture']); ?>" alt="Product Image" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                        <?php else: ?>
                                            <span class="text-muted">No Image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?></td>
                                    <td><?php echo (int)$product['quantity']; ?></td>
                                    <td><?php echo htmlspecialchars($product['location'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">No rejected products found.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

