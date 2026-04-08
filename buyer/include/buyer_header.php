<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Include global configuration (for DB connection)
include_once __DIR__ . '/../../config/db_connection.php';

// Check if user is logged in AND is NOT an admin
if (!isset($_SESSION['user_id']) || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true)) {
    // Redirect non-logged in users or admins attempting to access buyer area
    header("Location: ../login.php");
    exit();
}

// Initialize cart if necessary
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cart_count = count($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buyer Dashboard | PartsLo.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <!-- EMBEDDED GLOBAL BUYER CSS -->
    <style>
        :root {
            --buyer-primary: #007bff; /* Blue */
            --buyer-secondary: #f8f9fa; /* Light Gray */
            --buyer-dark: #343a40; /* Dark Grey */
        }
        body {
            background-color: var(--buyer-secondary);
        }
        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: var(--buyer-dark);
            color: white;
            padding-top: 56px;
        }
        .sidebar a {
            padding: 15px 20px;
            text-decoration: none;
            font-size: 16px;
            color: #ccc;
            display: block;
            transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            color: white;
            background-color: var(--buyer-primary);
        }
        .content {
            margin-left: 250px; 
            padding: 20px;
            padding-top: 80px; /* Fix for fixed navbar */
        }
        .navbar-buyer {
            background-color: var(--buyer-dark);
        }
        .cart-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark navbar-buyer fixed-top">
            <div class="container-fluid">
                <a class="navbar-brand ms-2" href="dashboard.php">Buyer Panel - PartsLo.pk</a>
                
                <div class="d-flex align-items-center me-3">
                    <span class="navbar-text text-light me-3">
                        Welcome: <?php echo htmlspecialchars($_SESSION['email'] ?? 'Buyer'); ?>
                    </span>
                    
                    <!-- Cart Link -->
                    <a href="cart.php" class="btn btn-outline-light position-relative me-3">
                        <i class="fas fa-shopping-cart"></i>
                        <span id="cart-count-badge" class="badge rounded-pill bg-danger cart-badge">
                            <?php echo $cart_count; ?>
                        </span>
                    </a>

                    <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-home me-2"></i> Dashboard</a>
        <a href="../index.php" target="_blank"><i class="fas fa-store me-2"></i> Browse Store</a>
        <a href="cart.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'cart.php') ? 'active' : ''; ?>"><i class="fas fa-shopping-cart me-2"></i> Shopping Cart</a>
        <a href="orders.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'orders.php') ? 'active' : ''; ?>"><i class="fas fa-clipboard-list me-2"></i> My Orders</a>
        <a href="feedback.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'feedback.php') ? 'active' : ''; ?>"><i class="fas fa-comment-alt me-2"></i> Write Feedback</a>
        
        <!-- ADDED PROFILE LINK HERE -->
        <a href="profile.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user-circle me-2"></i> My Profile</a>
    </div>

    <main class="content">