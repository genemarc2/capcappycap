<?php
include '../includes/auth.php';
include '../includes/db.php';

// Get filters from GET params
$filter_type = $_GET['type'] ?? 'all';
$search_product = $_GET['product'] ?? '';
$search_item = $_GET['item'] ?? '';
$date_from = $_GET['from'] ?? '';
$date_to = $_GET['to'] ?? '';
$sort_by = $_GET['sort'] ?? 'created_at';

// ================= Main Query for Inventory Cards =================
$sql = "SELECT il.*, p.name AS product_name,
        COALESCE(ing.name, mat.name) AS item_name
        FROM inventory_log il
        JOIN products p ON p.id = il.product_id
        LEFT JOIN ingredients ing ON il.item_type='ingredient' AND il.item_id=ing.id
        LEFT JOIN materials mat ON il.item_type='material' AND il.item_id=mat.id
        WHERE 1=1";

$params = [];
$types = '';

// Filters
if ($filter_type === 'ingredient') $sql .= " AND il.item_type='ingredient'";
if ($filter_type === 'material') $sql .= " AND il.item_type='material'";
if (!empty($search_product)) { $sql .= " AND p.name LIKE ?"; $params[] = "%$search_product%"; $types .= 's'; }
if (!empty($search_item)) { $sql .= " AND COALESCE(ing.name, mat.name) LIKE ?"; $params[] = "%$search_item%"; $types .= 's'; }
if (!empty($date_from)) { $sql .= " AND il.created_at >= ?"; $params[] = $date_from . ' 00:00:00'; $types .= 's'; }
if (!empty($date_to)) { $sql .= " AND il.created_at <= ?"; $params[] = $date_to . ' 23:59:59'; $types .= 's'; }

// Sorting
$allowed_sort = ['created_at', 'quantity_used'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'created_at';
$sql .= " ORDER BY $sort_by DESC LIMIT 100";

// Execute main query
$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// ================= Totals =================
$total_entries = $result->num_rows;
$total_ingredient = 0;
$total_material = 0;
$all_rows = []; // Save rows for chart filtering
while ($row = $result->fetch_assoc()) {
    $all_rows[] = $row;
    if ($row['item_type'] === 'ingredient') $total_ingredient += $row['quantity_used'];
    if ($row['item_type'] === 'material') $total_material += $row['quantity_used'];
}

// ================= Prepare chart data dynamically from filtered rows =================
$chart_data = [];
foreach ($all_rows as $row) {
    $date = substr($row['created_at'], 0, 10);
    if (!isset($chart_data[$date])) {
        $chart_data[$date] = ['ingredient' => 0, 'material' => 0];
    }
    if ($row['item_type'] === 'ingredient') $chart_data[$date]['ingredient'] += $row['quantity_used'];
    if ($row['item_type'] === 'material') $chart_data[$date]['material'] += $row['quantity_used'];
}

// Prepare arrays for Chart.js
$dates = array_keys($chart_data);
$ingredient_data = array_map(fn($d) => $d['ingredient'], $chart_data);
$material_data = array_map(fn($d) => $d['material'], $chart_data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inventory Log</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        h2 { font-weight: bold; color: #222; }
        .filter-btn { cursor: pointer; }
        .filter-btn.active { background-color: #000; color: #fff; }
        .card-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin-top: 20px; }
        .log-card { background: #fff; padding: 15px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .log-card h5 { margin-bottom: 10px; font-size: 1.1rem; }
        .log-card p { margin-bottom: 5px; font-size: 0.9rem; color: #555; }
        .log-card .item-type { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; color: #fff; }
        .ingredient { background-color: #0d6efd; }
        .material { background-color: #fd7e14; }
        .filter-section { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; align-items: center; transition: all 0.3s ease; }
        .filter-section form { display: flex; gap: 10px; flex-wrap: wrap; }
        .filter-section input, .filter-section select { border-radius: 8px; border: 1px solid #ddd; padding: 5px 10px; background-color: #f0f0f0; }
        .btn-dark { background-color: #000; border: none; color: #fff; font-weight: 600; }
        .btn-dark:hover { background-color: #333; }
        .chart-container { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .totals { display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 10px; }
        .total-card { background: #fff; padding: 10px 15px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); font-weight: 600; }
    </style>
</head>
<body class="p-4">
<div class="container">
    <h2 class="mb-4">Inventory Log</h2>

    <div class="mb-3">
        <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
    </div>

    <!-- Toggle Button for Filters -->
    <div class="mb-3">
        <button id="toggleFilters" class="btn btn-outline-dark">Show/Hide Filters</button>
    </div>

    <!-- Filters (initially hidden) -->
    <div class="filter-section" id="filterSection" style="display: none;">
        <a href="?type=all" class="btn btn-outline-dark filter-btn <?= $filter_type=='all'?'active':'' ?>">All</a>
        <a href="?type=ingredient" class="btn btn-outline-dark filter-btn <?= $filter_type=='ingredient'?'active':'' ?>">Ingredients</a>
        <a href="?type=material" class="btn btn-outline-dark filter-btn <?= $filter_type=='material'?'active':'' ?>">Materials</a>

        <form method="GET">
            <input type="hidden" name="type" value="<?= htmlspecialchars($filter_type) ?>">
            <input type="text" name="product" placeholder="Search Product" value="<?= htmlspecialchars($search_product) ?>">
            <input type="text" name="item" placeholder="Search Item" value="<?= htmlspecialchars($search_item) ?>">
            <input type="date" name="from" value="<?= htmlspecialchars($date_from) ?>">
            <input type="date" name="to" value="<?= htmlspecialchars($date_to) ?>">
            <select name="sort">
                <option value="created_at" <?= $sort_by=='created_at'?'selected':'' ?>>Sort by Date</option>
                <option value="quantity_used" <?= $sort_by=='quantity_used'?'selected':'' ?>>Sort by Quantity</option>
            </select>
            <button type="submit" class="btn btn-dark">Apply</button>
        </form>
    </div>

    <!-- Totals -->
    <div class="totals">
        <div class="total-card">Total Entries: <?= $total_entries ?></div>
        <div class="total-card">Total Ingredients Used: <?= number_format($total_ingredient,2) ?></div>
        <div class="total-card">Total Materials Used: <?= number_format($total_material,2) ?></div>
    </div>

    <!-- Chart -->
    <div class="chart-container" style="max-width: 500px; margin: auto;">
        <canvas id="inventoryChart" width="400" height="100"></canvas>
    </div>

    <!-- Inventory Cards -->
    <div class="card-container">
        <?php if ($total_entries > 0): ?>
            <?php foreach ($all_rows as $row): ?>
                <div class="log-card">
                    <h5><?= htmlspecialchars($row['item_name']) ?></h5>
                    <span class="item-type <?= $row['item_type'] ?>"><?= ucfirst($row['item_type']) ?></span>
                    <p><strong>Product:</strong> <?= htmlspecialchars($row['product_name']) ?></p>
                    <p><strong>Quantity Used:</strong> <?= number_format($row['quantity_used'], 2) ?></p>
                    <p><strong>Order ID:</strong> <?= $row['order_id'] ?></p>
                    <p class="text-muted" style="font-size:0.75rem;"><?= $row['created_at'] ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center w-100">No records found.</p>
        <?php endif; ?>
    </div>
</div>

<script>
const ctx = document.getElementById('inventoryChart').getContext('2d');
const inventoryChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($dates) ?>,
        datasets: [
            { label: 'Ingredients Usage', data: <?= json_encode($ingredient_data) ?>, backgroundColor: '#0d6efd' },
            { label: 'Materials Usage', data: <?= json_encode($material_data) ?>, backgroundColor: '#fd7e14' }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: { y: { beginAtZero: true } }
    }
});

// Toggle filter section with smooth animation
document.getElementById('toggleFilters').addEventListener('click', () => {
    const section = document.getElementById('filterSection');
    if (section.style.display === 'none') {
        section.style.display = 'flex';
        section.style.maxHeight = section.scrollHeight + 'px';
    } else {
        section.style.maxHeight = '0';
        setTimeout(() => { section.style.display = 'none'; }, 300);
    }
});
</script>
</body>
</html>
