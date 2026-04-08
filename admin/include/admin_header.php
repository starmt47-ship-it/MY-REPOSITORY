<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Include global configuration (for DB connection)
include_once __DIR__ . '/../../config/db_connection.php';

// Check if user is logged in AND is an admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | PartsLo.pk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Added Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <!-- EMBEDDED GLOBAL ADMIN CSS -->
    <style>
        :root {
            --admin-primary: #343a40; /* Dark Grey/Black */
            --admin-secondary: #007bff; /* Blue */
            --admin-accent: #28a745; /* Green */
        }
        body {
            background-color: #f4f7f6;
        }
        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: var(--admin-primary);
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
            background-color: var(--admin-secondary);
        }
        .content {
            margin-left: 250px; 
            padding: 20px;
            /* FIX: Add top padding to clear the fixed navbar */
            padding-top: 80px; 
        }
        .navbar-admin {
            background-color: var(--admin-primary);
        }
    </style>
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark navbar-admin fixed-top">
            <div class="container-fluid">
                <a class="navbar-brand ms-2" href="dashboard.php">Admin Panel - PartsLo.pk</a>
                <span class="navbar-text ms-auto me-3 text-light">
                    Logged in as: <?php echo htmlspecialchars($_SESSION['email'] ?? 'Admin'); ?>
                </span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </nav>
    </header>

    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
        <a href="categories.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>"><i class="fas fa-tags me-2"></i> Manage Categories</a>
        <a href="parts_management.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'parts_management.php') ? 'active' : ''; ?>"><i class="fas fa-cogs me-2"></i> Manage Parts</a>
        <a href="orders.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'orders.php') ? 'active' : ''; ?>"><i class="fas fa-truck me-2"></i> Manage Orders</a>
        <a href="reports.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'active' : ''; ?>"><i class="fas fa-chart-bar me-2"></i> Reports</a>
        
        <!-- ADDED PROFILE LINK HERE -->
        <a href="profile.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user-circle me-2"></i> My Profile</a>
    </div>

    <main class="content">