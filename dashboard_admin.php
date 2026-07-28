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

// Check if user is logged in and is admin or principal
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'principal')) {
    header("Location: index.php");
    exit();
}

// Get admin/principal info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->query("SELECT * FROM users WHERE id = $admin_id AND (role = 'admin' OR role = 'principal')");
$admin_info = $admin_query ? $admin_query->fetch_assoc() : null;

// Report approval/rejection functionality removed

// Handle product addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = clean_input($_POST['name']);
    $category = clean_input($_POST['category']);
    $quantity = intval($_POST['quantity']);
    $location = clean_input($_POST['location']);
    
    // Check if SKU already exists
    $check_sql = "SELECT id FROM products WHERE name = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if (!$check_stmt) {
        $_SESSION['error_msg'] = "Error checking SKU: " . $conn->error;
    } else {
        $check_stmt->bind_param("s", $name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $_SESSION['error_msg'] = "A product with the name '$name' already exists. Please choose a different name.";
            $check_stmt->close();
        } else {
            $check_stmt->close();
            
            // Handle file upload
    $picture_path = '';
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
        $upload_dir = 'uploads/products/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['picture']['tmp_name'], $upload_path)) {
                $picture_path = $upload_path;
            } else {
                $_SESSION['error_msg'] = "Error uploading picture.";
            }
        } else {
            $_SESSION['error_msg'] = "Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.";
        }
            }
            
            // Only insert if no errors occurred
            if (!isset($_SESSION['error_msg'])) {
                // Insert new product
                $insert_sql = "INSERT INTO products (name, category, quantity, location, picture, created_by) VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                
                // Check if prepare was successful
                if (!$insert_stmt) {
                    $_SESSION['error_msg'] = "Error preparing statement: " . $conn->error;
                } else {
                    $insert_stmt->bind_param("ssisss", $name, $category, $quantity, $location, $picture_path, $_SESSION['user_id']);
                    
                    if ($insert_stmt->execute()) {
                        $_SESSION['success_msg'] = "Product added successfully!";
                    } else {
                        $_SESSION['error_msg'] = "Error adding product: " . $insert_stmt->error;
                    }
                    $insert_stmt->close();
                }
            }
        }
    }
}

// Handle product update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $product_id = intval($_POST['product_id']);
    $name = clean_input($_POST['name']);
    $category = clean_input($_POST['category']);
    $quantity = intval($_POST['quantity']);
    $location = clean_input($_POST['location']);
    
    // Handle file upload for update
    $picture_path = '';
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
        $upload_dir = 'uploads/products/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['picture']['tmp_name'], $upload_path)) {
                $picture_path = $upload_path;
            } else {
                $_SESSION['error_msg'] = "Error uploading picture.";
            }
        } else {
            $_SESSION['error_msg'] = "Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.";
        }
    }
    
    // Update product
    if (!empty($picture_path)) {
        $update_sql = "UPDATE products SET name = ?, category = ?, quantity = ?, location = ?, picture = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        
        if (!$update_stmt) {
            $_SESSION['error_msg'] = "Error preparing update statement: " . $conn->error;
        } else {
            $update_stmt->bind_param("ssissi", $name, $category, $quantity, $location, $picture_path, $product_id);
        }
    } else {
        $update_sql = "UPDATE products SET name = ?, category = ?, quantity = ?, location = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        
        if (!$update_stmt) {
            $_SESSION['error_msg'] = "Error preparing update statement: " . $conn->error;
        } else {
            $update_stmt->bind_param("ssisssi", $name, $category, $quantity, $location, $product_id);
        }
    }
    
    if (isset($update_stmt) && $update_stmt) {
        if ($update_stmt->execute()) {
            $_SESSION['success_msg'] = "Product updated successfully!";
        } else {
            $_SESSION['error_msg'] = "Error updating product: " . $update_stmt->error;
        }
        $update_stmt->close();
    }
}

// Handle product deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete_product' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    
    $delete_sql = "DELETE FROM products WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    
    if (!$delete_stmt) {
        $_SESSION['error_msg'] = "Error preparing delete statement: " . $conn->error;
    } else {
        $delete_stmt->bind_param("i", $product_id);
        
        if ($delete_stmt->execute()) {
            $_SESSION['success_msg'] = "Product deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting product: " . $delete_stmt->error;
        }
        $delete_stmt->close();
    }
}

// Get all products
$products_sql = "SELECT p.*, u.full_name as created_by_name FROM products p LEFT JOIN users u ON p.created_by = u.id ORDER BY p.id DESC LIMIT 1";
$products_result = $conn->query($products_sql);
$products = [];
if ($products_result) {
    while ($row = $products_result->fetch_assoc()) {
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
    <title>Admin Dashboard - e-RPH</title>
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

        .header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text {
            font-size: 24px;
            color: white;
            font-weight: 600;
        }

        .admin-controls {
            display: flex;
            gap: 10px;
        }

        .admin-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            text-decoration: none;
        }

        .logout-btn {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .logout-btn:hover {
            background-color: rgba(255, 255, 255, 0.3);
            color: white;
        }

        /* Product Management Styles */
        .warehouse-section {
            margin-top: 2rem;
        }

        .required-field::after {
            content: " *";
            color: #dc3545;
        }

        .badge {
            padding: 0.5rem 0.8rem;
            border-radius: 4px;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .bg-warning {
            background-color: #ffc107 !important;
            color: #000 !important;
        }

        .bg-success {
            background-color: #198754 !important;
            color: #fff !important;
        }

        .bg-secondary {
            background-color: #6c757d !important;
            color: #fff !important;
        }

        .bg-danger {
            background-color: #dc3545 !important;
            color: #fff !important;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            border-radius: 0.25rem;
        }

        /* Ensure action buttons have equal size */
        .action-btn-equal {
            min-width: 88px;
            text-align: center;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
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

        .form-control, .form-select {
            border-radius: 6px;
            padding: 0.6rem 1rem;
            border: 1px solid #ddd;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(106, 17, 203, 0.25);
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

        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .alert {
            border: none;
            border-radius: 10px;
            padding: 1.25rem;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            color: #198754;
            border-left: 4px solid #198754;
        }

        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-left: 4px solid #dc3545;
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
            <li class="nav-item"><a href="manage_users.php" class="nav-link d-flex align-items-center"><i class="fas fa-users"></i><span>Manage Users</span></a></li>
            <li class="nav-item"><a href="admin_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
            <li class="nav-item"><a href="index.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>logout</span></a></li>
        </ul>
    </div>
    <!-- Sidebar End -->

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_msg']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error_msg']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <div class="header fade-in">
                <div class="welcome-text">
                    Welcome back, <?php echo htmlspecialchars($admin_info['full_name']); ?>!
                </div>
                <div class="admin-controls">
                    <a href="logout.php" class="admin-btn logout-btn">Logout</a>
                </div>
            </div>

            <!-- Warehouse Section -->
            <div class="warehouse-section" id="warehouse">
                <!-- Add New Product -->
                <div class="card fade-in-delay-2">
                    <div class="card-header">
                        <i class="fas fa-plus me-2"></i>
                        Add New Product
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label required-field">Stock Keeping Unit (SKU)</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="category" class="form-label">Category</label>
                                    <input type="text" class="form-control" id="category" name="category">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="quantity" class="form-label">Quantity</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="location" class="form-label">Location</label>
                                    <input type="text" class="form-control" id="location" name="location">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="picture" class="form-label">Product Picture</label>
                                    <input type="file" class="form-control" id="picture" name="picture" accept="image/*">
                                    <small class="form-text text-muted">JPG, PNG, GIF, WebP (Max 5MB)</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="submit" name="add_product" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Add Product
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Products List -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-list me-2"></i>
                        Products List
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Picture</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Quantity</th>
                                        <th>Location</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($products) > 0): ?>
                                        <?php foreach ($products as $product): ?>
                                            <tr>
                                                <td><?php echo $product['id']; ?></td>
                                                <td>
                                                    <?php if (!empty($product['picture']) && file_exists($product['picture'])): ?>
                                                        <img src="<?php echo htmlspecialchars($product['picture']); ?>" alt="Product Image" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-light d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 4px;">
                                                            <i class="fas fa-image text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="badge bg-success">
                                                        <?php echo $product['quantity']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($product['location'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-primary action-btn-equal" onclick="editProduct(<?php echo $product['id']; ?>)">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                                    <a href="dashboard_admin.php?action=delete_product&id=<?php echo $product['id']; ?>" 
                                                       class="btn btn-sm btn-danger action-btn-equal" 
                                                       onclick="return confirm('Are you sure you want to delete this product?');">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">No products found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ensure the active link is highlighted
            const current = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href') === current) {
                    link.classList.add('active');
                }
            });
        });

        // Product management functions
        function editProduct(productId) {
            // For now, we'll use a simple prompt-based edit
            // In a real application, you'd want a proper modal or separate edit page
            const newName = prompt('Enter new SKU:');
            if (newName && newName.trim() !== '') {
                // Create a form to submit the update
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="update_product" value="1">
                    <input type="hidden" name="product_id" value="${productId}">
                    <input type="hidden" name="name" value="${newName.trim()}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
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