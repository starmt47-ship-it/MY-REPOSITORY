<?php
include_once 'include/buyer_header.php';

$user_id = $_SESSION['user_id'];
$action_message = '';
$action_error = '';

// --- PHP Logic for Order Cancellation (Buyer Functionality #6) ---
if (isset($_GET['cancel_order_id'])) {
    $cancel_id = intval($_GET['cancel_order_id']);

    // Check current status: Only allow cancellation if status is 'Pending'
    $status_check = $conn->query("SELECT status FROM orders WHERE id = $cancel_id AND user_id = $user_id");

    if ($status_check && $status_check->num_rows > 0) {
        $current_status = $status_check->fetch_assoc()['status'];
        
        if ($current_status == 'Pending') {
            
            $conn->begin_transaction();
            try {
                // 1. Get ordered parts and quantities to restore stock
                $details_result = $conn->query("SELECT part_id, quantity FROM order_details WHERE order_id = $cancel_id");
                $stmt_stock_restore = $conn->prepare("UPDATE parts SET stock_quantity = stock_quantity + ? WHERE id = ?");
                
                while ($detail = $details_result->fetch_assoc()) {
                    $qty = $detail['quantity'];
                    $part_id = $detail['part_id'];
                    $stmt_stock_restore->bind_param("ii", $qty, $part_id);
                    $stmt_stock_restore->execute();
                }

                // 2. Mark order as Rejected/Cancelled
                $cancel_sql = "UPDATE orders SET status = 'Rejected' WHERE id = $cancel_id AND user_id = $user_id";
                if (!$conn->query($cancel_sql)) {
                    throw new Exception("Error cancelling order status.");
                }

                $conn->commit();
                $action_message = "Order #$cancel_id has been successfully cancelled and stock restored.";

            } catch (Exception $e) {
                $conn->rollback();
                $action_error = "Cancellation failed: " . $e->getMessage();
            }

        } else {
            $action_error = "Order #$cancel_id cannot be cancelled as its status is already '{$current_status}'.";
        }
    } else {
        $action_error = "Order not found.";
    }
    // Redirect to clear the GET parameter
    header("Location: orders.php?msg=" . urlencode($action_message) . "&err=" . urlencode($action_error));
    exit();
}

// Check for messages after cancellation attempt
if (isset($_GET['msg'])) $action_message = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $action_error = htmlspecialchars($_GET['err']);


// --- PHP Logic for Fetching User Orders ---
$orders = [];
$orders_query = "SELECT id, order_date, total_amount, status FROM orders WHERE user_id = $user_id ORDER BY order_date DESC";
$result_orders = $conn->query($orders_query);

if ($result_orders) {
    while ($row = $result_orders->fetch_assoc()) {
        $orders[] = $row;
    }
}

// Function to get Bootstrap color for status
function get_status_color($status) {
    switch ($status) {
        case 'Pending': return 'warning';
        case 'Accepted': return 'primary';
        case 'Rejected': return 'danger';
        case 'Packed': return 'info';
        case 'Shipped': 
        case 'Out for delivery': return 'secondary';
        case 'Delivered': return 'success';
        default: return 'light';
    }
}
?>

<!-- EMBEDDED CSS FOR ORDERS PAGE -->
<style>
    .order-card {
        border-left: 5px solid var(--buyer-primary);
        transition: box-shadow 0.3s;
    }
    .order-card:hover {
        box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
    }
    .status-badge {
        font-size: 0.85em;
        padding: 0.5em 0.8em;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">My Orders</h1>

    <?php if ($action_message): ?>
        <div class="alert alert-success"><?php echo $action_message; ?></div>
    <?php endif; ?>
    <?php if ($action_error): ?>
        <div class="alert alert-danger"><?php echo $action_error; ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info text-center mt-5">
            <p class="mb-0">You have not placed any orders yet.</p>
            <a href="../index.php" class="btn btn-primary mt-2">Browse Parts</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($orders as $order): ?>
                <div class="col-lg-6">
                    <div class="card order-card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="card-title">Order #<?php echo $order['id']; ?></h5>
                                <span class="badge bg-<?php echo get_status_color($order['status']); ?> status-badge">
                                    <?php echo htmlspecialchars($order['status']); ?>
                                </span>
                            </div>
                            
                            <p class="card-text mb-1"><strong>Date Placed:</strong> <?php echo date("Y-m-d h:i A", strtotime($order['order_date'])); ?></p>
                            <p class="card-text mb-3"><strong>Total Amount:</strong> <span class="text-danger fw-bold">Rs. <?php echo number_format($order['total_amount']); ?> (COD)</span></p>

                            <!-- View Details Button (Placeholder for complex detail view) -->
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#details<?php echo $order['id']; ?>">
                                View Details
                            </button>

                            <!-- Cancellation Button (Only visible if Pending) -->
                            <?php if ($order['status'] == 'Pending'): ?>
                                <a href="orders.php?cancel_order_id=<?php echo $order['id']; ?>" 
                                   class="btn btn-sm btn-danger float-end" 
                                   onclick="return confirm('Are you sure you want to cancel Order #<?php echo $order['id']; ?>? This action cannot be undone.')">
                                    Cancel Order
                                </a>
                            <?php endif; ?>
                            
                            <!-- Detailed breakdown (optional collapse) -->
                            <div class="collapse mt-3" id="details<?php echo $order['id']; ?>">
                                <div class="card card-body p-2">
                                    <h6 class="mb-2">Items:</h6>
                                    <!-- Fetch Order Details for this specific order -->
                                    <?php 
                                        $detail_query = $conn->query("SELECT od.quantity, od.unit_price, p.name FROM order_details od JOIN parts p ON od.part_id = p.id WHERE od.order_id = {$order['id']}");
                                        if ($detail_query) {
                                            echo "<ul class='list-unstyled mb-0'>";
                                            while ($item = $detail_query->fetch_assoc()) {
                                                echo "<li>{$item['name']} (Qty: {$item['quantity']}) - Rs. " . number_format($item['quantity'] * $item['unit_price']) . "</li>";
                                            }
                                            echo "</ul>";
                                        }
                                    ?>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
include_once 'include/buyer_footer.php';
?>