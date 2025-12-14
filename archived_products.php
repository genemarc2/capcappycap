<?php
include '../includes/auth.php';
include '../includes/db.php';

// RESTORE PRODUCT
if (isset($_POST['restore'])) {
    $id = $_POST['product_id'];

    // Copy back to products
    $stmt = $conn->prepare("INSERT INTO products (name, category, price)
                            SELECT name, category, price 
                            FROM archived_products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Delete from archive
    $stmt = $conn->prepare("DELETE FROM archived_products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// Fetch archived
$result = $conn->query("SELECT * FROM archived_products ORDER BY date_archived DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Archived Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f5f5; color: #222; }
        .card { border-radius: 12px; background-color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); padding: 15px; }
        .btn-restore { background-color: #5d4037; color: #fff; border: none; }
        .btn-restore:hover { background-color: #d7ccc8; color: #222; }
        .btn-back { background-color: #5d4037; color: #fff; border: none; margin-bottom: 15px; }
        .btn-back:hover { background-color: #d7ccc8; color: #222; }
    </style>
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4">Archived Products</h2>
    <a href="products.php" class="btn btn-back">← Back to Products</a>

    <?php if ($result->num_rows == 0): ?>
        <div class="alert alert-info mt-4">No archived products found.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-3">
                    <div class="card h-100">
                        <h6 class="mb-2"><?= htmlspecialchars($row['name']) ?></h6>
                        <p class="text-muted mb-1">Category: <strong><?= htmlspecialchars($row['category']) ?></strong></p>
                        <p class="text-muted mb-1">Price: ₱<?= number_format($row['price'], 2) ?></p>
                        <p class="text-muted"><small>Archived: <?= date("M d, Y h:i A", strtotime($row['date_archived'])) ?></small></p>
                        <button class="btn btn-restore w-100" onclick="confirmRestore(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['name'])) ?>')">Restore</button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Restore Confirmation Modal -->
<div class="modal fade" id="restoreModal" tabindex="-1" aria-labelledby="restoreModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="restoreModalLabel">Confirm Restore</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to restore <strong id="restoreProductName"></strong>?
      </div>
      <div class="modal-footer">
        <form method="POST" id="restoreForm">
            <input type="hidden" name="product_id" id="restoreProductId">
            <button type="submit" name="restore" class="btn btn-success">Yes, Restore</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function confirmRestore(id, name) {
    document.getElementById('restoreProductName').textContent = name;
    document.getElementById('restoreProductId').value = id;
    var restoreModal = new bootstrap.Modal(document.getElementById('restoreModal'));
    restoreModal.show();
}
</script>
</body>
</html>
