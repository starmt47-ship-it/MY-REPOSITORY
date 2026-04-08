<?php
include_once 'include/header.php';

// --- PHP Logic for Fetching Part Details ---
$part = null;
$part_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$not_found = false;

if ($part_id > 0) {
    $sql = "SELECT p.*, c.name as category_name 
            FROM parts p 
            JOIN categories c ON p.category_id = c.id 
            WHERE p.id = $part_id";
            
    $result = $conn->query($sql);

    if ($result && $result->num_rows == 1) {
        $part = $result->fetch_assoc();
    } else {
        $not_found = true;
    }
} else {
    $not_found = true;
}

$is_logged_in = isset($_SESSION['user_id']);
?>

<!-- EMBEDDED CSS FOR PREVIEW PAGE -->
<style>
    .preview-container {
        background-color: #fff;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }
    .product-image-box {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    .detail-label {
        font-weight: bold;
        color: #6c757d;
        margin-top: 10px;
    }
    .detail-value {
        font-size: 1.1rem;
        border: 1px solid #ced4da;
        padding: 8px 12px;
        border-radius: 5px;
        background-color: #f8f9fa;
        margin-bottom: 15px;
    }
    .price-large {
        font-size: 2.5rem;
        color: var(--accent-color); /* Green */
        font-weight: 700;
    }
    .description-box {
        border-top: 1px solid #eee;
        padding-top: 20px;
        margin-top: 20px;
    }
    .btn-add-to-cart {
        font-size: 1.2rem;
        padding: 10px 30px;
        transition: background-color 0.3s;
    }
</style>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <?php if ($not_found || $part === null): ?>
            <div class="alert alert-warning text-center mt-5">
                <h4 class="alert-heading">Part Not Found</h4>
                <p>The requested auto part could not be located in our inventory.</p>
                <a href="index.php" class="btn btn-primary mt-2">Go back to Home</a>
            </div>
        <?php else: ?>
            <div class="preview-container">
                
                <div class="mb-3">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Back to Products
                    </a>
                </div>

                <h1 class="mb-4 text-primary"><?php echo htmlspecialchars($part['name']); ?></h1>

                <div class="row">
                    <!-- Left Column: Image -->
                    <div class="col-md-6 mb-4">
                        <?php 
                        $image_src = $part['image_path'] ? htmlspecialchars($part['image_path']) : 'assets/images/placeholder.png';
                        ?>
                        <img src="<?php echo $image_src; ?>" alt="<?php echo htmlspecialchars($part['name']); ?>" class="product-image-box">
                    </div>

                    <!-- Right Column: Details and Purchase -->
                    <div class="col-md-6">
                        <p class="text-muted">Category: <?php echo htmlspecialchars($part['category_name']); ?></p>

                        <div class="row">
                            <div class="col-12">
                                <p class="detail-label">Manufacturer:</p>
                                <div class="detail-value"><?php echo htmlspecialchars($part['manufacturer'] ?: 'N/A'); ?></div>
                            </div>
                            <div class="col-12">
                                <p class="detail-label">Model:</p>
                                <div class="detail-value"><?php echo htmlspecialchars($part['model'] ?: 'Universal'); ?></div>
                            </div>
                            <div class="col-12">
                                <p class="detail-label">Current Market Price Value:</p>
                                <div class="detail-value price-large text-center">Rs. <?php echo number_format($part['price']); ?></div>
                            </div>
                            <div class="col-12">
                                <p class="detail-label">Stock Status:</p>
                                <div class="detail-value <?php echo ($part['stock_quantity'] > 0) ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo ($part['stock_quantity'] > 0) ? 'In Stock (' . $part['stock_quantity'] . ' units)' : 'Out of Stock'; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <?php if ($part['stock_quantity'] > 0): ?>
                                <?php if ($is_logged_in): ?>
                                    <button class="btn btn-success btn-add-to-cart w-100" id="btnAddToCart" data-part-id="<?php echo $part_id; ?>">
                                        <i class="fas fa-cart-plus me-2"></i> Add to Cart
                                    </button>
                                <?php else: ?>
                                    <div class="alert alert-info text-center">
                                        <p class="mb-1">To purchase this part, please log in.</p>
                                        <a href="login.php" class="btn btn-primary btn-sm me-2">LOG IN</a>
                                        <a href="signup.php" class="btn btn-outline-primary btn-sm">Sign Up</a>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>Out of Stock</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="description-box">
                    <h4 class="text-primary mb-3">Product Description</h4>
                    <p><?php echo nl2br(htmlspecialchars($part['description'] ?: 'No detailed description provided.')); ?></p>
                </div>

            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JavaScript for Add to Cart Functionality -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const addToCartBtn = document.getElementById('btnAddToCart');
        
        if (addToCartBtn) {
            addToCartBtn.addEventListener('click', function() {
                const partId = this.dataset.partId;
                const quantity = 1;

                const formData = new FormData();
                formData.append('action', 'add');
                formData.append('part_id', partId);
                formData.append('quantity', quantity);

                fetch('buyer/cart_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Part added to your shopping cart!');
                        
                        // Update cart count badge in header
                        // Selector matches the new header structure
                        const globalCartBadge = document.querySelector('.cart-badge');
                        if (globalCartBadge && data.cart_count !== undefined) {
                             globalCartBadge.innerText = data.cart_count;
                        }

                    } else {
                        alert('Failed to add item to cart: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error adding to cart:', error);
                    alert('An unexpected error occurred.');
                });
            });
        }
    });
</script>

<?php
include_once 'include/footer.php';
?>