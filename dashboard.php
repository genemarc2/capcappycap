<?php
include 'includes/auth.php';
include 'includes/db.php';

$role = $_SESSION['role'];

// --- Total Sales Today
$sales_today = 0;
$orders_today = 0;
$today = date('Y-m-d');

$sql_sales = "SELECT SUM(total_amount) as total_sales, COUNT(*) as total_orders 
              FROM orders 
              WHERE DATE(order_date) = '$today' AND status != 'Cancelled'";
$result = $conn->query($sql_sales);
if ($result && $row = $result->fetch_assoc()) {
    $sales_today = $row['total_sales'] ?? 0;
    $orders_today = $row['total_orders'] ?? 0;
}

// --- Total Revenue
$revenue = $conn->query("SELECT SUM(total_amount) AS total FROM orders WHERE status != 'Cancelled'")
                ->fetch_assoc()['total'];

// --- Monthly Sales
$monthly_sql = "SELECT MONTH(order_date) AS month, SUM(total_amount) AS total
                FROM orders 
                WHERE status = 'Completed' AND YEAR(order_date) = YEAR(CURDATE())
                GROUP BY month
                ORDER BY month";
$monthly_result = $conn->query($monthly_sql);
$monthly_data = array_fill(1, 12, 0);
while ($row = $monthly_result->fetch_assoc()) {
    $monthly_data[(int)$row['month']] = (float)$row['total'];
}

// --- Weekly Sales (Last 4 Weeks)
$weekly_sql = "SELECT WEEK(order_date) AS week, SUM(total_amount) AS total
               FROM orders 
               WHERE status = 'Completed' AND order_date >= CURDATE() - INTERVAL 28 DAY
               GROUP BY WEEK(order_date)
               ORDER BY WEEK(order_date)";
$weekly_result = $conn->query($weekly_sql);
$weekly_data = array_fill(0, 4, 0);
$current_week = date('W');
while ($row = $weekly_result->fetch_assoc()) {
    $index = 3 - ((int)$current_week - (int)$row['week']);
    if (isset($weekly_data[$index])) $weekly_data[$index] = (float)$row['total'];
}

// --- Daily Sales (Last 7 Days)
$daily_sql = "SELECT DATE(order_date) AS date, SUM(total_amount) AS total
              FROM orders 
              WHERE status = 'Completed' AND order_date >= CURDATE() - INTERVAL 6 DAY
              GROUP BY DATE(order_date)
              ORDER BY DATE(order_date)";
$daily_result = $conn->query($daily_sql);
$daily_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $daily_data[$date] = 0;
}
while ($row = $daily_result->fetch_assoc()) {
    $daily_data[$row['date']] = (float)$row['total'];
}

// --- Top Products (5 Best-Selling)
$top_products_sql = "SELECT p.name, SUM(oi.quantity) AS total_sold
                     FROM order_items oi
                     JOIN products p ON oi.product_id = p.id
                     JOIN orders o ON oi.order_id = o.id
                     WHERE o.status = 'Completed'
                     GROUP BY oi.product_id
                     ORDER BY total_sold DESC
                     LIMIT 5";
$top_products_result = $conn->query($top_products_sql);
$top_products = [];
while ($row = $top_products_result->fetch_assoc()) {
    $top_products[] = $row;
}

// --- Low Stock Items (Based on individual minimum threshold)
$low_stock_products = $conn->query("
    SELECT name, stock_quantity AS stock, minimum_threshold AS min_stock, 'Product' AS type
    FROM products 
    WHERE stock_quantity <= minimum_threshold AND category IN ('Cake','Pastry')
")->fetch_all(MYSQLI_ASSOC);

$low_stock_ingredients = $conn->query("
    SELECT name, stock_quantity AS stock, minimum_threshold AS min_stock, 'Ingredient' AS type
    FROM ingredients 
    WHERE stock_quantity <= minimum_threshold
")->fetch_all(MYSQLI_ASSOC);

$low_stock_materials = $conn->query("
    SELECT name, stock_quantity AS stock, minimum_threshold AS min_stock, 'Material' AS type
    FROM materials 
    WHERE stock_quantity <= minimum_threshold
")->fetch_all(MYSQLI_ASSOC);
// --- Low Stock Items (Cakes & Pastries only)
$low_stock_products = $conn->query("
    SELECT name, stock_quantity AS stock, minimum_threshold AS min_stock, 'Product' AS type
    FROM products 
    WHERE category = 'Cakes & Pastries' AND stock_quantity <= minimum_threshold
")->fetch_all(MYSQLI_ASSOC);

function handleLowStockNotifications($conn, $items) {
    foreach ($items as $item) {
        $message = "Low stock: {$item['name']} ({$item['stock']}/{$item['min_stock']})";

        // Insert if not exists
        $stmt = $conn->prepare("
            INSERT IGNORE INTO notifications (item_type, item_name, message)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("sss", $item['type'], $item['name'], $message);
        $stmt->execute();
    }
}

// Generate notifications
handleLowStockNotifications($conn, $low_stock_products);
handleLowStockNotifications($conn, $low_stock_ingredients);
handleLowStockNotifications($conn, $low_stock_materials);

$notifications = $conn->query("
    SELECT * FROM notifications 
    WHERE status = 'active'
    ORDER BY created_at DESC
")->fetch_all(MYSQLI_ASSOC);

$hasNotifications = count($notifications) > 0;

?>

<!DOCTYPE html>
<html>
<head>
    <title>The Brew Cafe | Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { display: flex; min-height: 100vh; margin: 0; font-family: Poppins, sans-serif; background-color: #f5f5f5; }
        .sidebar { width: 220px; background-color: #1b1b1b; color: white; padding-top: 20px; position: fixed; top: 0; left: 0; height: 100%; overflow-y: auto; box-shadow: 2px 0 8px rgba(0,0,0,0.1); }
        .sidebar a { color: white; text-decoration: none; display: block; padding: 12px 20px; border-bottom: 1px solid rgba(255,255,255,0.2); transition: background 0.3s, color 0.3s; }
        .sidebar a:hover { background-color: #5d4037; border-bottom-color: rgba(255,255,255,0.5); }
        .sidebar .brand { font-size: 1.3rem; font-weight: bold; text-align: center; padding: 10px; border-bottom: 1px solid #444; }
        .content { margin-left: 220px; padding: 20px; flex: 1; }
        .top-stats { position: sticky; top: 0; z-index: 1050; background: rgba(255,255,255,0.9); backdrop-filter: blur(8px); padding: 10px; border-radius: 10px; display: flex; gap: 1rem; margin-bottom: 1rem; }
        .top-stats .card { transition: all 0.2s ease; border-radius: 12px; }
        .top-stats .card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: all 0.2s ease; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        h5, h6 { font-weight: bold; color: #000; }
        canvas { max-height: 200px; height: 200px; }
        .list-group-item { border-radius: 8px; margin-bottom: 0.5rem; }
        .btn-outline-secondary { border-radius: 8px; transition: all 0.3s ease; }
        .btn-outline-secondary:hover { background-color: #5d4037; color: #fff; transform: translateY(-2px); }
        @media (max-width: 768px) { .content { margin-left: 0; padding: 10px; } .sidebar { width: 100%; position: relative; height: auto; } }

        .notification-item {
    background: #f9f9f9;
    border-left: 4px solid #5d4037;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 0.85rem;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

.notification-type {
    font-weight: 600;
    color: #5d4037;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.notification-message {
    color: #333;
    margin: 2px 0 4px;
    line-height: 1.4;
    white-space: normal;
}

.notification-time {
    font-size: 0.7rem;
    color: #888;
}

    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="brand">
        <div style="width:120px;height:120px;border-radius:50%;overflow:hidden;margin:0 auto;border:4px solid #fff; background-color:#fff;">
            <img src="assets/images/logo.png" alt="The Brew Cafe Logo" style="width:100%;height:auto;">
        </div>
    </div>
    <a href="dashboard.php">Dashboard</a>
    <a href="admin/pos.php">Point of Sale</a>
    <a href="admin/order_history.php">Order History</a>
    <?php if($role === 'admin'): ?>
        <a href="admin/inventory_log.php">Inventory Log</a>
        <a href="admin/ingredients.php">Manage Ingredients</a>
        <a href="admin/materials.php">Manage Materials</a>
        <a href="admin/products.php">Manage Products</a>
    <?php endif; ?>
    <a href="logout.php">Logout</a>
</div>

<div class="content">
    <div class="container-fluid">
        <!-- Low Stock Warning Alert -->
<div id="lowStockAlertContainer" style="position: fixed; top: 20px; right: 20px; z-index: 1100; width: 300px;"></div>

        <!-- KPI Cards -->
        <div class="d-flex gap-3 mt-4 top-stats flex-wrap">
            <div class="flex-fill">
                <div class="card bg-light mb-3 h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Sales (Today)</h5>
                        <p class="card-text">₱ <?= number_format($sales_today,2) ?></p>
                    </div>
                </div>
            </div>
            <div class="flex-fill">
                <div class="card bg-light mb-3 h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Orders Today</h5>
                        <p class="card-text"><?= $orders_today ?> orders</p>
                    </div>
                </div>
            </div>
            <div class="flex-fill">
                <div class="card bg-light mb-3 h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Sales</h5>
                        <p class="card-text">₱ <?= number_format($revenue,2) ?></p>
                    </div>
                </div>
            </div>
        </div>
        <!-- Notification Bell -->
<div class="d-flex justify-content-center my-3">
    <div class="dropdown">
        <button class="btn btn-light position-relative px-4 py-2 shadow-sm"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                style="border-radius: 12px;">
            🔔 Notifications

            <?php if($hasNotifications): ?>
                <span class="position-absolute top-0 start-100 translate-middle
                             p-1 bg-danger border border-light rounded-circle"></span>
            <?php endif; ?>
        </button>

        <ul class="dropdown-menu dropdown-menu-end p-3 shadow"
    style="width: 360px; max-height: 340px; overflow-y: auto; overflow-x: hidden;">

    <li class="dropdown-header text-center fw-bold mb-2">
        Inventory Notifications
    </li>

    <?php if(empty($notifications)): ?>
        <li class="text-center text-muted py-3 small">
            No notifications 🎉
        </li>
    <?php else: ?>
        <?php foreach($notifications as $n): ?>
            <li class="mb-2">
                <div class="notification-item">
                    <div class="notification-type">
                        <?= $n['item_type'] ?>
                    </div>

                    <div class="notification-message">
                        <?= htmlspecialchars($n['message']) ?>
                    </div>

                    <div class="notification-time">
                        <?= date('M d, h:i A', strtotime($n['created_at'])) ?>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    <?php endif; ?>
</ul>

    </div>
</div>


        <!-- Low Stock Items -->
        <div class="mt-4">
            <h5 class="d-flex justify-content-between align-items-center">
                Low Stock Items
                <button class="btn btn-sm btn-outline-secondary d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#lowStockCollapse" aria-expanded="false" aria-controls="lowStockCollapse" id="lowStockBtn">
                    <span id="lowStockArrow" style="display:inline-block; transition: transform 0.3s;">&#9654;</span>
                    <span class="ms-1">Show</span>
                </button>
            </h5>
            <div class="collapse" id="lowStockCollapse">
                <div class="row mt-2">
                    <div class="col-md-4">
                        <h6>Products (Cakes & Pastries)</h6>
                        <ul class="list-group mb-3">
                            <?php foreach($low_stock_products as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?= htmlspecialchars($item['name']) ?>
                                    <span class="badge bg-danger rounded-pill"><?= $item['stock'] ?> / <?= $item['min_stock'] ?></span>
                                </li>
                            <?php endforeach; ?>
                            <?php if(empty($low_stock_products)) echo '<li class="list-group-item">No low stock products.</li>'; ?>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6>Ingredients</h6>
                        <ul class="list-group mb-3">
                            <?php foreach($low_stock_ingredients as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?= htmlspecialchars($item['name']) ?>
                                    <span class="badge bg-danger rounded-pill"><?= $item['stock'] ?> / <?= $item['min_stock'] ?></span>
                                </li>
                            <?php endforeach; ?>
                            <?php if(empty($low_stock_ingredients)) echo '<li class="list-group-item">No low stock ingredients.</li>'; ?>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6>Materials</h6>
                        <ul class="list-group mb-3">
                            <?php foreach($low_stock_materials as $item): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?= htmlspecialchars($item['name']) ?>
                                    <span class="badge bg-danger rounded-pill"><?= $item['stock'] ?> / <?= $item['min_stock'] ?></span>
                                </li>
                            <?php endforeach; ?>
                            <?php if(empty($low_stock_materials)) echo '<li class="list-group-item">No low stock materials.</li>'; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="mt-4">
            <h5 class="d-flex justify-content-between align-items-center">
                5 Best-Selling Products
                <button class="btn btn-sm btn-outline-secondary d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#topProductsCollapse" aria-expanded="false" aria-controls="topProductsCollapse" id="topProductsBtn">
                    <span id="topProductsArrow" style="display:inline-block; transition: transform 0.3s;">&#9654;</span>
                    <span class="ms-1">Show</span>
                </button>
            </h5>
            <div class="collapse" id="topProductsCollapse">
                <ul class="list-group mb-4 mt-2">
                    <?php foreach($top_products as $product): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($product['name']) ?>
                            <span class="badge bg-primary rounded-pill">x<?= $product['total_sold'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Sales Graphs -->
        <div class="row">
            <div class="col-md-4 mb-4">
                <h6>Monthly Sales</h6>
                <canvas id="monthlyChart"></canvas>
            </div>
            <div class="col-md-4 mb-4">
                <h6>Weekly Sales (Last 4 Weeks)</h6>
                <canvas id="weeklyChart"></canvas>
            </div>
            <div class="col-md-4 mb-4">
                <h6>Daily Sales (Last 7 Days)</h6>
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Collapse toggle for Top Products
document.getElementById('topProductsCollapse').addEventListener('show.bs.collapse', function () {
    document.getElementById('topProductsArrow').style.transform = 'rotate(90deg)';
    document.querySelector('#topProductsBtn span.ms-1').textContent = 'Hide';
});
document.getElementById('topProductsCollapse').addEventListener('hide.bs.collapse', function () {
    document.getElementById('topProductsArrow').style.transform = 'rotate(0deg)';
    document.querySelector('#topProductsBtn span.ms-1').textContent = 'Show';
});

// Collapse toggle for Low Stock Items
document.getElementById('lowStockCollapse').addEventListener('show.bs.collapse', function () {
    document.getElementById('lowStockArrow').style.transform = 'rotate(90deg)';
    document.querySelector('#lowStockBtn span.ms-1').textContent = 'Hide';
});
document.getElementById('lowStockCollapse').addEventListener('hide.bs.collapse', function () {
    document.getElementById('lowStockArrow').style.transform = 'rotate(0deg)';
    document.querySelector('#lowStockBtn span.ms-1').textContent = 'Show';
});

// Chart Gradient helper
function createGradient(ctx, colors) {
    const gradient = ctx.createLinearGradient(0,0,0,200);
    gradient.addColorStop(0, colors[0]);
    gradient.addColorStop(1, colors[1]);
    return gradient;
}

// Monthly Chart
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"],
        datasets: [{
            label: '₱ Sales',
            data: <?= json_encode(array_values($monthly_data)) ?>,
            backgroundColor: createGradient(monthlyCtx, ['rgba(93,64,55,0.6)','rgba(93,64,55,0.1)']),
            borderRadius: 8,
            borderSkipped: false
        }]
    },
    options: { responsive:true, maintainAspectRatio:false }
});

// Weekly Chart
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
new Chart(weeklyCtx, {
    type: 'bar',
    data: {
        labels: ["4w ago","3w ago","2w ago","Last week"],
        datasets:[{
            label:'₱ Sales',
            data: <?= json_encode(array_values($weekly_data)) ?>,
            backgroundColor:createGradient(weeklyCtx,['rgba(93,64,55,0.6)','rgba(93,64,55,0.1)']),
            borderRadius:8,borderSkipped:false
        }]
    },
    options:{responsive:true, maintainAspectRatio:false}
});

// Daily Chart
const dailyCtx = document.getElementById('dailyChart').getContext('2d');
const dailyGradient = dailyCtx.createLinearGradient(0,0,0,200);
dailyGradient.addColorStop(0,'rgba(93,64,55,0.4)');
dailyGradient.addColorStop(1,'rgba(93,64,55,0.05)');

new Chart(dailyCtx,{
    type:'line',
    data:{
        labels: <?= json_encode(array_keys($daily_data)) ?>,
        datasets:[{
            label:'₱ Sales',
            data: <?= json_encode(array_values($daily_data)) ?>,
            fill:true,
            backgroundColor:dailyGradient,
            borderColor:'rgba(93,64,55,1)',
            tension:0.4,
            pointBackgroundColor:'rgba(93,64,55,1)',
            pointRadius:5
        }]
    },
    options:{responsive:true, maintainAspectRatio:false}
});

// Generate low-stock pop-up alerts
const lowStockItems = <?= json_encode(array_merge($low_stock_products, $low_stock_ingredients, $low_stock_materials)) ?>;

function showLowStockAlert(item) {
    const container = document.getElementById('lowStockAlertContainer');
    
    // Create alert element
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger alert-dismissible fade show';
    alert.role = 'alert';
    alert.innerHTML = `
        <strong>Low Stock!</strong> ${item.name} (${item.type})<br>
        Current stock: ${item.stock} / Minimum: ${item.min_stock}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;

    container.appendChild(alert);

    // Auto-dismiss after 7 seconds
    setTimeout(() => {
        alert.classList.remove('show');
        alert.classList.add('hide');
        alert.addEventListener('transitionend', () => alert.remove());
    }, 7000);
}

// Trigger alerts for each low-stock item
lowStockItems.forEach(item => showLowStockAlert(item));

</script>
</body>
</html>
