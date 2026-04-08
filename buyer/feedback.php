<?php
include_once 'include/buyer_header.php';

$user_id = $_SESSION['user_id'];
$feedback_message = '';
$feedback_error = '';

// --- PHP Logic for Submitting Feedback ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_feedback'])) {
    $order_id = intval($_POST['order_id']);
    $rating = intval($_POST['rating']);
    $comment = $conn->real_escape_string($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        $feedback_error = "Please select a valid rating (1 to 5 stars).";
    } else {
        // Check if feedback already exists for this order
        $check_sql = $conn->query("SELECT id FROM feedback WHERE user_id = $user_id AND order_id = $order_id");
        if ($check_sql->num_rows > 0) {
            $feedback_error = "You have already submitted feedback for this order.";
        } else {
            // Insert feedback
            $insert_sql = $conn->prepare("INSERT INTO feedback (user_id, order_id, rating, comment) VALUES (?, ?, ?, ?)");
            $insert_sql->bind_param("iiis", $user_id, $order_id, $rating, $comment);
            
            if ($insert_sql->execute()) {
                $feedback_message = "Thank you! Your feedback has been recorded.";
            } else {
                $feedback_error = "Error submitting feedback: " . $conn->error;
            }
        }
    }
}


// --- PHP Logic for Fetching Deliverable Orders (Ready for Feedback) ---
$deliverable_orders = [];

// Orders must be 'Delivered' and must not have existing feedback
$orders_query = "SELECT o.id, o.order_date, o.total_amount 
                 FROM orders o 
                 LEFT JOIN feedback f ON o.id = f.order_id 
                 WHERE o.user_id = $user_id 
                 AND o.status = 'Delivered'
                 AND f.id IS NULL 
                 ORDER BY o.order_date DESC";

$result_orders = $conn->query($orders_query);

if ($result_orders) {
    while ($row = $result_orders->fetch_assoc()) {
        $deliverable_orders[] = $row;
    }
}
?>

<!-- EMBEDDED CSS FOR FEEDBACK PAGE -->
<style>
    .feedback-card {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }
    .rating-stars {
        font-size: 1.5rem;
        color: gold;
    }
    .rating-stars input {
        display: none;
    }
    .rating-stars label {
        cursor: pointer;
        padding: 0 5px;
    }
    .rating-stars label:before {
        content: '\f005'; /* Font Awesome star icon */
        font-family: 'Font Awesome 5 Free';
        font-weight: 400; /* Regular star */
        color: #ccc;
    }
    .rating-stars input:checked ~ label:before,
    .rating-stars label:hover:before,
    .rating-stars label:hover ~ label:before {
        font-weight: 900; /* Solid star */
        color: gold;
    }
    .rating-stars input:checked + label:before {
        font-weight: 900; /* Solid star */
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">Write Feedback</h1>
    <p class="lead">Help us improve by rating your experience after receiving your parts.</p>

    <?php if ($feedback_message): ?>
        <div class="alert alert-success"><?php echo $feedback_message; ?></div>
    <?php endif; ?>
    <?php if ($feedback_error): ?>
        <div class="alert alert-danger"><?php echo $feedback_error; ?></div>
    <?php endif; ?>

    <!-- Feedback List/Form -->
    <?php if (empty($deliverable_orders)): ?>
        <div class="alert alert-info text-center mt-5">
            <p>No recent delivered orders are awaiting your feedback. Once an order is marked 'Delivered' by the Admin, it will appear here.</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($deliverable_orders as $order): ?>
                <div class="col-lg-6">
                    <div class="feedback-card shadow-sm">
                        <h5 class="mb-3">Feedback for Order #<?php echo $order['id']; ?></h5>
                        <p class="text-muted">Delivered on <?php echo date("Y-m-d", strtotime($order['order_date'])); ?></p>

                        <form method="POST" action="feedback.php">
                            <input type="hidden" name="submit_feedback">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">

                            <div class="mb-3">
                                <label class="form-label">Your Rating (1-5 Stars):</label>
                                <div class="rating-stars text-start">
                                    <input type="radio" id="star5-<?php echo $order['id']; ?>" name="rating" value="5" required /><label for="star5-<?php echo $order['id']; ?>" title="Excellent"></label>
                                    <input type="radio" id="star4-<?php echo $order['id']; ?>" name="rating" value="4" /><label for="star4-<?php echo $order['id']; ?>" title="Very Good"></label>
                                    <input type="radio" id="star3-<?php echo $order['id']; ?>" name="rating" value="3" /><label for="star3-<?php echo $order['id']; ?>" title="Average"></label>
                                    <input type="radio" id="star2-<?php echo $order['id']; ?>" name="rating" value="2" /><label for="star2-<?php echo $order['id']; ?>" title="Poor"></label>
                                    <input type="radio" id="star1-<?php echo $order['id']; ?>" name="rating" value="1" /><label for="star1-<?php echo $order['id']; ?>" title="Terrible"></label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="comment-<?php echo $order['id']; ?>" class="form-label">Your Comments:</label>
                                <textarea class="form-control" id="comment-<?php echo $order['id']; ?>" name="comment" rows="3"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">Submit Feedback</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
include_once 'include/buyer_footer.php';
?>