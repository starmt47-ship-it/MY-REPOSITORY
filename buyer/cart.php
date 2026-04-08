<?php
include_once 'include/buyer_header.php';

// Cart contents are stored in $_SESSION['cart']
$cart_items = $_SESSION['cart'] ?? [];
$total_cost = 0;

// Update the total cost
foreach ($cart_items as $item) {
    $total_cost += $item['price'] * $item['quantity'];
}
?>

<!-- EMBEDDED CSS FOR CART PAGE -->
<style>
    .cart-summary {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
    }
    .cart-item-row {
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #eee;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">Shopping Cart</h1>

    <?php if (empty($cart_items)): ?>
        <div class="alert alert-info text-center mt-5">
            <h4 class="alert-heading">Your cart is empty!</h4>
            <p>Looks like you haven't added any parts yet.</p>
            <a href="../index.php" class="btn btn-primary mt-3">Browse Store</a>
        </div>
    <?php else: ?>
        <div class="row">
            <!-- Left Column: Cart Items List -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        Items in Your Cart
                    </div>
                    <div class="card-body">
                        <?php foreach ($cart_items as $part_id => $item): ?>
                            <div class="row cart-item-row">
                                <div class="col-md-6">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <small class="text-muted">Unit Price: Rs. <?php echo number_format($item['price']); ?></small>
                                </div>
                                <div class="col-md-2 text-center">
                                    <input type="number" class="form-control form-control-sm text-center cart-quantity-input" 
                                           data-part-id="<?php echo $part_id; ?>" 
                                           value="<?php echo $item['quantity']; ?>" min="1" max="99">
                                </div>
                                <div class="col-md-2 text-end fw-bold">
                                    Rs. <span class="item-subtotal"><?php echo number_format($item['price'] * $item['quantity']); ?></span>
                                </div>
                                <div class="col-md-2 text-end">
                                    <button class="btn btn-sm btn-outline-danger remove-item-btn" data-part-id="<?php echo $part_id; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Summary & Checkout -->
            <div class="col-lg-4">
                <div class="cart-summary sticky-top" style="top: 100px;">
                    <h4 class="mb-4">Order Summary</h4>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Subtotal:</span>
                            <span id="cart-subtotal">Rs. <?php echo number_format($total_cost); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Delivery Charges:</span>
                            <span class="text-success">FREE</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between fs-5 fw-bold bg-light">
                            <span>Total (COD):</span>
                            <span id="cart-total-amount">Rs. <?php echo number_format($total_cost); ?></span>
                        </li>
                    </ul>
                    
                    <!-- LINK TO CHECKOUT -->
                    <a href="checkout.php" class="btn btn-success btn-lg w-100 mt-4 shadow-sm">
                        Proceed to Checkout <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                    
                    <a href="../index.php" class="btn btn-outline-secondary w-100 mt-2">Continue Shopping</a>

                    <button class="btn btn-link text-danger w-100 mt-3" onclick="if(confirm('Empty your cart?')) { window.location.href='cart.php?clear=1'; }">
                        Clear Cart
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- JavaScript for Cart Interactions -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const cartActionsUrl = 'cart_actions.php';

        function sendCartUpdate(partId, action, quantity = 1) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('part_id', partId);
            formData.append('quantity', quantity);

            fetch(cartActionsUrl, { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload(); 
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Quantity Update
        document.querySelectorAll('.cart-quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                const partId = this.dataset.partId;
                const newQty = parseInt(this.value);
                if (newQty > 0) sendCartUpdate(partId, 'update', newQty);
                else sendCartUpdate(partId, 'remove');
            });
        });

        // Remove Item
        document.querySelectorAll('.remove-item-btn').forEach(button => {
            button.addEventListener('click', function() {
                if (confirm('Remove this item?')) {
                    sendCartUpdate(this.dataset.partId, 'remove');
                }
            });
        });

        // Handle Clear Cart
        if (new URLSearchParams(window.location.search).get('clear') === '1') {
            sendCartUpdate(0, 'clear');
        }
    });
</script>
<?php include_once 'include/buyer_footer.php'; ?>