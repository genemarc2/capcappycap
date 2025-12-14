<?php
include '../includes/auth.php';
include '../includes/db.php';

// MESSAGE HANDLER
$messages = [];

if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $unit = $_POST['unit'];
    $stock = $_POST['stock_quantity'];
    $threshold = $_POST['minimum_threshold'];
    $category = $_POST['category'];

    if (!empty($name) && !empty($unit)) {
        $stmt = $conn->prepare("INSERT INTO ingredients (name, unit, stock_quantity, minimum_threshold, category) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdds", $name, $unit, $stock, $threshold, $category);
        $stmt->execute();
        $stmt->close();
        $messages[] = ['type' => 'success', 'text' => 'Ingredient added successfully!'];
    } else {
        $messages[] = ['type' => 'error', 'text' => 'Please fill in all required fields.'];
    }
}

if (isset($_POST['archive'])) {
    $id = $_POST['ingredient_id'];
    $stmt = $conn->prepare("SELECT * FROM ingredients WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $ingredient = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($ingredient) {
        $stmt = $conn->prepare("INSERT INTO archived_ingredients (name, unit, stock_quantity, minimum_threshold, category, date_archived) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssdds", $ingredient['name'], $ingredient['unit'], $ingredient['stock_quantity'], $ingredient['minimum_threshold'], $ingredient['category']);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM ingredients WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $messages[] = ['type' => 'success', 'text' => 'Ingredient archived successfully!'];
    } else {
        $messages[] = ['type' => 'error', 'text' => 'Ingredient not found.'];
    }
}

if (isset($_POST['restock'])) {
    $id = $_POST['ingredient_id'];
    $amount = $_POST['add_quantity'];
    $stmt = $conn->prepare("UPDATE ingredients SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $id);
    $stmt->execute();
    $stmt->close();
    $messages[] = ['type' => 'success', 'text' => 'Stock updated successfully!'];
}

$categories = ['Core Ingredients','Dairy & Alternatives','Flavoring & Sweeteners','Food Items'];

$ingredients_by_category = [];
foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM ingredients WHERE category = ? ORDER BY name ASC");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $ingredients_by_category[$cat] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

if (isset($_POST['restock'])) {
    $id = $_POST['ingredient_id'];
    $amount = $_POST['add_quantity'];

    // Get item name
    $stmt = $conn->prepare("SELECT name FROM ingredients WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item_name = $stmt->get_result()->fetch_assoc()['name'];
    $stmt->close();

    // Update stock
    $stmt = $conn->prepare("UPDATE ingredients SET stock_quantity = stock_quantity + ? WHERE id = ?");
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

    $messages[] = ['type' => 'success', 'text' => 'Stock updated successfully!'];
}


?>

<!DOCTYPE html>
<html>
<head>
    <title>Ingredient Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fafafa; font-family: 'Segoe UI', sans-serif; }
        h2 { color: #222; font-weight: bold; }
        .category-tab { 
            cursor: pointer; 
            padding: 10px 20px; 
            border-radius: 20px; 
            background-color: #f0f0f0; 
            margin: 5px; 
            font-weight: 600; 
            transition: all 0.2s ease; 
        }
        .category-tab.active { background-color: #000; color: #fff; }
        .category-tab:hover { background-color: #ddd; transform: scale(1.05); }

        .product-card { 
            background: #fff; 
            border-radius: 12px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
            transition: all 0.3s ease; 
            padding: 15px;
            display: flex;
            flex-direction: column;
        }
        .product-card:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 6px 14px rgba(0,0,0,0.12); 
        }

        .btn-primary, .btn-success, .archive-btn, .restock-btn {
            border-radius: 8px;
            font-weight: 600;
        }

        .archive-btn { 
            font-size: 0.85rem; 
            background-color: #ff5252; 
            color: white; 
            border: none; 
            padding: 6px 10px; 
            cursor: pointer; 
            transition: background-color 0.2s ease; 
        }
        .archive-btn:hover { background-color: #e53935; }

        .restock-btn { 
            font-size: 0.85rem; 
            background-color: #000; 
            color: white; 
            border: none; 
            padding: 6px 10px; 
            cursor: pointer; 
            transition: background-color 0.2s ease; 
        }
        .restock-btn:hover { background-color: #333; }

        .form-control, .form-select { border-radius: 8px; }
        .btn-success { background-color: #000; border: none; }
        .btn-success:hover { background-color: #333; }

        #add-ingredient-form {
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.4s ease, padding 0.4s ease;
        }
        #add-ingredient-form.show {
            max-height: 500px;
            padding: 15px 0;
        }

        /* POS-style Message Box */
        #message-box {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 250px;
            border-radius: 12px;
            padding: 15px 20px;
            color: #fff;
            font-weight: 600;
            display: none;
        }
        #message-box.success { background-color: #28a745; }
        #message-box.error { background-color: #dc3545; }

        /* Confirmation Modal */
        #confirm-modal {
            position: fixed;
            top:0; left:0; width:100%; height:100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }
        #confirm-box {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            min-width: 300px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        #confirm-box button {
            min-width: 80px;
            margin: 0 10px;
            border-radius: 8px;
            font-weight: 600;
        }
        #confirm-yes { background-color: #000; color:#fff; border:none; }
        #confirm-no { background-color: #ccc; border:none; }
        #confirm-yes:hover { background-color: #333; }
    </style>
</head>
<body class="p-4">

<div id="message-box"></div>

<div id="confirm-modal">
    <div id="confirm-box">
        <p id="confirm-text">Are you sure?</p>
        <form method="POST" id="confirm-form">
            <input type="hidden" name="ingredient_id" id="confirm-ingredient-id">
            <button type="submit" name="archive" id="confirm-yes">Yes</button>
            <button type="button" id="confirm-no">No</button>
        </form>
    </div>
</div>

<div class="container mt-4">
    <h2 class="mb-4">Ingredient Management</h2>

    <div class="mb-3 d-flex gap-2">
        <a href="../dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
        <a href="archived_ingredients.php" class="btn btn-outline-secondary">View Archived Ingredients</a>
    </div>

    <div class="mb-3">
        <button class="btn btn-success" id="toggle-add-form">➕ Add Ingredient</button>
    </div>

    <form method="POST" id="add-ingredient-form" class="row g-3 bg-white rounded shadow-sm mb-4">
        <div class="col-md-2"><input type="text" name="name" class="form-control" placeholder="Ingredient Name" required></div>
        <div class="col-md-2">
            <select name="unit" class="form-select" required>
                <option disabled selected>Choose Unit</option>
                <option value="g">Grams (g)</option>
                <option value="kg">Kilograms (kg)</option>
                <option value="ml">Milliliters (ml)</option>
                <option value="L">Liters (L)</option>
                <option value="pcs">Pieces (pcs)</option>
                <option value="pack">Pack</option>
                <option value="box">Box</option>
            </select>
        </div>
        <div class="col-md-2"><input type="number" step="0.01" name="stock_quantity" class="form-control" placeholder="Initial Qty" required></div>
        <div class="col-md-2"><input type="number" step="0.01" name="minimum_threshold" class="form-control" placeholder="Min Threshold" required></div>
        <div class="col-md-2">
            <select name="category" class="form-select" required>
                <option disabled selected>Choose Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>"><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" name="add" class="btn btn-success w-100">➕ Add</button></div>
    </form>

    <div class="d-flex flex-wrap mb-3">
        <?php foreach ($categories as $index => $cat): ?>
            <div class="category-tab <?= $index === 0 ? 'active' : '' ?>" onclick="showCategory('<?= $cat ?>')"><?= $cat ?></div>
        <?php endforeach; ?>
    </div>

    <?php foreach ($categories as $index => $cat): ?>
        <div class="row g-3 category-section" id="cat-<?= $cat ?>" style="<?= $index !== 0 ? 'display:none;' : '' ?>">
            <?php if (!empty($ingredients_by_category[$cat])): ?>
                <?php foreach ($ingredients_by_category[$cat] as $row): ?>
                    <div class="col-md-3">
                        <div class="product-card">
                            <h6><?= htmlspecialchars($row['name']) ?></h6>
                            <p class="text-muted mb-1">Unit: <?= htmlspecialchars($row['unit']) ?></p>
                            <p class="text-muted mb-1">Stock: <?= number_format($row['stock_quantity'], 2) ?></p>
                            <p class="text-muted mb-2">Threshold: <?= number_format($row['minimum_threshold'], 2) ?></p>
                            <p>
                                <?php if ($row['stock_quantity'] <= $row['minimum_threshold']): ?>
                                    <span class="badge bg-danger">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-success">OK</span>
                                <?php endif; ?>
                            </p>

                            <button class="archive-btn" onclick="confirmArchive(<?= $row['id'] ?>)">Archive</button>

                            <button type="button" class="restock-btn" onclick="document.getElementById('restock-form-<?= $row['id'] ?>').style.display='block'">Restock</button>
                            <form method="POST" id="restock-form-<?= $row['id'] ?>" style="display:none;" class="mt-2">
                                <input type="hidden" name="ingredient_id" value="<?= $row['id'] ?>">
                                <input type="number" name="add_quantity" step="0.01" class="form-control mb-1" placeholder="Add Qty" required>
                                <button type="submit" name="restock" class="btn btn-sm btn-success w-100">Update</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No ingredients in this category.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
function showCategory(cat) {
    document.querySelectorAll('.category-section').forEach(sec => sec.style.display = 'none');
    document.getElementById('cat-' + cat).style.display = 'flex';
    document.querySelectorAll('.category-tab').forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
}

const toggleBtn = document.getElementById('toggle-add-form');
const addForm = document.getElementById('add-ingredient-form');
toggleBtn.addEventListener('click', function() {
    addForm.classList.toggle('show');
    toggleBtn.textContent = addForm.classList.contains('show') ? '➖ Hide Form' : '➕ Add Ingredient';
});

// POS-style message
function showMessage(type, text) {
    const box = document.getElementById('message-box');
    box.className = type;
    box.textContent = text;
    box.style.display = 'block';
    setTimeout(() => { box.style.display = 'none'; }, 3000);
}

// Display server messages
<?php foreach ($messages as $msg): ?>
showMessage('<?= $msg['type'] ?>', '<?= $msg['text'] ?>');
<?php endforeach; ?>

// Archive confirmation modal
function confirmArchive(id) {
    document.getElementById('confirm-ingredient-id').value = id;
    document.getElementById('confirm-modal').style.display = 'flex';
}

document.getElementById('confirm-no').addEventListener('click', function() {
    document.getElementById('confirm-modal').style.display = 'none';
});
</script>

</body>
</html>
