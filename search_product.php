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

// Get user info
$user_id = $_SESSION['user_id'];
$user_query = $conn->query("SELECT * FROM users WHERE id = $user_id");
$user_info = $user_query ? $user_query->fetch_assoc() : null;

// Search and filter parameters
$search_term = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? clean_input($_GET['category']) : '';
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';
$location_filter = isset($_GET['location']) ? clean_input($_GET['location']) : '';
$sort_by = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'name';
$sort_order = isset($_GET['order']) ? clean_input($_GET['order']) : 'ASC';

// Build the search query
$where_conditions = [];
$params = [];
$param_types = '';

// Search term
if (!empty($search_term)) {
    $where_conditions[] = "(name LIKE ? OR category LIKE ?)";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ss';
}

// Category filter
if (!empty($category_filter)) {
    $where_conditions[] = "category = ?";
    $params[] = $category_filter;
    $param_types .= 's';
}

// Status filter
if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

// Location filter
if (!empty($location_filter)) {
    $where_conditions[] = "location = ?";
    $params[] = $location_filter;
    $param_types .= 's';
}

// Build the complete query
$sql = "SELECT p.*, u.full_name as created_by_name FROM products p LEFT JOIN users u ON p.created_by = u.id";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// Add sorting
$allowed_sort_fields = ['name', 'category', 'quantity', 'location', 'created_at'];
$allowed_sort_orders = ['ASC', 'DESC'];

if (in_array($sort_by, $allowed_sort_fields)) {
    $sql .= " ORDER BY p.$sort_by";
    if (in_array($sort_order, $allowed_sort_orders)) {
        $sql .= " $sort_order";
    } else {
        $sql .= " ASC";
    }
} else {
    $sql .= " ORDER BY p.name ASC";
}

// Execute the query
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Get unique values for filter dropdowns
$categories_sql = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category";
$categories_result = $conn->query($categories_sql);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row['category'];
}

$locations_sql = "SELECT DISTINCT location FROM products WHERE location IS NOT NULL AND location != '' ORDER BY location";
$locations_result = $conn->query($locations_sql);
$locations = [];
while ($row = $locations_result->fetch_assoc()) {
    $locations[] = $row['location'];
}

// Handle product deletion at the top of the file
if (isset($_GET['action']) && $_GET['action'] == 'delete_product' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $delete_sql = "DELETE FROM products WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    if ($delete_stmt) {
        $delete_stmt->bind_param("i", $product_id);
        $delete_stmt->execute();
        $delete_stmt->close();
        $_SESSION['success_msg'] = "Product deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Error deleting product.";
    }
    header("Location: search_product.php");
    exit();
}

// Handle product rejection
if (isset($_GET['action']) && $_GET['action'] == 'reject_product' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $reject_sql = "UPDATE products SET status = 'rejected' WHERE id = ?";
    $reject_stmt = $conn->prepare($reject_sql);
    if ($reject_stmt) {
        $reject_stmt->bind_param("i", $product_id);
        $reject_stmt->execute();
        $reject_stmt->close();
        $_SESSION['success_msg'] = "Product rejected successfully!";
    } else {
        $_SESSION['error_msg'] = "Error rejecting product.";
    }
    header("Location: search_product.php");
    exit();
}

// Handle product update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $name = clean_input($_POST['name'] ?? '');
    $category = clean_input($_POST['category'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $location = clean_input($_POST['location'] ?? '');

    if ($product_id <= 0 || $name === '') {
        $_SESSION['error_msg'] = "Invalid product update data.";
    } else {
        $check_sql = "SELECT id FROM products WHERE name = ? AND id <> ? LIMIT 1";
        $check_stmt = $conn->prepare($check_sql);
        if ($check_stmt) {
            $check_stmt->bind_param("si", $name, $product_id);
            $check_stmt->execute();
            $exists = $check_stmt->get_result()->fetch_assoc();
            $check_stmt->close();
            if ($exists) {
                $_SESSION['error_msg'] = "Another product with this SKU already exists.";
            }
        }

        if (!isset($_SESSION['error_msg'])) {
            $update_sql = "UPDATE products SET name = ?, category = ?, quantity = ?, location = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            if ($update_stmt) {
                $update_stmt->bind_param("ssisi", $name, $category, $quantity, $location, $product_id);
                if ($update_stmt->execute()) {
                    $_SESSION['success_msg'] = "Product updated successfully!";
                } else {
                    $_SESSION['error_msg'] = "Error updating product.";
                }
                $update_stmt->close();
            } else {
                $_SESSION['error_msg'] = "Error preparing update.";
            }
        }
    }
    header("Location: search_product.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Products - e-RPH</title>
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

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.55s ease forwards;
        }

        .fade-in-delay-1 {
            opacity: 0;
            animation: fadeInUp 0.55s ease 0.1s forwards;
        }

        .fade-in-delay-2 {
            opacity: 0;
            animation: fadeInUp 0.55s ease 0.2s forwards;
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

        .search-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .search-header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .search-form {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .form-control, .form-select {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(106, 17, 203, 0.25);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        /* Keep action buttons in table the same size */
        .table .btn.btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .action-btn-equal {
            min-width: 88px;
            text-align: center;
            padding: 0.25rem 0.5rem !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
        }

        .btn-outline-secondary {
            border-radius: 8px;
            padding: 0.5rem 1rem;
        }

        .results-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .results-header {
            background: #f8f9fa;
            padding: 1.5rem;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .results-count {
            font-weight: 600;
            color: var(--primary-color);
        }

        .sort-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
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
            border-top: none;
        }

        .table td, .table th {
            padding: 1rem;
            vertical-align: middle;
            border-color: #e9ecef;
        }

        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            cursor: zoom-in;
        }

        .product-image-placeholder {
            width: 60px;
            height: 60px;
            background-color: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
        }

        .status-icon {
            font-size: 1.15rem;
        }

        .status-icon.verified {
            color: #198754;
        }

        .status-icon.rejected {
            color: #dc3545;
        }

        .badge {
            padding: 0.5rem 0.8rem;
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.8rem;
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

        .product-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .product-description {
            font-size: 0.875rem;
            color: #6c757d;
            line-height: 1.4;
        }

        .no-results {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }

        .filter-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .filter-tag {
            background-color: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-tag .remove {
            cursor: pointer;
            font-weight: bold;
        }

        .filter-tag .remove:hover {
            color: #ffc107;
        }

        .image-zoom-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(0, 0, 0, 0.75);
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .image-zoom-modal.show {
            display: flex;
        }

        .image-zoom-content {
            position: relative;
            max-width: 90vw;
            max-height: 90vh;
        }

        .image-zoom-content img {
            max-width: 90vw;
            max-height: 90vh;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }

        .image-zoom-close {
            position: absolute;
            top: -12px;
            right: -12px;
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 50%;
            background: #fff;
            color: #333;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Start -->
        <div class="sidebar" id="sidebar">
        <div class="logo-container">
                <img src="1234.png" alt="School Logo" class="img-fluid">
                <h4 class="mb-0"><?php echo isset($user_info['role']) ? ucfirst($user_info['role']) : 'User'; ?></h4>
            </div>
            <ul class="nav-menu list-unstyled">
                <li class="nav-item"><a href="dashboard_admin.php" class="nav-link d-flex align-items-center"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="search_product.php" class="nav-link d-flex align-items-center active"><i class="fas fa-search"></i><span>Search Products</span></a></li>
                <li class="nav-item"><a href="rejected_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
                <li class="nav-item"><a href="manage_users.php" class="nav-link d-flex align-items-center"><i class="fas fa-users"></i><span>Manage Users</span></a></li>
                <li class="nav-item"><a href="admin_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </div>
        <!-- Sidebar End -->

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="search-container">
                <!-- Header -->
                <div class="search-header fade-in">
                    <h1><i class="fas fa-search me-3"></i>Search Products</h1>
                    <p class="mb-0">Find and filter products in your warehouse</p>
                </div>

        <!-- Search Form -->
        <div class="search-form fade-in-delay-1">
            <form method="GET" action="">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="search" class="form-label">Search Term</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search_term); ?>" 
                               placeholder="Search by name, description, or category...">
                    </div>
                </div>
            </form>

            <!-- Active Filters -->
            <?php if (!empty($search_term) || !empty($category_filter) || !empty($location_filter)): ?>
                <div class="filter-tags">
                    <span class="text-muted">Active filters:</span>
                    <?php if (!empty($search_term)): ?>
                        <span class="filter-tag">
                            Search: "<?php echo htmlspecialchars($search_term); ?>"
                            <a href="?<?php echo http_build_query(array_filter(['category' => $category_filter, 'location' => $location_filter, 'sort' => $sort_by, 'order' => $sort_order])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($category_filter)): ?>
                        <span class="filter-tag">
                            Category: <?php echo htmlspecialchars($category_filter); ?>
                            <a href="?<?php echo http_build_query(array_filter(['search' => $search_term, 'location' => $location_filter, 'sort' => $sort_by, 'order' => $sort_order])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($location_filter)): ?>
                        <span class="filter-tag">
                            Location: <?php echo htmlspecialchars($location_filter); ?>
                            <a href="?<?php echo http_build_query(array_filter(['search' => $search_term, 'category' => $category_filter, 'sort' => $sort_by, 'order' => $sort_order])); ?>" class="remove">×</a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Results -->
        <div class="results-container fade-in-delay-2">
            <div class="results-header">
                <div class="results-count">
                    <i class="fas fa-list me-2"></i>
                    <?php echo count($products); ?> product(s) found
                </div>
                <div class="sort-controls">
                    <small class="text-muted">Sorted by: <?php echo ucfirst(str_replace('_', ' ', $sort_by)); ?> (<?php echo $sort_order; ?>)</small>
                </div>
            </div>

            <?php if (count($products) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Verified</th>
                                <th>Picture</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Location</th>
                                <th>Date Added</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if (($product['status'] ?? 'active') === 'rejected'): ?>
                                            <i class="fas fa-times-circle status-icon rejected" title="Rejected"></i>
                                        <?php else: ?>
                                            <i class="fas fa-check-circle status-icon verified" title="Verified"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($product['picture']) && file_exists($product['picture'])): ?>
                                            <img src="<?php echo htmlspecialchars($product['picture']); ?>" 
                                                 alt="Product Image" class="product-image zoomable-image">
                                        <?php else: ?>
                                            <div class="product-image-placeholder">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge bg-success"><?php echo $product['quantity']; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['location'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                    <td>
                                        <button type="button"
                                                class="btn btn-sm btn-primary edit-product-btn action-btn-equal"
                                                data-id="<?php echo (int)$product['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>"
                                                data-category="<?php echo htmlspecialchars($product['category'] ?? '', ENT_QUOTES); ?>"
                                                data-quantity="<?php echo (int)$product['quantity']; ?>"
                                                data-location="<?php echo htmlspecialchars($product['location'] ?? '', ENT_QUOTES); ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if (($product['status'] ?? 'active') !== 'rejected'): ?>
                                        <a href="search_product.php?action=reject_product&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning action-btn-equal" onclick="return confirm('Reject this product?');"><i class="fas fa-ban"></i> Reject</a>
                                        <?php endif; ?>
                                        <a href="search_product.php?action=delete_product&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger action-btn-equal" onclick="return confirm('Are you sure you want to delete this product?');"><i class="fas fa-trash"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h4>No products found</h4>
                    <p>Try adjusting your search criteria or filters.</p>
                </div>
            <?php endif; ?>
        </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Product</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="update_product" value="1">
                        <input type="hidden" name="product_id" id="edit_product_id">
                        <div class="mb-3">
                            <label class="form-label">SKU</label>
                            <input type="text" class="form-control" name="name" id="edit_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" id="edit_category">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" class="form-control" name="quantity" id="edit_quantity">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" id="edit_location">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="imageZoomModalSearch" class="image-zoom-modal" aria-hidden="true">
        <div class="image-zoom-content">
            <button type="button" class="image-zoom-close" id="imageZoomCloseSearch" aria-label="Close">&times;</button>
            <img id="imageZoomPreviewSearch" src="" alt="Zoomed Product Image">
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
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const editModalEl = document.getElementById('editProductModal');
    const editModal = new bootstrap.Modal(editModalEl);
    const imageZoomModal = document.getElementById('imageZoomModalSearch');
    const imageZoomPreview = document.getElementById('imageZoomPreviewSearch');
    const imageZoomClose = document.getElementById('imageZoomCloseSearch');

    document.querySelectorAll('.edit-product-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_product_id').value = this.dataset.id || '';
            document.getElementById('edit_name').value = this.dataset.name || '';
            document.getElementById('edit_category').value = this.dataset.category || '';
            document.getElementById('edit_quantity').value = this.dataset.quantity || 0;
            document.getElementById('edit_location').value = this.dataset.location || '';
            editModal.show();
        });
    });

    document.addEventListener('click', function (event) {
        const zoomImg = event.target.closest('.zoomable-image');
        if (zoomImg) {
            imageZoomPreview.src = zoomImg.src;
            imageZoomModal.classList.add('show');
            imageZoomModal.setAttribute('aria-hidden', 'false');
            return;
        }

        if (event.target === imageZoomModal || event.target === imageZoomClose) {
            imageZoomModal.classList.remove('show');
            imageZoomModal.setAttribute('aria-hidden', 'true');
            imageZoomPreview.src = '';
        }
    });

    const searchInput = document.getElementById('search');
    let timer = null;
    searchInput.addEventListener('input', function() {
        clearTimeout(timer);
        timer = setTimeout(function() {
            const value = searchInput.value;
            const params = new URLSearchParams({search: value});
            fetch('search_product.php?' + params.toString(), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(response => response.text())
                .then(html => {
                    // Extract only the results-container div from the response
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newResults = doc.querySelector('.results-container');
                    const oldResults = document.querySelector('.results-container');
                    if (newResults && oldResults) {
                        oldResults.innerHTML = newResults.innerHTML;
                    }
                });
        }, 300); // debounce
    });
});
</script>
</body>
</html>
