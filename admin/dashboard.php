<?php
include_once 'include/admin_header.php';

// --- PHP Logic for Dashboard Metrics ---
$total_parts = 0;
$total_orders = 0;
$pending_orders = 0;

// Fetch Total Parts Count
$result_parts = $conn->query("SELECT SUM(stock_quantity) as total_parts FROM parts");
if ($result_parts) {
    $total_parts = $result_parts->fetch_assoc()['total_parts'] ?? 0;
}

// Fetch Total Orders Count
$result_orders = $conn->query("SELECT COUNT(id) as total_orders FROM orders");
if ($result_orders) {
    $total_orders = $result_orders->fetch_assoc()['total_orders'] ?? 0;
}

// Fetch Pending Orders Count
$result_pending = $conn->query("SELECT COUNT(id) as pending_orders FROM orders WHERE status = 'Pending'");
if ($result_pending) {
    $pending_orders = $result_pending->fetch_assoc()['pending_orders'] ?? 0;
}
?>

<!-- EMBEDDED CSS FOR DASHBOARD PAGE -->
<style>
    .card-dashboard {
        border-radius: 10px;
        transition: transform 0.3s;
    }
    .card-dashboard:hover {
        transform: translateY(-5px);
    }
    .icon-large {
        font-size: 3rem;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">Administrator Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['email'] ?? 'Admin'); ?>. Use the sidebar to manage the system.</p>

    <!-- Overview Cards -->
    <div class="row g-4 mb-5">
        
        <div class="col-md-4">
            <div class="card text-white bg-primary card-dashboard shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Inventory Stock</h5>
                            <p class="card-text fs-2"><?php echo number_format($total_parts); ?></p>
                        </div>
                        <i class="fas fa-boxes icon-large"></i>
                    </div>
                    <a href="parts_management.php" class="text-white text-decoration-none d-block mt-2">View Details &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-warning card-dashboard shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Pending Orders</h5>
                            <p class="card-text fs-2"><?php echo number_format($pending_orders); ?></p>
                        </div>
                        <i class="fas fa-clock icon-large"></i>
                    </div>
                    <a href="orders.php" class="text-white text-decoration-none d-block mt-2">Process Orders &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-success card-dashboard shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Orders Placed</h5>
                            <p class="card-text fs-2"><?php echo number_format($total_orders); ?></p>
                        </div>
                        <i class="fas fa-shopping-cart icon-large"></i>
                    </div>
                    <a href="orders.php" class="text-white text-decoration-none d-block mt-2">View History &rarr;</a>
                </div>
            </div>
        </div>

    </div>
</div>

<?php
include_once 'include/admin_footer.php';
?>