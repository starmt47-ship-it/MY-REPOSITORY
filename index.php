<?php
include_once 'include/header.php';

// --- 1. Fetch Main Categories (Sidebar) ---
$categories = [];
$cat_query = "SELECT * FROM categories WHERE parent_id IS NULL OR parent_id = 0 ORDER BY name ASC";
$result_cat = $conn->query($cat_query);
if ($result_cat) {
    while ($row = $result_cat->fetch_assoc()) {
        $categories[] = $row;
    }
}

// --- 2. Fetch Manufacturers (For Filter Dropdown) ---
$manufacturers = [];
$man_query = "SELECT DISTINCT manufacturer FROM parts WHERE manufacturer IS NOT NULL AND manufacturer != '' ORDER BY manufacturer ASC";
$result_man = $conn->query($man_query);
if ($result_man) {
    while ($row = $result_man->fetch_assoc()) {
        $manufacturers[] = $row['manufacturer'];
    }
}

// --- 3. Build Dynamic Query for Parts ---

// Initialize base query parts
$where_clauses = ["1=1"]; // 1=1 allows us to simply append 'AND' conditions
$order_clause = "ORDER BY p.id DESC"; // Default sorting

// A. Check for Search Term
$search_term = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = $conn->real_escape_string($_GET['search']);
    $where_clauses[] = "(p.name LIKE '%$search_term%' OR p.model LIKE '%$search_term%' OR p.manufacturer LIKE '%$search_term%' OR c.name LIKE '%$search_term%')";
}

// B. Check for Category Filter
$selected_cat = "";
if (isset($_GET['category']) && intval($_GET['category']) > 0) {
    $selected_cat = intval($_GET['category']);
    $where_clauses[] = "p.category_id = $selected_cat";
}

// C. Check for Manufacturer Filter
$selected_man = "";
if (isset($_GET['manufacturer']) && !empty($_GET['manufacturer'])) {
    $selected_man = $conn->real_escape_string($_GET['manufacturer']);
    $where_clauses[] = "p.manufacturer = '$selected_man'";
}

// D. Check for Price Range
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : "";
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : "";

if ($min_price !== "") {
    $where_clauses[] = "p.price >= $min_price";
}
if ($max_price !== "") {
    $where_clauses[] = "p.price <= $max_price";
}

// E. Check for "In Stock Only"
$in_stock_only = isset($_GET['in_stock']) ? true : false;
if ($in_stock_only) {
    $where_clauses[] = "p.stock_quantity > 0";
}

// F. Check for Sorting
$sort_option = $_GET['sort'] ?? 'newest';
switch ($sort_option) {
    case 'price_asc': $order_clause = "ORDER BY p.price ASC"; break;
    case 'price_desc': $order_clause = "ORDER BY p.price DESC"; break;
    case 'name_asc': $order_clause = "ORDER BY p.name ASC"; break;
    default: $order_clause = "ORDER BY p.id DESC"; break; // Newest
}

// --- 4. Execute Final Query ---
$where_sql = implode(' AND ', $where_clauses);

// Note: If no specific filters, limit to 12 for performance (pagination can be added later)
$limit_sql = (count($where_clauses) == 1) ? "LIMIT 12" : ""; 

$parts_query = "SELECT p.*, c.name as category_name 
                FROM parts p 
                JOIN categories c ON p.category_id = c.id 
                WHERE $where_sql 
                $order_clause 
                $limit_sql";

$parts = [];
$result_parts = $conn->query($parts_query);
if ($result_parts) {
    while ($row = $result_parts->fetch_assoc()) {
        $parts[] = $row;
    }
}
?>

<!-- EMBEDDED CSS -->
<style>
    .sidebar-card {
        background-color: #ffffff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
    }
    .filter-label {
        font-weight: 600;
        margin-top: 10px;
        font-size: 0.9rem;
        color: #555;
    }
    .part-card {
        transition: transform 0.2s, box-shadow 0.2s;
        border: none;
        border-radius: 8px;
        background: #fff;
    }
    .part-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }
    .part-image {
        height: 200px; 
        object-fit: contain; 
        width: 100%;
        padding: 10px; 
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
        background-color: #fff; 
        border-bottom: 1px solid #eee;
    }
    .category-link {
        display: block;
        padding: 8px 10px;
        color: #333;
        text-decoration: none;
        border-radius: 5px;
        transition: background 0.2s;
    }
    .category-link:hover, .category-link.active {
        background-color: #e9ecef;
        color: var(--primary-color);
        font-weight: bold;
    }
</style>

<div class="row">
    <!-- Left Column: Filters Sidebar -->
    <div class="col-lg-3 col-md-4">
        
        <!-- 1. Categories Panel -->
        <div class="sidebar-card">
            <h5 class="mb-3 text-primary"><i class="fas fa-list me-2"></i> Categories</h5>
            <div class="list-group list-group-flush">
                <a href="index.php" class="category-link <?php echo ($selected_cat == '') ? 'active' : ''; ?>">
                    All Categories
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?php echo $cat['id']; ?>" class="category-link <?php echo ($selected_cat == $cat['id']) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 2. Advanced Filters Panel -->
        <div class="sidebar-card">
            <h5 class="mb-3 text-primary"><i class="fas fa-filter me-2"></i> Filters</h5>
            
            <form action="index.php" method="GET">
                <!-- Preserve existing Search or Category params hiddenly -->
                <?php if(!empty($search_term)): ?>
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                <?php endif; ?>
                <?php if(!empty($selected_cat)): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selected_cat); ?>">
                <?php endif; ?>

                <!-- Price Filter -->
                <label class="filter-label">Price Range (Rs.)</label>
                <div class="d-flex gap-2 mb-3">
                    <input type="number" name="min_price" class="form-control form-control-sm" placeholder="Min" value="<?php echo htmlspecialchars($min_price); ?>">
                    <input type="number" name="max_price" class="form-control form-control-sm" placeholder="Max" value="<?php echo htmlspecialchars($max_price); ?>">
                </div>

                <!-- Manufacturer Filter -->
                <label class="filter-label">Manufacturer</label>
                <select name="manufacturer" class="form-select form-select-sm mb-3">
                    <option value="">All Brands</option>
                    <?php foreach ($manufacturers as $man): ?>
                        <option value="<?php echo htmlspecialchars($man); ?>" <?php echo ($selected_man == $man) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($man); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Availability Filter -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="stockCheck" <?php echo $in_stock_only ? 'checked' : ''; ?>>
                    <label class="form-check-label small" for="stockCheck">
                        Show In Stock Only
                    </label>
                </div>

                <!-- Buttons -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Auto Parts Grid -->
    <div class="col-lg-9 col-md-8">
        
        <!-- Top Bar: Heading & Sorting -->
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
            <h4 class="mb-0 text-dark">
                <?php if (!empty($search_term)): ?>
                    Results for "<?php echo htmlspecialchars($search_term); ?>"
                <?php elseif (!empty($selected_cat)): ?>
                    Category Items
                <?php else: ?>
                    Featured Auto Parts
                <?php endif; ?>
                <small class="text-muted fs-6 ms-2">(<?php echo count($parts); ?> items)</small>
            </h4>
            
            <!-- Sorting Form -->
            <form method="GET" action="index.php" class="d-flex align-items-center">
                <!-- Preserve filters when sorting -->
                <?php foreach ($_GET as $key => $val): ?>
                    <?php if($key != 'sort'): ?>
                        <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($val); ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                
                <label class="me-2 small text-muted">Sort:</label>
                <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 150px;">
                    <option value="newest" <?php echo ($sort_option == 'newest') ? 'selected' : ''; ?>>Newest First</option>
                    <option value="price_asc" <?php echo ($sort_option == 'price_asc') ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php echo ($sort_option == 'price_desc') ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="name_asc" <?php echo ($sort_option == 'name_asc') ? 'selected' : ''; ?>>Name: A to Z</option>
                </select>
            </form>
        </div>

        <!-- Products Grid -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php if (!empty($parts)): ?>
                <?php foreach ($parts as $part): ?>
                    <div class="col">
                        <a href="preview.php?id=<?php echo $part['id']; ?>" class="text-decoration-none text-dark">
                            <div class="card part-card h-100 shadow-sm">
                                
                                <!-- Image Logic -->
                                <?php 
                                    $img_src = !empty($part['image_path']) ? $part['image_path'] : "assets/images/placeholder_part.jpg";
                                ?>
                                <img src="<?php echo htmlspecialchars($img_src); ?>" class="card-img-top part-image" alt="<?php echo htmlspecialchars($part['name']); ?>">

                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title text-truncate" title="<?php echo htmlspecialchars($part['name']); ?>">
                                        <?php echo htmlspecialchars($part['name']); ?>
                                    </h5>
                                    <p class="card-text text-muted mb-1 small">
                                        <?php echo htmlspecialchars($part['category_name']); ?> | 
                                        <?php echo htmlspecialchars($part['manufacturer']); ?>
                                    </p>
                                    
                                    <div class="mt-auto d-flex justify-content-between align-items-center">
                                        <h5 class="text-success mb-0">Rs. <?php echo number_format($part['price']); ?></h5>
                                        <?php if($part['stock_quantity'] > 0): ?>
                                            <span class="badge bg-light text-dark border">In Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Out of Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning text-center py-5" role="alert">
                        <i class="fas fa-search fa-3x mb-3 text-muted"></i>
                        <h4>No parts found matching your criteria.</h4>
                        <p class="text-muted">Try removing some filters or searching for a generic term.</p>
                        <a href="index.php" class="btn btn-primary mt-2">Clear All Filters</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include_once 'include/footer.php';
?>