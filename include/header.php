<?php
// Start session needed for login/logout functionality
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Include configuration
include_once __DIR__ . '/../config/db_connection.php';

// Calculate Cart Count for the badge
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart']);
}

// Get search term to persist in input box
$search_query = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PartsLo.pk - Auto Parts Online Store</title>
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons (Required for Cart Icon) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <!-- EMBEDDED GLOBAL CSS -->
    <style>
        :root {
            --primary-color: #007bff; /* Blue */
            --secondary-color: #f8f9fa; /* Light Gray */
            --accent-color: #28a745; /* Green */
            --text-color: #343a40; /* Dark Grey */
        }
        body {
            font-family: Arial, sans-serif;
            background-color: var(--secondary-color);
        }
        .navbar-custom {
            background-color: var(--primary-color);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .navbar-brand, .nav-link, .btn-outline-light {
            color: #ffffff !important;
        }
        .btn-outline-light:hover {
            color: var(--primary-color) !important;
            background-color: #ffffff;
            border-color: #ffffff;
        }
        .main-content {
            padding-top: 20px;
        }
        /* Badge style for cart */
        .badge-cart {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 0.7rem;
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
            <div class="container-fluid">
                <a class="navbar-brand fs-4" href="index.php">PartsLo.pk</a>
                
                <!-- Toggle Button for Mobile View -->
                <button class="navbar-toggler text-white border-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <i class="fas fa-bars text-white"></i>
                </button>

                <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                    
                    <!-- Search Form -->
                    <form class="d-flex me-3 mt-2 mt-lg-0 w-50" action="index.php" method="GET">
                        <input class="form-control me-2" type="search" name="search" 
                               placeholder="Search parts, models, or categories..." aria-label="Search" 
                               value="<?php echo $search_query; ?>">
                        <button class="btn btn-outline-light" type="submit">Search</button>
                    </form>
                    
                    <ul class="navbar-nav align-items-center mt-2 mt-lg-0">
                        <!-- Removed the dead "Categories search" button -->
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <!-- CART ICON (Visible only when logged in) -->
                            <li class="nav-item position-relative me-2">
                                <a href="buyer/cart.php" class="btn btn-outline-light position-relative">
                                    <i class="fas fa-shopping-cart"></i>
                                    <span class="badge rounded-pill bg-danger badge-cart cart-badge">
                                        <?php echo $cart_count; ?>
                                    </span>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link btn btn-outline-light me-2" href="<?php echo (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) ? 'admin/dashboard.php' : 'buyer/dashboard.php'; ?>">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link btn btn-outline-light" href="logout.php">LOG OUT</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link btn btn-outline-light me-2" href="login.php">LOG IN</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link btn btn-outline-light" href="signup.php">Sign up</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main class="main-content container-fluid">