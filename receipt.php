<?php
include '../includes/db.php';

if (!isset($_GET['order_id'])) {
    die("Order ID not specified.");
}

$order_id = intval($_GET['order_id']);

// Fetch order
$order_sql = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$order_sql->bind_param("i", $order_id);
$order_sql->execute();
$order_result = $order_sql->get_result();

if ($order_result->num_rows === 0) {
    die("Order not found.");
}

$order = $order_result->fetch_assoc();

// Fetch items
$item_sql = $conn->prepare("SELECT p.id as product_id, p.name, oi.quantity, oi.price FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$item_sql->bind_param("i", $order_id);
$item_sql->execute();
$item_result = $item_sql->get_result();

$items = [];
$original_total = 0;
while ($row = $item_result->fetch_assoc()) {
    $items[] = $row;
    $original_total += $row['price'] * $row['quantity'];
}

// Calculate discount
$discount_label = '';
$discount_amount = 0;
$discounted_item_id = $order['discounted_item_id'] ?? null;

if (!empty($order['discount_type']) && $discounted_item_id) {
    $discount_label = ($order['discount_type'] === 'pwd') ? 'PWD 20%' : 'Senior 20%';

    // Find the discounted item's price
    foreach ($items as &$item) {
        if ($item['product_id'] == $discounted_item_id) {
            $discount_amount = $item['price'] * 0.2; // 20% of 1 unit
            $item['discounted'] = true;
            break;
        }
    }
}

$final_total = $order['total_amount'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Receipt #<?= $order_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f8f9fa; padding: 20px; }
        .receipt { max-width: 600px; margin: auto; background: #fff; padding: 25px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .header { text-align: center; }
        .header h2 { margin-bottom: 5px; }
        .line { border-top: 1px dashed #ccc; margin: 15px 0; }
        .item-row { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .discounted { background-color: #fff3cd; padding: 2px 5px; border-radius: 4px; font-size: 0.9rem; }
        .footer { text-align: center; font-size: 13px; color: #888; margin-top: 30px; }
        @media print {
            .no-print { display: none; }
            body { background: white; }
        }
    </style>
</head>
<body>
<div class="receipt">
    <div class="header">
        <h2>The Brew Café</h2>
        <p class="text-muted">Official Receipt</p>
    </div>
    <div class="line"></div>

    <div>
        <strong>Receipt #: </strong><?= $order_id ?><br>
        <strong>Customer: </strong><?= htmlspecialchars($order['customer_name']) ?><br>
        <strong>Date: </strong><?= date('F d, Y h:i A', strtotime($order['order_date'])) ?><br>
        <strong>Status: </strong><span class="badge <?= $order['status'] == 'Completed' ? 'bg-success' : 'bg-danger' ?>">
            <?= $order['status'] ?>
        </span><br>
        <?php if($discount_label): ?>
            <strong>Discount: </strong><?= $discount_label ?><br>
        <?php endif; ?>
    </div>

    <div class="line"></div>
    <strong>Items Ordered:</strong>
    <div class="mt-2 mb-3">
        <?php foreach ($items as $item): ?>
            <div class="item-row">
                <div>
                    <?= htmlspecialchars($item['name']) ?> x<?= $item['quantity'] ?>
                    <?php if(!empty($item['discounted'])): ?>
                        <span class="discounted">20% OFF</span>
                    <?php endif; ?>
                </div>
                <div>
                    ₱ 
                    <?php
                        if(!empty($item['discounted'])) {
                            $item_total = $item['price'] * ($item['quantity'] - 1) + $item['price'] * 0.8;
                        } else {
                            $item_total = $item['price'] * $item['quantity'];
                        }
                        echo number_format($item_total, 2);
                    ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="line"></div>
    <?php if($discount_label): ?>
        <div class="item-row">
            <div><strong>Original Total</strong></div>
            <div>₱ <?= number_format($original_total, 2) ?></div>
        </div>
        <div class="item-row">
            <div><strong>Discount Amount</strong></div>
            <div>-₱ <?= number_format($discount_amount, 2) ?></div>
        </div>
    <?php endif; ?>
    <h5 class="text-end mt-2">Final Total: ₱ <?= number_format($final_total, 2) ?></h5>

    <div class="line"></div>
    <div class="footer">
        Thank you for ordering from The Brew Café!<br>
        <em>“A perfect brew for every mood.”</em>
    </div>
</div>

<div class="text-center mt-3 no-print">
    <button onclick="window.print()" class="btn btn-dark">🖨️ Print Receipt</button>
    <a href="order_history.php" class="btn btn-outline-secondary">🔙 Back to History</a>
</div>
</body>
</html>
