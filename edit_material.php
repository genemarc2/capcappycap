<?php
include '../includes/auth.php';
include '../includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: materials.php");
    exit;
}

$id = $_GET['id'];

// Fetch the material by ID
$stmt = $conn->prepare("SELECT * FROM materials WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$material = $result->fetch_assoc();
$stmt->close();

if (!$material) {
    echo "Material not found.";
    exit;
}

// Handle form submission
if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $stock_quantity = $_POST['stock_quantity'];
    $threshold = $_POST['minimum_threshold'];

    $stmt = $conn->prepare("UPDATE materials SET name=?, stock_quantity=?, minimum_threshold=? WHERE id=?");
    $stmt->bind_param("sddi", $name, $stock_quantity, $threshold, $id);
    $stmt->execute();
    $stmt->close();

    // Redirect back to materials page
    header("Location: materials.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Material</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Material: <?= htmlspecialchars($material['name']) ?></h2>
        <form method="POST" class="mt-4 border p-4 bg-light rounded">
            <div class="mb-3">
                <label>Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($material['name']) ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Stock Quantity</label>
                <input type="number" step="0.01" name="stock_quantity" value="<?= $material['stock_quantity'] ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Minimum Threshold</label>
                <input type="number" step="0.01" name="minimum_threshold" value="<?= $material['minimum_threshold'] ?>" class="form-control" required>
            </div>
            <button name="update" class="btn btn-success">💾 Save Changes</button>
            <a href="materials.php" class="btn btn-secondary">← Back</a>
        </form>
    </div>
</body>
</html>