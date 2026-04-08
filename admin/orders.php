<?php
include_once 'include/admin_header.php';

$action_message = '';
$action_error = '';

// --- Helper Functions ---

// Function to get status color (matching the buyer side)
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

// Restore stock function used for rejection
function restore_stock($conn, $order_id) {
    $success = true;
    $details_result = $conn->query("SELECT part_id, quantity FROM order_details WHERE order_id = $order_id");
    
    if ($details_result) {
        $stmt_stock_restore = $conn->prepare("UPDATE parts SET stock_quantity = stock_quantity + ? WHERE id = ?");
        while ($detail = $details_result->fetch_assoc()) {
            $qty = $detail['quantity'];
            $part_id = $detail['part_id'];
            $stmt_stock_restore->bind_param("ii", $qty, $part_id);
            if (!$stmt_stock_restore->execute()) {
                $success = false;
            }
        }
    } else {
        $success = false;
    }
    return $success;
}

// --- PHP Logic for Status Updates and Rejections (CRUD) ---

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $conn->real_escape_string($_POST['new_status']);

    $conn->begin_transaction();
    try {
        $old_status_result = $conn->query("SELECT status FROM orders WHERE id = $order_id");
        $old_status = $old_status_result->fetch_assoc()['status'];
        
        // Special Handling for REJECTION
        if ($new_status === 'Rejected') {
            // Check if the order was NOT already rejected or cancelled by the user ('Rejected' in DB)
            if ($old_status !== 'Rejected') { 
                if (!restore_stock($conn, $order_id)) {
                    throw new Exception("Failed to restore stock.");
                }
            }
        }
        
        // Execute status update
        $update_sql = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $update_sql->bind_param("si", $new_status, $order_id);
        
        if ($update_sql->execute()) {
            $conn->commit();
            $action_message = "Order #$order_id status updated to '{$new_status}' successfully.";
        } else {
            throw new Exception("Database error during status update.");
        }

    } catch (Exception $e) {
        $conn->rollback();
        $action_error = "Status Update Failed for Order #$order_id: " . $e->getMessage();
    }
}


// --- PHP Logic for Fetching All Orders ---
$orders = [];
$status_filter = $_GET['filter'] ?? 'Pending'; // Default filter to Pending
$where_clause = $status_filter == 'All' ? '' : "WHERE o.status = '$status_filter'";

$orders_query = "SELECT 
                    o.id, o.order_date, o.total_amount, o.status, 
                    u.name as buyer_name, u.email as buyer_email, o.delivery_address 
                 FROM orders o 
                 JOIN users u ON o.user_id = u.id 
                 $where_clause
                 ORDER BY o.order_date DESC";

$result_orders = $conn->query($orders_query);

if ($result_orders) {
    while ($row = $result_orders->fetch_assoc()) {
        $orders[] = $row;
    }
}

$status_options = ['All', 'Pending', 'Accepted', 'Rejected', 'Packed', 'Shipped', 'Out for delivery', 'Delivered'];
?>

<!-- EMBEDDED CSS FOR ORDERS MANAGEMENT PAGE -->
<style>
    .order-row {
        cursor: pointer;
    }
    .order-row.pending {
        background-color: #fff3cd; /* light yellow for pending */
    }
    .order-details-pane {
        background-color: #f8f9fa;
        border-top: 1px dashed #ccc;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">Manage Buyer Orders</h1>

    <?php if ($action_message): ?>
        <div class="alert alert-success"><?php echo $action_message; ?></div>
    <?php endif; ?>
    <?php if ($action_error): ?>
        <div class="alert alert-danger"><?php echo $action_error; ?></div>
    <?php endif; ?>

    <!-- Filter by Status -->
    <div class="mb-4">
        <label for="statusFilter" class="form-label fw-bold">Filter Orders by Status:</label>
        <select class="form-select w-auto d-inline-block" id="statusFilter" onchange="window.location.href='orders.php?filter=' + this.value">
            <?php foreach ($status_options as $option): ?>
                <option value="<?php echo $option; ?>" <?php echo ($status_filter == $option) ? 'selected' : ''; ?>>
                    <?php echo $option; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Orders Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">Orders List (Status: <?php echo $status_filter; ?>)</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Buyer</th>
                            <th>Amount (COD)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $order): ?>
                                <tr class="order-row <?php echo ($order['status'] == 'Pending') ? 'pending' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#orderDetail<?php echo $order['id']; ?>" aria-expanded="false" aria-controls="orderDetail<?php echo $order['id']; ?>">
                                    <td><?php echo $order['id']; ?></td>
                                    <td><?php echo date("Y-m-d", strtotime($order['order_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                    <td>Rs. <?php echo number_format($order['total_amount']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_color($order['status']); ?>">
                                            <?php echo htmlspecialchars($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="collapse" data-bs-target="#orderDetail<?php echo $order['id']; ?>">Details</button>
                                    </td>
                                </tr>
                                <!-- Collapsible Row for Details and Status Update Form -->
                                <tr>
                                    <td colspan="6" class="p-0 border-0">
                                        <div class="collapse order-details-pane" id="orderDetail<?php echo $order['id']; ?>">
                                            <div class="p-4">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6>Buyer & Delivery Information</h6>
                                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($order['buyer_email']); ?></p>
                                                        <p class="mb-1"><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6>Update Status & Items</h6>
                                                        <form method="POST" action="orders.php?filter=<?php echo $status_filter; ?>" class="d-flex mb-3">
                                                            <input type="hidden" name="update_status">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <select name="new_status" class="form-select form-select-sm me-2" required>
                                                                <?php foreach ($status_options as $status_opt): ?>
                                                                    <?php if ($status_opt !== 'All'): ?>
                                                                        <option value="<?php echo $status_opt; ?>" 
                                                                                <?php echo ($order['status'] == $status_opt) ? 'selected' : ''; ?>>
                                                                            <?php echo $status_opt; ?>
                                                                        </option>
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                                        </form>
                                                        
                                                        <h6 class="mt-3">Items Purchased:</h6>
                                                        <ul class="list-unstyled small">
                                                            <?php 
                                                                $detail_query = $conn->query("SELECT od.quantity, p.name FROM order_details od JOIN parts p ON od.part_id = p.id WHERE od.order_id = {$order['id']}");
                                                                if ($detail_query) {
                                                                    while ($item = $detail_query->fetch_assoc()) {
                                                                        echo "<li>{$item['name']} (Qty: {$item['quantity']})</li>";
                                                                    }
                                                                }
                                                            ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No orders found with status '<?php echo $status_filter; ?>'.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'include/admin_footer.php';
?>