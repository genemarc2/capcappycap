<?php
include '../includes/auth.php';
include '../includes/db.php';

// Handle Restore Request
if (isset($_POST['restore'])) {
    $id = $_POST['material_id'];

    $result = $conn->query("SELECT * FROM archived_materials WHERE id=$id");
    if ($result && $material = $result->fetch_assoc()) {
        // Insert back to materials with category
        $stmt = $conn->prepare("INSERT INTO materials (name, category, stock_quantity, minimum_threshold) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssdd", $material['name'], $material['category'], $material['stock_quantity'], $material['minimum_threshold']);
        $stmt->execute();
        $stmt->close();

        // Remove from archived table
        $conn->query("DELETE FROM archived_materials WHERE id=$id");
    }
}

// Fetch all archived materials (Alphabetical)
$archived = $conn->query("SELECT * FROM archived_materials ORDER BY name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Archived Materials</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #f5f5f5; color: #222; }
        .card { border-radius: 12px; background-color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .btn-restore { background-color: #5d4037; color: #fff; border: none; }
        .btn-restore:hover { background-color: #d7ccc8; color: #222; }
        .btn-back { background-color: #5d4037; color: #fff; border: none; }
        .btn-back:hover { background-color: #d7ccc8; color: #222; }

        /* Restore Modal */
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
<body>
<div class="container mt-5">
    <h2 class="mb-4">Archived Materials</h2>

    <?php if ($archived->num_rows === 0): ?>
        <div class="alert alert-info mt-4">No archived materials.</div>
    <?php else: ?>
        <div class="row mt-4">
            <?php while ($row = $archived->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($row['name']) ?></h5>
                            <p class="card-text mb-1"><strong>Category:</strong> <?= htmlspecialchars($row['category']) ?></p>
                            <p class="card-text mb-1"><strong>Stock Qty:</strong> <?= htmlspecialchars($row['stock_quantity']) ?></p>
                            <p class="card-text mb-1"><strong>Threshold:</strong> <?= htmlspecialchars($row['minimum_threshold']) ?></p>
                            <p class="card-text text-muted"><small>Archived: <?= date('M d, Y h:i A', strtotime($row['date_archived'])) ?></small></p>
                            <button class="btn btn-restore btn-sm w-100" onclick="openRestoreModal('<?= $row['id'] ?>')">Restore</button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <a href="materials.php" class="btn btn-back mt-3">← Back to Materials</a>
</div>

<!-- Restore Modal -->
<div id="restore-material-modal" class="modal-overlay">
    <div class="modal-box">
        <p>Are you sure you want to restore this material?</p>
        <form method="POST" id="restore-material-form">
            <input type="hidden" name="material_id" id="restore-material-id">
            <button type="submit" name="restore" class="btn-yes">Yes</button>
            <button type="button" class="btn-no" onclick="closeRestoreModal()">No</button>
        </form>
    </div>
</div>

<script>
function openRestoreModal(id) {
    document.getElementById('restore-material-id').value = id;
    const modal = document.getElementById('restore-material-modal');
    modal.classList.add('show');
}
function closeRestoreModal() {
    const modal = document.getElementById('restore-material-modal');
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
