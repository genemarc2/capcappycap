<?php
include '../includes/auth.php';
include '../includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: ingredients.php");
    exit;
}

$id = $_GET['id'];

// Fetch the ingredient by ID
$stmt = $conn->prepare("SELECT * FROM ingredients WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$ingredient = $result->fetch_assoc();
$stmt->close();

if (!$ingredient) {
    echo "Ingredient not found.";
    exit;
}

// Handle form submission
if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $unit = $_POST['unit'];
    $stock_quantity = $_POST['stock_quantity'];
    $threshold = $_POST['minimum_threshold'];

    $stmt = $conn->prepare("UPDATE ingredients SET name=?, unit=?, stock_quantity=?, minimum_threshold=? WHERE id=?");
    $stmt->bind_param("ssddi", $name, $unit, $stock_quantity, $threshold, $id);
    $stmt->execute();
    $stmt->close();

    // Redirect back to ingredients page
    header("Location: ingredients.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Ingredient</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Ingredient: <?= htmlspecialchars($ingredient['name']) ?></h2>
        <form method="POST" class="mt-4 border p-4 bg-light rounded">
            <div class="mb-3">
                <label>Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($ingredient['name']) ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Unit</label>
                <input type="text" name="unit" value="<?= htmlspecialchars($ingredient['unit']) ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Stock Quantity</label>
                <input type="number" step="0.01" name="stock_quantity" value="<?= $ingredient['stock_quantity'] ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Minimum Threshold</label>
                <input type="number" step="0.01" name="minimum_threshold" value="<?= $ingredient['minimum_threshold'] ?>" class="form-control" required>
            </div>
            <button name="update" class="btn btn-success">💾 Save Changes</button>
            <a href="ingredients.php" class="btn btn-secondary">← Back</a>
        </form>
    </div>
</body>
</html>