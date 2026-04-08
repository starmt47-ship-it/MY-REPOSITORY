<?php
// Enable error reporting to see why it might fail
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once 'include/buyer_header.php';

$user_id = $_SESSION['user_id'];
$cart_items = $_SESSION['cart'] ?? [];
$checkout_error = '';
$checkout_success = '';
$total_cost = 0;

// Redirect if cart is empty (prevents direct access without items)
if (empty($cart_items)) {
    echo "<script>alert('Your cart is empty.'); window.location.href='cart.php';</script>";
    exit();
}

foreach ($cart_items as $item) {
    $total_cost += $item['price'] * $item['quantity'];
}

// --- ORDER PLACEMENT LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_order'])) {
    
    $address = $conn->real_escape_string($_POST['address']);
    $contact_phone = $conn->real_escape_string($_POST['contact_phone']);

    if (empty($address) || empty($contact_phone)) {
        $checkout_error = "Please fill in all required fields.";
    } else {
        // Start Transaction (Works best with InnoDB)
        $conn->begin_transaction();
        
        try {
            // 1. Create Order
            $stmt = $conn->prepare("INSERT INTO orders (user_id, delivery_address, total_amount, status) VALUES (?, ?, ?, 'Pending')");
            $stmt->bind_param("isd", $user_id, $address, $total_cost);
            if (!$stmt->execute()) {
                throw new Exception("Failed to create order: " . $stmt->error);
            }
            $order_id = $conn->insert_id;

            // 2. Add Order Details & Deduct Stock
            $stmt_detail = $conn->prepare("INSERT INTO order_details (order_id, part_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $stmt_stock = $conn->prepare("UPDATE parts SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");

            foreach ($cart_items as $part_id => $item) {
                $qty = $item['quantity'];
                $price = $item['price'];

                // Insert Detail
                $stmt_detail->bind_param("iiid", $order_id, $part_id, $qty, $price);
                if (!$stmt_detail->execute()) {
                    throw new Exception("Failed to add order details.");
                }

                // Update Stock
                $stmt_stock->bind_param("iii", $qty, $part_id, $qty);
                $stmt_stock->execute();
                
                if ($stmt_stock->affected_rows === 0) {
                    throw new Exception("Stock update failed for part: " . $item['name'] . " (Out of Stock)");
                }
            }

            // 3. Success
            $conn->commit();
            unset($_SESSION['cart']); // Clear cart
            $checkout_success = "Order #$order_id placed successfully!";
            $cart_items = []; // Clear display

        } catch (Exception $e) {
            // Rollback if error occurs
            $conn->rollback();
            $checkout_error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch user info for form pre-fill
$user = $conn->query("SELECT name, email, phone FROM users WHERE id = $user_id")->fetch_assoc();
?>

<div class="container-fluid">
    <h1 class="mb-4">Checkout</h1>

    <?php if ($checkout_success): ?>
        <div class="alert alert-success shadow-sm">
            <h4 class="alert-heading"><i class="fas fa-check-circle"></i> Order Confirmed!</h4>
            <p><?php echo $checkout_success; ?></p>
            <hr>
            <a href="dashboard.php" class="btn btn-primary">Return to Dashboard</a>
            <a href="orders.php" class="btn btn-outline-primary">View My Orders</a>
        </div>
    <?php elseif ($checkout_error): ?>
        <div class="alert alert-danger shadow-sm">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $checkout_error; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($cart_items)): ?>
    <div class="row">
        <!-- Form Column -->
        <div class="col-lg-7">
            <div class="card shadow-sm p-4 mb-4">
                <h4 class="mb-3 text-primary">Delivery Details</h4>
                <form method="POST" action="checkout.php">
                    <input type="hidden" name="confirm_order" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Phone <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="contact_phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Delivery Address <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="address" rows="3" required placeholder="Street address, City, Area..."></textarea>
                    </div>

                    <hr>
                    <div class="d-flex align-items-center p-3 bg-light border rounded mb-3">
                        <i class="fas fa-money-bill-wave fa-2x text-success me-3"></i>
                        <div>
                            <strong>Payment Method</strong><br>
                            Cash on Delivery (COD)
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-lock me-2"></i> Confirm Order (Rs. <?php echo number_format($total_cost); ?>)
                    </button>
                </form>
            </div>
        </div>

        <!-- Summary Column -->
        <div class="col-lg-5">
            <div class="card shadow-sm p-4 sticky-top" style="top: 100px;">
                <h4 class="mb-3">Your Order</h4>
                <ul class="list-group mb-3">
                    <?php foreach ($cart_items as $item): ?>
                        <li class="list-group-item d-flex justify-content-between lh-sm">
                            <div>
                                <h6 class="my-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                            </div>
                            <span class="text-muted">Rs. <?php echo number_format($item['price'] * $item['quantity']); ?></span>
                        </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between bg-light">
                        <span class="fw-bold">Total (PKR)</span>
                        <span class="fw-bold text-danger">Rs. <?php echo number_format($total_cost); ?></span>
                    </li>
                </ul>
                <a href="cart.php" class="btn btn-sm btn-outline-secondary w-100">Modify Cart</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include_once 'include/buyer_footer.php'; ?>