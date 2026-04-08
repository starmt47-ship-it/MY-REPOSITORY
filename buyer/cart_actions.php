<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include_once '../config/db_connection.php';

// Ensure this is a logged-in Buyer
if (!isset($_SESSION['user_id']) || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// Initialize cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    $part_id = intval($_POST['part_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    // Handle Clear Action
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true, 'message' => 'Cart cleared.', 'cart_count' => 0]);
        exit;
    }

    if ($part_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid part ID.']);
        exit;
    }

    // --- Add to Cart Logic ---
    if ($action === 'add') {
        if ($quantity <= 0) $quantity = 1;

        // Check stock availability
        $stock_query = $conn->prepare("SELECT stock_quantity, name, price FROM parts WHERE id = ?");
        $stock_query->bind_param("i", $part_id);
        $stock_query->execute();
        $result = $stock_query->get_result();
        $part_data = $result->fetch_assoc();

        if (!$part_data) {
            echo json_encode(['success' => false, 'message' => 'Part not found.']);
            exit;
        }

        $current_cart_qty = $_SESSION['cart'][$part_id]['quantity'] ?? 0;
        $requested_total_qty = $current_cart_qty + $quantity;

        if ($requested_total_qty > $part_data['stock_quantity']) {
            echo json_encode(['success' => false, 'message' => 'Requested quantity exceeds stock available.']);
            exit;
        }

        if (isset($_SESSION['cart'][$part_id])) {
            $_SESSION['cart'][$part_id]['quantity'] = $requested_total_qty;
        } else {
            $_SESSION['cart'][$part_id] = [
                'id' => $part_id,
                'name' => $part_data['name'],
                'price' => $part_data['price'],
                'quantity' => $quantity,
            ];
        }
        
        echo json_encode(['success' => true, 'message' => 'Item added to cart.', 'cart_count' => count($_SESSION['cart'])]);
        exit;
    }
    
    // --- Remove from Cart Logic ---
    if ($action === 'remove') {
        if (isset($_SESSION['cart'][$part_id])) {
            unset($_SESSION['cart'][$part_id]);
            echo json_encode(['success' => true, 'message' => 'Item removed from cart.', 'cart_count' => count($_SESSION['cart'])]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Item not found in cart.']);
        exit;
    }

    // --- Update Quantity Logic ---
    if ($action === 'update' && isset($_SESSION['cart'][$part_id])) {
        $new_qty = $quantity;
        if ($new_qty <= 0) {
            unset($_SESSION['cart'][$part_id]);
            echo json_encode(['success' => true, 'message' => 'Item removed.', 'cart_count' => count($_SESSION['cart'])]);
            exit;
        }

        $stock_query = $conn->prepare("SELECT stock_quantity FROM parts WHERE id = ?");
        $stock_query->bind_param("i", $part_id);
        $stock_query->execute();
        $part_data = $stock_query->get_result()->fetch_assoc();

        if ($new_qty > $part_data['stock_quantity']) {
            echo json_encode(['success' => false, 'message' => 'New quantity exceeds stock available.']);
            exit;
        }

        $_SESSION['cart'][$part_id]['quantity'] = $new_qty;
        echo json_encode(['success' => true, 'message' => 'Quantity updated.', 'cart_count' => count($_SESSION['cart'])]);
        exit;
    }

}

echo json_encode(['success' => false, 'message' => 'Invalid request method or action.']);
?>