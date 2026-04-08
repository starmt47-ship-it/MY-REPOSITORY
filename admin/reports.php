<?php
include_once 'include/admin_header.php';

// --- PHP Logic for Report Generation ---

$report_type = $_GET['report_type'] ?? 'monthly_sales';
$report_data = [];
$report_title = '';

// Default time filter (Last 30 days)
$start_date = date('Y-m-d', strtotime('-30 days'));
$end_date = date('Y-m-d');

// Function to fetch data based on report type
function generate_report($conn, $type, $start_date, $end_date) {
    $data = [];
    switch ($type) {
        case 'inventory':
            $report_title = "Remaining Parts in Repository";
            $sql = "SELECT p.name, p.manufacturer, p.model, p.stock_quantity, c.name as category 
                    FROM parts p JOIN categories c ON p.category_id = c.id 
                    ORDER BY p.stock_quantity ASC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) $data[] = $row;
            }
            break;

        case 'monthly_sales':
            $report_title = "Total Sold Parts (Monthly Trend)";
            // Group by year and month
            $sql = "SELECT 
                        DATE_FORMAT(o.order_date, '%Y-%m') as period, 
                        SUM(od.quantity) as total_units_sold, 
                        SUM(od.quantity * od.unit_price) as total_revenue
                    FROM orders o
                    JOIN order_details od ON o.id = od.order_id
                    WHERE o.status IN ('Delivered')
                    GROUP BY period
                    ORDER BY period DESC LIMIT 12";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) $data[] = $row;
            }
            break;
            
        case 'daily_sales':
            $report_title = "Total Sold Parts (Last 30 Days)";
            // Group by date
            $sql = "SELECT 
                        DATE(o.order_date) as day, 
                        SUM(od.quantity) as total_units_sold, 
                        SUM(od.quantity * od.unit_price) as total_revenue
                    FROM orders o
                    JOIN order_details od ON o.id = od.order_id
                    WHERE o.status IN ('Delivered') AND o.order_date BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'
                    GROUP BY day
                    ORDER BY day DESC";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) $data[] = $row;
            }
            break;
    }
    return ['title' => $report_title, 'data' => $data];
}

$report_result = generate_report($conn, $report_type, $start_date, $end_date);
$report_title = $report_result['title'];
$report_data = $report_result['data'];

?>

<!-- EMBEDDED CSS FOR REPORTS PAGE -->
<style>
    .report-selection {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }
    .report-table th {
        background-color: var(--admin-secondary);
        color: white;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">System Reports</h1>

    <!-- Report Selection Form -->
    <div class="report-selection mb-5">
        <form method="GET" action="reports.php">
            <label for="report_type" class="form-label fw-bold me-3">Select Report Type:</label>
            <select name="report_type" id="report_type" class="form-select w-auto d-inline-block">
                <option value="inventory" <?php echo ($report_type == 'inventory') ? 'selected' : ''; ?>>Remaining Parts in Repository</option>
                <option value="monthly_sales" <?php echo ($report_type == 'monthly_sales') ? 'selected' : ''; ?>>Total Sold Parts (Monthly)</option>
                <option value="daily_sales" <?php echo ($report_type == 'daily_sales') ? 'selected' : ''; ?>>Total Sold Parts (Daily/Last 30 days)</option>
            </select>
            <button type="submit" class="btn btn-primary ms-3">Generate Report</button>
        </form>
    </div>

    <!-- Report Output -->
    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            <h4 class="mb-0"><?php echo htmlspecialchars($report_title); ?></h4>
        </div>
        <div class="card-body">
            
            <?php if (empty($report_data)): ?>
                <div class="alert alert-warning text-center">
                    No data available for this report type.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped report-table">
                        <thead>
                            <tr>
                                <?php 
                                    // Dynamically generate table headers
                                    $headers = array_keys($report_data[0]);
                                    foreach ($headers as $header) {
                                        echo "<th>" . ucwords(str_replace('_', ' ', $header)) . "</th>";
                                    }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report_data as $row): ?>
                                <tr>
                                    <?php foreach ($row as $key => $value): ?>
                                        <td>
                                            <?php 
                                                // Format numbers for specific fields
                                                if ($key == 'total_revenue' || $key == 'total_amount') {
                                                    echo 'Rs. ' . number_format($value, 2);
                                                } else {
                                                    echo htmlspecialchars($value);
                                                }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php
include_once 'include/admin_footer.php';
?>