<?php
include '../includes/auth.php';
include '../includes/db.php';

$product_category = '';

// Minimum stock threshold for Cakes & Pastries
define('MIN_STOCK_THRESHOLD', 5);

// Fetch all ingredients and materials for dropdowns
$all_ingredients = $conn->query("SELECT * FROM ingredients ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
$all_materials = $conn->query("SELECT * FROM materials ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);

// ADD PRODUCT
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];

    if (!empty($name) && !empty($category) && !empty($price)) {
        $stmt = $conn->prepare("INSERT INTO products (name, category, price) VALUES (?, ?, ?)");
        $stmt->bind_param("ssd", $name, $category, $price);
        $stmt->execute();
        $stmt->close();
    }
}

// ARCHIVE PRODUCT
if (isset($_POST['archive'])) {
    $id = $_POST['product_id'];

    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product) {
        $stmt = $conn->prepare("
            INSERT INTO archived_products (name, category, price, date_archived)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssd", $product['name'], $product['category'], $product['price']);
        $stmt->execute();
        $stmt->close();

        $conn->query("DELETE FROM product_ingredients WHERE product_id = $id");
        $conn->query("DELETE FROM product_materials WHERE product_id = $id");
        $conn->query("DELETE FROM inventory_log      WHERE product_id = $id");
        $conn->query("DELETE FROM order_items        WHERE product_id = $id");

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

// DELETE ingredient
if (isset($_POST['delete_ingredient'])) {
    $pi_id = $_POST['delete_ingredient'];
    $stmt = $conn->prepare("DELETE FROM product_ingredients WHERE id = ?");
    $stmt->bind_param("i", $pi_id);
    $stmt->execute();
    $stmt->close();
}

// DELETE material
if (isset($_POST['delete_material'])) {
    $pm_id = $_POST['delete_material'];
    $stmt = $conn->prepare("DELETE FROM product_materials WHERE id = ?");
    $stmt->bind_param("i", $pm_id);
    $stmt->execute();
    $stmt->close();
}

// MANAGE PRODUCT (Update Price / Stock Quantity / Ingredients / Materials / Minimum Threshold)
if (isset($_POST['update_manage'])) {
    $id = $_POST['product_id'];

    $stmt = $conn->prepare("SELECT category FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $category_result = $stmt->get_result()->fetch_assoc();
    $product_category = $category_result['category'] ?? '';
    $stmt->close();

    // Update price
    if (!empty($_POST['new_price']) && is_numeric($_POST['new_price'])) {
        $new_price = $_POST['new_price'];
        $stmt = $conn->prepare("UPDATE products SET price = ? WHERE id = ?");
        $stmt->bind_param("di", $new_price, $id);
        $stmt->execute();
        $stmt->close();
    }

    // Cakes & Pastries: stock_quantity + minimum threshold
    if ($product_category == 'Cakes & Pastries') {
        if(isset($_POST['new_stock']) && is_numeric($_POST['new_stock'])) {
            $new_stock = $_POST['new_stock'];
            $stmt = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
            $stmt->bind_param("ii", $new_stock, $id);
            $stmt->execute();
            $stmt->close();
        }
        if(isset($_POST['new_min_threshold']) && is_numeric($_POST['new_min_threshold'])) {
            $new_min_threshold = $_POST['new_min_threshold'];
            $stmt = $conn->prepare("UPDATE products SET minimum_threshold = ? WHERE id = ?");
            $stmt->bind_param("ii", $new_min_threshold, $id);
            $stmt->execute();
            $stmt->close();
        }
    } else {
        // Update existing ingredients
        if (!empty($_POST['ingredients'])) {
            foreach ($_POST['ingredients'] as $pi_id => $data) {
                $qty = $data['quantity'];
                $ing_id = $data['ingredient_id'];
                if (!empty($qty) && !empty($ing_id)) {
                    $stmt = $conn->prepare("UPDATE product_ingredients SET ingredient_id = ?, quantity = ? WHERE id = ?");
                    $stmt->bind_param("idi", $ing_id, $qty, $pi_id);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        // Add new ingredients
        if (!empty($_POST['new_ingredients'][$id]) && !empty($_POST['new_ingredient_quantities'][$id])) {
            $ing_ids = $_POST['new_ingredients'][$id];
            $ing_qtys = $_POST['new_ingredient_quantities'][$id];
            foreach ($ing_ids as $index => $ing_id) {
                $qty = $ing_qtys[$index];
                if (!empty($ing_id) && !empty($qty)) {
                    $stmt = $conn->prepare("INSERT INTO product_ingredients (product_id, ingredient_id, quantity) VALUES (?, ?, ?)");
                    $stmt->bind_param("iid", $id, $ing_id, $qty);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        // Update existing materials
        if (!empty($_POST['materials'])) {
            foreach ($_POST['materials'] as $pm_id => $data) {
                $qty = $data['quantity'];
                $mat_id = $data['material_id'];
                if (!empty($qty) && !empty($mat_id)) {
                    $stmt = $conn->prepare("UPDATE product_materials SET material_id = ?, quantity = ? WHERE id = ?");
                    $stmt->bind_param("idi", $mat_id, $qty, $pm_id);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        // Add new materials
        if (!empty($_POST['new_materials'][$id]) && !empty($_POST['new_material_quantities'][$id])) {
            $mat_ids = $_POST['new_materials'][$id];
            $mat_qtys = $_POST['new_material_quantities'][$id];
            foreach ($mat_ids as $index => $mat_id) {
                $qty = $mat_qtys[$index];
                if (!empty($mat_id) && !empty($qty)) {
                    $stmt = $conn->prepare("INSERT INTO product_materials (product_id, material_id, quantity) VALUES (?, ?, ?)");
                    $stmt->bind_param("iid", $id, $mat_id, $qty);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }
    }
}

// Categories list
$categories = [
    'Coffee','Hot & Cold Coffee Based','Matcha Series','Non-Coffee','Iced Blended','Refreshers','Cakes & Pastries','Starters'
];

// Fetch products by category
$products_by_category = [];
foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY name ASC");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $products_by_category[$cat] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Cakes & Pastries: stock_quantity + minimum threshold
if ($product_category == 'Cakes & Pastries') {
    if(isset($_POST['new_stock']) && is_numeric($_POST['new_stock'])) {
        $new_stock = $_POST['new_stock'];

        // Get product name
        $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $item_name = $stmt->get_result()->fetch_assoc()['name'];
        $stmt->close();

        // Update stock
        $stmt = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_stock, $id);
        $stmt->execute();
        $stmt->close();

        // Resolve notification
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

    if(isset($_POST['new_min_threshold']) && is_numeric($_POST['new_min_threshold'])) {
        $new_min_threshold = $_POST['new_min_threshold'];
        $stmt = $conn->prepare("UPDATE products SET minimum_threshold = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_min_threshold, $id);
        $stmt->execute();
        $stmt->close();
    }
}


?>

<!DOCTYPE html>
<html>
<head>
    <title>Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fafafa; font-family: 'Segoe UI', sans-serif; }
        h2 { color: #222; font-weight: bold; }
        .category-tab { cursor: pointer; padding: 10px 20px; border-radius: 20px; background-color: #f0f0f0; margin: 5px; font-weight: 600; transition: all 0.2s ease; }
        .category-tab.active { background-color: #000; color: #fff; }
        .category-tab:hover { background-color: #ddd; transform: scale(1.05); }
        .flip-card { perspective: 1000px; }
        .flip-card-inner { position: relative; width: 100%; height: 280px; text-align: center; transition: transform 0.6s; transform-style: preserve-3d; }
        .flip-card.flipped .flip-card-inner { transform: rotateY(180deg); }
        .flip-card-front, .flip-card-back { position: absolute; width: 100%; height: 100%; backface-visibility: hidden; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 15px; overflow-y: auto; }
        .flip-card-back { transform: rotateY(180deg); background-color: #fdfdfd; }
        .btn-success { background-color: #000; border: none; font-weight: 600; }
        .btn-success:hover { background-color: #333; }
        .btn-danger, .btn-warning, .btn-info, .btn-primary, .btn-secondary { border-radius: 8px; font-weight: 500; transition: all 0.2s ease; }
        .btn-danger:hover { background-color: #e53935; }
        .btn-warning:hover { background-color: #ffb74d; }
        .btn-info:hover { background-color: #0288d1; }
        .btn-primary:hover { background-color: #1976d2; }
        .btn-secondary:hover { background-color: #757575; }
        .form-control, .form-select { border-radius: 8px; }
        .low-stock { color: #e53935; font-weight: bold; }
    </style>
</head>
<body class="p-4">

<div class="container mt-4">
    <h2 class="mb-4">Product Management</h2>
    <div class="mb-3">
        <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
        <a href="archived_products.php" class="btn btn-outline-secondary">View Archived Products</a>
    </div>

    <!-- Toggle Add Product Form -->
<div class="mb-3">
    <button class="btn btn-success" type="button" onclick="toggleAddProductForm()">+ Add Product</button>
</div>

<!-- Collapsible Add Product Form -->
<div id="add-product-form" class="collapse-form">
    <form method="POST" class="row g-3 p-3 bg-white rounded shadow-sm mb-4">
        <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Product Name" required></div>
        <div class="col-md-3">
            <select name="category" class="form-select" required>
                <option disabled selected>Choose Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>"><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><input type="number" name="price" step="0.01" class="form-control" placeholder="Price (₱)" required></div>
        <div class="col-md-2"><button type="submit" name="add" class="btn btn-success w-100">Add</button></div>
    </form>
</div>

<style>
/* Smooth collapse animation */
.collapse-form {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease, padding 0.4s ease, margin 0.4s ease;
}
.collapse-form.show {
    max-height: 1000px; /* big enough to fit form */
    padding-top: 1rem;
    padding-bottom: 1rem;
    margin-bottom: 1rem;
}
</style>

<script>
function toggleAddProductForm() {
    const form = document.getElementById('add-product-form');
    form.classList.toggle('show');
}
</script>


    <!-- Category Tabs -->
    <div class="d-flex flex-wrap mb-3">
        <?php foreach ($categories as $index => $cat): ?>
            <div class="category-tab <?= $index === 0 ? 'active' : '' ?>" onclick="showCategory('<?= $cat ?>', event)"><?= $cat ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Product Cards -->
    <?php foreach ($categories as $index => $cat): ?>
        <div class="row g-3 category-section" id="cat-<?= $cat ?>" style="<?= $index !== 0 ? 'display:none;' : '' ?>">
            <?php if (!empty($products_by_category[$cat])): ?>
                <?php foreach ($products_by_category[$cat] as $row): ?>
                    <div class="col-md-3 col-sm-6">
                        <div class="flip-card" id="card-<?= $row['id'] ?>">
                            <div class="flip-card-inner">
                                <div class="flip-card-front p-2">
                                    <div id="product-view-<?= $row['id'] ?>">
                                        <h6><?= htmlspecialchars($row['name']) ?></h6>
                                        <p class="text-muted mb-2">₱<?= number_format($row['price'], 2) ?></p>

                                        <?php if($row['category'] == 'Cakes & Pastries'): 
                                            $stock = $row['stock_quantity'] ?? 0;
                                            $min_thresh = $row['minimum_threshold'] ?? MIN_STOCK_THRESHOLD;
                                            if($stock <= $min_thresh): ?>
                                                <p class="low-stock">⚠ Low Stock: <?= $stock ?> pcs</p>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                            <button type="submit" name="archive" class="btn btn-danger btn-sm">Archive</button>
                                        </form>
                                        <button type="button" class="btn btn-warning btn-sm" onclick="openManage(<?= $row['id'] ?>)">Manage</button>
                                        <button type="button" class="btn btn-info btn-sm" onclick="flipCard(<?= $row['id'] ?>)">Flip</button>
                                    </div>

                                    <!-- Manage Form -->
                                    <form method="POST" id="manage-form-<?= $row['id'] ?>" style="display:none; text-align:left;">
                                        <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                        <label class="form-label">Update Price (₱)</label>
                                        <input type="number" name="new_price" step="0.01" class="form-control mb-2" value="<?= $row['price'] ?>">

                                        <?php if($row['category'] == 'Cakes & Pastries'): ?>
                                            <label class="form-label">Update Stock</label>
                                            <input type="number" name="new_stock" step="1" class="form-control mb-2" value="<?= $row['stock_quantity'] ?? 0 ?>">
                                            <label class="form-label">Minimum Threshold</label>
                                            <input type="number" name="new_min_threshold" step="1" class="form-control mb-2" value="<?= $row['minimum_threshold'] ?? MIN_STOCK_THRESHOLD ?>">
                                        <?php else: ?>
                                            <!-- Ingredients -->
                                            <label class="form-label">Ingredients</label>
                                            <div>
                                                <?php
                                                $assigned_ing = $conn->prepare("SELECT pi.id, i.id AS ing_id, i.name, pi.quantity FROM product_ingredients pi JOIN ingredients i ON pi.ingredient_id=i.id WHERE pi.product_id=?");
                                                $assigned_ing->bind_param("i", $row['id']);
                                                $assigned_ing->execute();
                                                $result_ing = $assigned_ing->get_result();
                                                if ($result_ing->num_rows > 0) {
                                                    while ($a = $result_ing->fetch_assoc()) {
                                                        ?>
                                                        <div class="input-group mb-2">
                                                            <select name="ingredients[<?= $a['id'] ?>][ingredient_id]" class="form-select">
                                                                <?php foreach($all_ingredients as $ing): ?>
                                                                    <option value="<?= $ing['id'] ?>" <?= $ing['id']==$a['ing_id']?'selected':'' ?>><?= htmlspecialchars($ing['name']) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <input type="text" name="ingredients[<?= $a['id'] ?>][quantity]" class="form-control" value="<?= htmlspecialchars($a['quantity']) ?>">
                                                            <button type="submit" name="delete_ingredient" value="<?= $a['id'] ?>" class="btn btn-danger">❌</button>
                                                        </div>
                                                        <?php
                                                    }
                                                } else { echo "<p class='text-muted small'>No ingredients yet.</p>"; }
                                                $assigned_ing->close();
                                                ?>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-success mb-2" onclick="addIngredientRow(<?= $row['id'] ?>)">+ Add Ingredient</button>
                                            <div id="new-ingredients-<?= $row['id'] ?>"></div>

                                            <!-- Materials -->
                                            <label class="form-label">Materials</label>
                                            <div>
                                                <?php
                                                $assigned_mat = $conn->prepare("SELECT pm.id, m.id AS mat_id, m.name, pm.quantity FROM product_materials pm JOIN materials m ON pm.material_id=m.id WHERE pm.product_id=?");
                                                $assigned_mat->bind_param("i", $row['id']);
                                                $assigned_mat->execute();
                                                $result_mat = $assigned_mat->get_result();
                                                if ($result_mat->num_rows > 0) {
                                                    while ($m = $result_mat->fetch_assoc()) {
                                                        ?>
                                                        <div class="input-group mb-2">
                                                            <select name="materials[<?= $m['id'] ?>][material_id]" class="form-select">
                                                                <?php foreach($all_materials as $mat): ?>
                                                                    <option value="<?= $mat['id'] ?>" <?= $mat['id']==$m['mat_id']?'selected':'' ?>><?= htmlspecialchars($mat['name']) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <input type="text" name="materials[<?= $m['id'] ?>][quantity]" class="form-control" value="<?= htmlspecialchars($m['quantity']) ?>">
                                                            <button type="submit" name="delete_material" value="<?= $m['id'] ?>" class="btn btn-danger">❌</button>
                                                        </div>
                                                        <?php
                                                    }
                                                } else { echo "<p class='text-muted small'>No materials yet.</p>"; }
                                                $assigned_mat->close();
                                                ?>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-success mb-2" onclick="addMaterialRow(<?= $row['id'] ?>)">+ Add Material</button>
                                            <div id="new-materials-<?= $row['id'] ?>"></div>
                                        <?php endif; ?>

                                        <div class="d-flex gap-2 mt-2">
                                            <button type="submit" name="update_manage" class="btn btn-sm btn-primary w-100">Save Changes</button>
                                            <button type="button" class="btn btn-sm btn-secondary w-100" onclick="closeManage(<?= $row['id'] ?>)">Cancel</button>
                                        </div>
                                    </form>
                                </div>

                                <div class="flip-card-back text-start">
                                    <?php if($row['category'] == 'Cakes & Pastries'): ?>
                                        <h6>Stock</h6>
                                        <p><?= $row['stock_quantity'] ?? 0 ?> pcs</p>
                                        <p>Minimum Threshold: <?= $row['minimum_threshold'] ?? MIN_STOCK_THRESHOLD ?> pcs</p>
                                    <?php else: ?>
                                        <h6>Ingredients</h6>
                                        <ul class="small">
                                            <?php
                                            $q = $conn->prepare("SELECT i.name, pi.quantity FROM product_ingredients pi JOIN ingredients i ON pi.ingredient_id=i.id WHERE pi.product_id=?");
                                            $q->bind_param("i", $row['id']);
                                            $q->execute();
                                            $r = $q->get_result();
                                            if ($r->num_rows > 0) {
                                                while ($i = $r->fetch_assoc()) {
                                                    echo "<li>" . htmlspecialchars($i['name']) . " - " . htmlspecialchars($i['quantity']) . "</li>";
                                                }
                                            } else { echo "<li class='text-muted'>No ingredients</li>"; }
                                            $q->close();
                                            ?>
                                        </ul>
                                        <h6>Materials</h6>
                                        <ul class="small">
                                            <?php
                                            $q2 = $conn->prepare("SELECT m.name, pm.quantity FROM product_materials pm JOIN materials m ON pm.material_id=m.id WHERE pm.product_id=?");
                                            $q2->bind_param("i", $row['id']);
                                            $q2->execute();
                                            $r2 = $q2->get_result();
                                            if ($r2->num_rows > 0) {
                                                while ($m = $r2->fetch_assoc()) {
                                                    echo "<li>" . htmlspecialchars($m['name']) . " - " . htmlspecialchars($m['quantity']) . "</li>";
                                                }
                                            } else { echo "<li class='text-muted'>No materials</li>"; }
                                            $q2->close();
                                            ?>
                                        </ul>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-info btn-sm mt-2" onclick="flipCard(<?= $row['id'] ?>)">Flip Back</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12"><p class="text-muted">No products in this category.</p></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
function showCategory(cat, e) {
    document.querySelectorAll('.category-section').forEach(s => s.style.display='none');
    document.getElementById('cat-'+cat).style.display='flex';
    document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
    e.currentTarget.classList.add('active');
}

function openManage(id) {
    document.getElementById('manage-form-'+id).style.display='block';
}

function closeManage(id) {
    document.getElementById('manage-form-'+id).style.display='none';
}

function flipCard(id) {
    document.getElementById('card-'+id).classList.toggle('flipped');
}

function addIngredientRow(id) {
    let div = document.getElementById('new-ingredients-'+id);
    let html = `<div class="input-group mb-2">
                    <select name="new_ingredients[${id}][]" class="form-select">
                        <?php foreach($all_ingredients as $ing): ?>
                        <option value="<?= $ing['id'] ?>"><?= htmlspecialchars($ing['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="new_ingredient_quantities[${id}][]" class="form-control" placeholder="Quantity">
                </div>`;
    div.insertAdjacentHTML('beforeend', html);
}

function addMaterialRow(id) {
    let div = document.getElementById('new-materials-'+id);
    let html = `<div class="input-group mb-2">
                    <select name="new_materials[${id}][]" class="form-select">
                        <?php foreach($all_materials as $mat): ?>
                        <option value="<?= $mat['id'] ?>"><?= htmlspecialchars($mat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="new_material_quantities[${id}][]" class="form-control" placeholder="Quantity">
                </div>`;
    div.insertAdjacentHTML('beforeend', html);
}
</script>
</body>
</html>
