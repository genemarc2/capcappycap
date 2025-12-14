<?php
include '../includes/db.php';

// Get filter
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';

// Fetch orders
$sql = "SELECT 
            o.id AS order_id, 
            o.customer_name, 
            o.total_amount, 
            o.order_date, 
            o.status,
            p.name AS product_name, 
            oi.quantity, 
            oi.price
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.status = 'Completed'";

if (!empty($start_date) && !empty($end_date)) {
    $sql .= " AND DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'";
}

$sql .= " ORDER BY o.order_date DESC";
$result = $conn->query($sql);

$orders = [];
while ($row = $result->fetch_assoc()) {
    $month = date('F Y', strtotime($row['order_date']));
    $order_id = $row['order_id'];

    $orders[$month][$order_id]['customer_name'] = $row['customer_name'];
    $orders[$month][$order_id]['order_date']    = $row['order_date'];
    $orders[$month][$order_id]['total_amount']  = $row['total_amount'];
    $orders[$month][$order_id]['items'][] = [
        'name'  => $row['product_name'],
        'qty'   => $row['quantity'],
        'price' => $row['price']
    ];
}

// Handle CSV download
if (isset($_GET['download']) && $_GET['download'] == '1') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order ID', 'Customer', 'Date', 'Product', 'Quantity', 'Price', 'Total']);

    foreach ($orders as $month_orders) {
        foreach ($month_orders as $order_id => $order) {
            foreach ($order['items'] as $item) {
                fputcsv($output, [
                    $order_id,
                    $order['customer_name'],
                    $order['order_date'],
                    $item['name'],
                    $item['qty'],
                    number_format($item['price'], 2),
                    number_format($item['price'] * $item['qty'], 2)
                ]);
            }
        }
    }

    $grand_total = 0;
    foreach ($orders as $month_orders) {
        foreach ($month_orders as $order) {
            $grand_total += $order['total_amount'];
        }
    }
    fputcsv($output, []);
    fputcsv($output, ['','','','','','Grand Total', number_format($grand_total,2)]);
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Report - Order History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f7f8fa; }
        h2 { font-weight: bold; }
        .month-header {
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            padding: 10px 15px;
            background: #343a40;
            color: #fff;
            border-radius: 8px;
            margin-bottom: 5px;
        }
        .month-header:hover { background: #495057; }
        .card {
            border-radius: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            margin-bottom: 10px;
        }
        .receipt-details {
            padding: 10px 15px;
            background: #fff;
            border-radius: 8px;
            margin-top: 5px;
        }
        .btn-print { background: #000; color: #fff; }
        .btn-print:hover { background: #333; }
        .btn-download { background: #198754; color: #fff; }
        .btn-download:hover { background: #145c32; }
        .filter-box input { width: 140px; }
        .summary { font-weight: bold; color: #212529; margin-top: 5px; }
    </style>
</head>
<body class="p-4">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Order History - Sales Report</h2>
    <form method="GET" class="text-end filter-box d-flex flex-column align-items-end">
        <div class="d-flex">
            <input type="date" name="start_date" class="form-control form-control-sm me-1" value="<?= htmlspecialchars($start_date) ?>">
            <input type="date" name="end_date" class="form-control form-control-sm me-1" value="<?= htmlspecialchars($end_date) ?>">
            <button type="submit" class="btn btn-dark btn-sm me-1">Search</button>
            <a href="order_history.php" class="btn btn-secondary btn-sm me-1">Clear</a>
            <a href="order_history.php?download=1&start_date=<?= htmlspecialchars($start_date) ?>&end_date=<?= htmlspecialchars($end_date) ?>" class="btn btn-download btn-sm">📥 Download CSV</a>
        </div>
    </form>
</div>

<div class="mb-3">
    <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
</div>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">No completed sales yet.</div>
<?php else: ?>
    <?php foreach ($orders as $month => $month_orders): 
        $monthly_total = 0;
        foreach ($month_orders as $order) $monthly_total += $order['total_amount'];
    ?>
        <div class="month-section">
            <div class="month-header" data-bs-toggle="collapse" data-bs-target="#month<?= md5($month) ?>">
                <?= $month ?> - Total Sales: ₱<?= number_format($monthly_total,2) ?>
            </div>
            <div id="month<?= md5($month) ?>" class="collapse show">
                <?php foreach ($month_orders as $order_id => $order): ?>
                    <div class="card p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0"><?= htmlspecialchars($order['customer_name']) ?></h6>
                                <small class="text-muted"><?= date('M d, Y', strtotime($order['order_date'])) ?></small>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="receipt.php?order_id=<?= $order_id ?>" target="_blank" class="btn btn-sm btn-print">🖨 Print</a>
                                <button class="btn btn-sm btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#receipt<?= $order_id ?>">👁 View</button>
                            </div>
                        </div>
                        <div id="receipt<?= $order_id ?>" class="collapse receipt-details mt-2">
                            <ul class="list-unstyled mb-1">
                                <?php foreach ($order['items'] as $item): ?>
                                    <li class="d-flex justify-content-between">
                                        <span><?= htmlspecialchars($item['name']) ?> x<?= $item['qty'] ?></span>
                                        <span>₱<?= number_format($item['price'] * $item['qty'],2) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <hr class="my-1">
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total:</span>
                                <span>₱<?= number_format($order['total_amount'],2) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
