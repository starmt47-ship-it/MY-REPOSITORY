<?php
include_once 'include/buyer_header.php';

// --- PHP Logic for Buyer Dashboard Metrics ---
$user_id = $_SESSION['user_id'];
$total_orders = 0;
$pending_orders = 0;

// Fetch Total Orders Count
$result_orders = $conn->query("SELECT COUNT(id) as total_orders FROM orders WHERE user_id = $user_id");
if ($result_orders) {
    $total_orders = $result_orders->fetch_assoc()['total_orders'] ?? 0;
}

// Fetch Pending Orders Count (Orders not yet delivered or rejected)
$result_pending = $conn->query("SELECT COUNT(id) as pending_orders FROM orders WHERE user_id = $user_id AND status IN ('Pending', 'Accepted', 'Packed', 'Shipped', 'Out for delivery')");
if ($result_pending) {
    $pending_orders = $result_pending->fetch_assoc()['pending_orders'] ?? 0;
}
?>

<!-- EMBEDDED CSS FOR DASHBOARD PAGE -->
<style>
    .card-buyer-dashboard {
        border-radius: 10px;
        transition: transform 0.3s;
    }
    .card-buyer-dashboard:hover {
        transform: translateY(-5px);
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4 text-buyer-dark">My Dashboard</h1>
    <p class="lead">Quick overview of your shopping activity.</p>

    <div class="row g-4 mb-5">
        
        <div class="col-md-4">
            <div class="card text-white bg-primary card-buyer-dashboard shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Items in Cart</h5>
                            <p class="card-text fs-2" id="dashboard-cart-count"><?php echo $cart_count; ?></p>
                        </div>
                        <i class="fas fa-shopping-cart fa-3x"></i>
                    </div>
                    <a href="cart.php" class="text-white text-decoration-none d-block mt-2">Go to Cart &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-warning card-buyer-dashboard shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Active Orders</h5>
                            <p class="card-text fs-2"><?php echo number_format($pending_orders); ?></p>
                        </div>
                        <i class="fas fa-shipping-fast fa-3x"></i>
                    </div>
                    <a href="orders.php" class="text-white text-decoration-none d-block mt-2">Track Orders &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-success card-buyer-dashboard shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Orders History</h5>
                            <p class="card-text fs-2"><?php echo number_format($total_orders); ?></p>
                        </div>
                        <i class="fas fa-history fa-3x"></i>
                    </div>
                    <a href="orders.php" class="text-white text-decoration-none d-block mt-2">View History &rarr;</a>
                </div>
            </div>
        </div>

    </div>
    
    <div class="row">
        <div class="col-12">
            <a href="../index.php" class="btn btn-primary btn-lg"><i class="fas fa-search me-2"></i> Continue Shopping</a>
        </div>
    </div>
</div>

<?php
include_once 'include/buyer_footer.php';
?>