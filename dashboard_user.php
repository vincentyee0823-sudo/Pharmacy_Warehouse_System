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

// Check if user is logged in and is user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_query = $conn->query("SELECT * FROM users WHERE id = $user_id AND role = 'user'");
$user_info = $user_query->fetch_assoc();

// Search functionality
$search_term = isset($_GET['search']) ? clean_input($_GET['search']) : '';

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

// Build the complete query
$sql = "SELECT p.*, u.full_name as created_by_name FROM products p LEFT JOIN users u ON p.created_by = u.id";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

$sql .= " ORDER BY p.name ASC";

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/head_meta.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - e-RPH</title>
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

        .user-controls {
            display: flex;
            gap: 10px;
        }

        .user-btn {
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

        .form-control {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }

        .form-control:focus {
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

        .product-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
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

        .image-zoom-modal {
            display: none;
            position: fixed;
            z-index: 2000;
            inset: 0;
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
                <h4 class="mb-0"><?php echo ucfirst($user_info['role']); ?></h4>
            </div>
            <ul class="nav-menu list-unstyled">
                <li class="nav-item"><a href="dashboard_user.php" class="nav-link d-flex align-items-center active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="user_rejected_product.php" class="nav-link d-flex align-items-center"><i class="fas fa-ban"></i><span>Rejected Product</span></a></li>
                <li class="nav-item"><a href="user_profile.php" class="nav-link d-flex align-items-center"><i class="fas fa-user-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link d-flex align-items-center"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
        </div>
        <!-- Sidebar End -->

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div class="welcome-text">
                    Welcome back, <?php echo htmlspecialchars($user_info['full_name']); ?>!
                </div>
                <div class="user-controls">
                    <a href="logout.php" class="user-btn logout-btn">Logout</a>
                </div>
            </div>

            <div class="search-container">
                <!-- Header -->
                <div class="search-header">
                    <h1><i class="fas fa-search me-3"></i>Search Products</h1>
                    <p class="mb-0">Find and view products in the warehouse (View Only)</p>
                </div>

                <!-- Search Form -->
                <div class="search-form">
                    <form method="GET" action="">
                        <div class="row">
                            <div class="col-md-10 mb-3">
                                <label for="search" class="form-label">Search Term</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search_term); ?>" 
                                       placeholder="Search by name or category...">
                            </div>
                            <div class="col-md-2 mb-3 d-flex align-items-end">
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Results -->
                <div class="results-container">
                    <div class="results-header">
                        <div class="results-count">
                            <i class="fas fa-list me-2"></i>
                            <?php echo count($products); ?> product(s) found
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
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if (($product['status'] ?? 'active') === 'rejected'): ?>
                                                    <i class="fas fa-times-circle status-icon rejected" title="Rejected by admin"></i>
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
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h4>No products found</h4>
                            <p>Try adjusting your search criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="imageZoomModal" class="image-zoom-modal" aria-hidden="true">
        <div class="image-zoom-content">
            <button type="button" class="image-zoom-close" id="imageZoomClose" aria-label="Close">&times;</button>
            <img id="imageZoomPreview" src="" alt="Zoomed Product Image">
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

            // Auto-search functionality
            const searchInput = document.getElementById('search');
            let timer = null;
            searchInput.addEventListener('input', function() {
                clearTimeout(timer);
                timer = setTimeout(function() {
                    const value = searchInput.value;
                    const params = new URLSearchParams({search: value});
                    fetch('dashboard_user.php?' + params.toString(), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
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

            const imageZoomModal = document.getElementById('imageZoomModal');
            const imageZoomPreview = document.getElementById('imageZoomPreview');
            const imageZoomClose = document.getElementById('imageZoomClose');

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
</body>
</html>