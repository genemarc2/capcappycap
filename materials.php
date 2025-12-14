<?php
include '../includes/auth.php';
include '../includes/db.php';

// ADD MATERIAL
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $stock = $_POST['stock_quantity'];
    $threshold = $_POST['minimum_threshold'];

    if (!empty($name) && !empty($category)) {
        $stmt = $conn->prepare("INSERT INTO materials (name, category, stock_quantity, minimum_threshold) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssdd", $name, $category, $stock, $threshold);
        $stmt->execute();
        $stmt->close();
    }
}

// ARCHIVE MATERIAL
if (isset($_POST['archive'])) {
    $id = $_POST['material_id'];
    $stmt = $conn->prepare("SELECT * FROM materials WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $material = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($material) {
        $stmt = $conn->prepare("INSERT INTO archived_materials (name, category, stock_quantity, minimum_threshold, date_archived) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssdd", $material['name'], $material['category'], $material['stock_quantity'], $material['minimum_threshold']);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

// RESTOCK MATERIAL
if (isset($_POST['restock'])) {
    $id = $_POST['material_id'];
    $amount = $_POST['add_quantity'];
    $stmt = $conn->prepare("UPDATE materials SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $id);
    $stmt->execute();
    $stmt->close();
}

// MATERIAL CATEGORIES
$categories = [
    'Cups & Lids',
    'Drink Accessories',
    'Takeout Food Packaging'
];

// FETCH MATERIALS BY CATEGORY
$materials_by_category = [];
foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM materials WHERE category = ? ORDER BY name ASC");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $materials_by_category[$cat] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

if (isset($_POST['restock'])) {
    $id = $_POST['material_id'];
    $amount = $_POST['add_quantity'];

    // Get item name
    $stmt = $conn->prepare("SELECT name FROM materials WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item_name = $stmt->get_result()->fetch_assoc()['name'];
    $stmt->close();

    // Update stock
    $stmt = $conn->prepare("UPDATE materials SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $id);
    $stmt->execute();
    $stmt->close();

    // Resolve notification for this item
    $stmt2 = $conn->prepare("
        UPDATE notifications 
        SET status = 'resolved',
            message = CONCAT(item_name, ' stock updated')
        WHERE item_name = ? AND status = 'active'
    ");
    $stmt2->bind_param("s", $item_name);
    $stmt2->execute();
    $stmt2->close();
}


?>
<!DOCTYPE html>
<html>
<head>
    <title>Material Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fafafa; font-family: 'Segoe UI', sans-serif; }
        h2 { color: #222; font-weight: bold; }

        .category-tab { 
            cursor: pointer; padding: 10px 20px; border-radius: 20px; 
            background-color: #f0f0f0; margin: 5px; font-weight: 600; transition: all 0.2s ease; 
        }
        .category-tab.active { background-color: #000; color: #fff; }
        .category-tab:hover { background-color: #ddd; transform: scale(1.05); }

        .product-card { 
            background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
            transition: all 0.3s ease; padding: 15px; display: flex; flex-direction: column;
        }
        .product-card:hover { transform: translateY(-3px); box-shadow: 0 6px 14px rgba(0,0,0,0.12); }

        .archive-btn, .restock-btn, .btn-success { border-radius: 8px; font-weight: 600; }
        .archive-btn { font-size: 0.85rem; background-color: #ff5252; color: white; border: none; padding: 6px 10px; cursor: pointer; transition: background-color 0.2s ease; }
        .archive-btn:hover { background-color: #e53935; }
        .restock-btn { font-size: 0.85rem; background-color: #000; color: white; border: none; padding: 6px 10px; cursor: pointer; transition: background-color 0.2s ease; }
        .restock-btn:hover { background-color: #333; }
        .form-control, .form-select { border-radius: 8px; }
        .btn-success { background-color: #000; border: none; }
        .btn-success:hover { background-color: #333; }

        /* Slide Toggle Animations */
        #add-material-form, .restock-form { overflow: hidden; max-height: 0; transition: max-height 0.4s ease, padding 0.4s ease; }
        #add-material-form.show, .restock-form.show { max-height: 500px; padding: 15px 0; }

        /* Archive Modal Styles */
        .modal-overlay {
            position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5);
            display: none; justify-content: center; align-items: center; z-index: 10000; opacity: 0; transition: opacity 0.3s ease;
        }
        .modal-overlay.show { display: flex; opacity: 1; }
        .modal-box { background: #fff; padding: 25px; border-radius: 12px; text-align: center; min-width: 300px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); transform: scale(0.8); transition: transform 0.3s ease; }
        .modal-overlay.show .modal-box { transform: scale(1); }
        .modal-box button { min-width: 80px; margin: 10px 5px 0 5px; border-radius: 8px; font-weight: 600; }
        .btn-yes { background-color: #000; color:#fff; border:none; }
        .btn-no { background-color: #ccc; border:none; }
        .btn-yes:hover { background-color: #333; }
    </style>
</head>
<body class="p-4">

<div class="container mt-4">
    <h2 class="mb-4">Material Management</h2>

    <div class="mb-3 d-flex gap-2">
        <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
        <a href="archived_materials.php" class="btn btn-outline-secondary">View Archived Materials</a>
    </div>

    <!-- Toggle Add Material Form -->
    <div class="mb-3">
        <button class="btn btn-success" id="toggle-add-form">➕ Add Material</button>
    </div>

    <!-- Add Material Form -->
    <form method="POST" id="add-material-form" class="row g-3 bg-white rounded shadow-sm mb-4">
        <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Material Name" required></div>
        <div class="col-md-3">
            <select name="category" class="form-select" required>
                <option disabled selected>Choose Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>"><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><input type="number" step="0.01" name="stock_quantity" class="form-control" placeholder="Initial Qty" required></div>
        <div class="col-md-2"><input type="number" step="0.01" name="minimum_threshold" class="form-control" placeholder="Min Threshold" required></div>
        <div class="col-md-2"><button type="submit" name="add" class="btn btn-success w-100">➕ Add</button></div>
    </form>

    <!-- Category Tabs -->
    <div class="d-flex flex-wrap mb-3">
        <?php foreach ($categories as $index => $cat): ?>
            <div class="category-tab <?= $index === 0 ? 'active' : '' ?>" onclick="showCategory('<?= $cat ?>')"><?= $cat ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Material Cards -->
    <?php foreach ($categories as $index => $cat): ?>
        <div class="row g-3 category-section" id="cat-<?= $cat ?>" style="<?= $index !== 0 ? 'display:none;' : '' ?>">
            <?php if (!empty($materials_by_category[$cat])): ?>
                <?php foreach ($materials_by_category[$cat] as $row): ?>
                    <div class="col-md-3">
                        <div class="product-card">
                            <h6><?= htmlspecialchars($row['name']) ?></h6>
                            <p class="text-muted mb-2">Stock: <?= number_format($row['stock_quantity'], 2) ?></p>
                            <p class="text-muted mb-2">Threshold: <?= number_format($row['minimum_threshold'], 2) ?></p>
                            <p>
                                <?php if ($row['stock_quantity'] <= $row['minimum_threshold']): ?>
                                    <span class="badge bg-danger">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-success">OK</span>
                                <?php endif; ?>
                            </p>

                            <!-- Archive -->
                            <button type="button" class="archive-btn" onclick="openArchiveModal('<?= $row['id'] ?>')">Archive</button>

                            <!-- Restock -->
                            <button type="button" class="restock-btn" onclick="toggleRestockForm('<?= $row['id'] ?>')">Restock</button>
                            <form method="POST" id="restock-form-<?= $row['id'] ?>" class="mt-2 restock-form">
                                <input type="hidden" name="material_id" value="<?= $row['id'] ?>">
                                <input type="number" name="add_quantity" step="0.01" class="form-control mb-1" placeholder="Add Qty" required>
                                <button type="submit" name="restock" class="btn btn-sm btn-success w-100">Update</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No materials in this category.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<!-- Archive Modal -->
<div id="archive-material-modal" class="modal-overlay">
    <div class="modal-box">
        <p>Are you sure you want to archive this material?</p>
        <form method="POST" id="archive-material-form">
            <input type="hidden" name="material_id" id="archive-material-id">
            <button type="submit" name="archive" class="btn-yes">Yes</button>
            <button type="button" class="btn-no" onclick="closeArchiveModal()">No</button>
        </form>
    </div>
</div>

<script>
function showCategory(cat) {
    document.querySelectorAll('.category-section').forEach(sec => sec.style.display = 'none');
    document.getElementById('cat-' + cat).style.display = 'flex';
    document.querySelectorAll('.category-tab').forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
}

// Toggle Add Material Form
const toggleAddBtn = document.getElementById('toggle-add-form');
const addForm = document.getElementById('add-material-form');
toggleAddBtn.addEventListener('click', function() {
    addForm.classList.toggle('show');
    toggleAddBtn.textContent = addForm.classList.contains('show') ? '➖ Hide Form' : '➕ Add Material';
});

// Toggle Restock Form
function toggleRestockForm(id) {
    const form = document.getElementById('restock-form-' + id);
    form.classList.toggle('show');
}

// Archive Modal
function openArchiveModal(id) {
    document.getElementById('archive-material-id').value = id;
    const modal = document.getElementById('archive-material-modal');
    modal.classList.add('show');
}
function closeArchiveModal() {
    const modal = document.getElementById('archive-material-modal');
    modal.classList.remove('show');
    setTimeout(() => { modal.style.display='none'; }, 300);
}
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('transitionend', () => {
        if (!modal.classList.contains('show')) modal.style.display = 'none';
    });
});
</script>

</body>
</html>
