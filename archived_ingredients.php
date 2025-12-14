<?php
include '../includes/auth.php';
include '../includes/db.php';

// MESSAGE HANDLER
$messages = [];

// RESTORE INGREDIENT
if (isset($_POST['restore'])) {
    $id = $_POST['ingredient_id'];

    // Copy back to ingredients
    $stmt = $conn->prepare("INSERT INTO ingredients (name, unit, stock_quantity, minimum_threshold, category)
                            SELECT name, unit, stock_quantity, minimum_threshold, category 
                            FROM archived_ingredients WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Delete from archive
    $stmt = $conn->prepare("DELETE FROM archived_ingredients WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    $messages[] = ['type'=>'success','text'=>'Ingredient restored successfully!'];
}

// Fetch archived
$result = $conn->query("SELECT * FROM archived_ingredients ORDER BY name ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Archived Ingredients</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f5f5f5; color: #222; }
        .card { border-radius: 12px; background-color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .btn-back { background-color: #5d4037; color: #fff; border: none; }
        .btn-back:hover { background-color: #d7ccc8; color: #222; }

        /* POS-style Message Box */
        #message-box {
            position: fixed;
            top: -80px;
            right: 20px;
            z-index: 9999;
            min-width: 250px;
            border-radius: 12px;
            padding: 15px 20px;
            color: #fff;
            font-weight: 600;
            display: block;
            transition: top 0.5s ease, opacity 0.5s ease;
            opacity: 0;
        }
        #message-box.success { background-color: #28a745; }
        #message-box.error { background-color: #dc3545; }
        #message-box.show { top: 20px; opacity: 1; }
        #message-box.hide { top: -80px; opacity: 0; }

        /* Restore Modal */
        .modal-overlay {
            position: fixed;
            top:0; left:0; width:100%; height:100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .modal-overlay.show {
            display: flex;
            opacity: 1;
        }
        .modal-box {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            min-width: 300px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            transform: scale(0.8);
            transition: transform 0.3s ease;
        }
        .modal-overlay.show .modal-box { transform: scale(1); }
        .modal-box button {
            min-width: 80px;
            margin: 10px 5px 0 5px;
            border-radius: 8px;
            font-weight: 600;
        }
        .btn-yes { background-color: #000; color:#fff; border:none; }
        .btn-no { background-color: #ccc; border:none; }
        .btn-yes:hover { background-color: #333; }
    </style>
</head>
<body>
<div id="message-box"></div>

<!-- Restore Modal -->
<div id="restore-modal" class="modal-overlay">
    <div class="modal-box">
        <p>Are you sure you want to restore this ingredient?</p>
        <form method="POST" id="restore-form">
            <input type="hidden" name="ingredient_id" id="restore-ingredient-id">
            <button type="submit" name="restore" class="btn-yes">Yes</button>
            <button type="button" class="btn-no" onclick="closeRestoreModal()">No</button>
        </form>
    </div>
</div>

<div class="container mt-5">
    <h2 class="mb-4">Archived Ingredients</h2>

    <?php if ($result->num_rows === 0): ?>
        <div class="alert alert-info mt-4">No archived ingredients.</div>
    <?php else: ?>
        <div class="row mt-4">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($row['name']) ?></h5>
                            <p class="card-text mb-1"><strong>Category:</strong> <?= htmlspecialchars($row['category']) ?></p>
                            <p class="card-text mb-1"><strong>Unit:</strong> <?= htmlspecialchars($row['unit']) ?></p>
                            <p class="card-text mb-1"><strong>Stock Qty:</strong> <?= number_format($row['stock_quantity'], 2) ?></p>
                            <p class="card-text mb-1"><strong>Threshold:</strong> <?= htmlspecialchars($row['minimum_threshold']) ?></p>
                            <p class="card-text text-muted"><small>Archived: <?= date('M d, Y h:i A', strtotime($row['date_archived'])) ?></small></p>
                            <button class="btn btn-restore btn-sm w-100" onclick="openRestoreModal(<?= $row['id'] ?>)">Restore</button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <a href="ingredients.php" class="btn btn-back mt-3">← Back to Ingredients</a>
</div>

<script>
// POS-style message
function showMessage(type, text) {
    const box = document.getElementById('message-box');
    box.className = type + ' show';
    box.textContent = text;
    setTimeout(() => {
        box.classList.remove('show');
        box.classList.add('hide');
        setTimeout(() => box.classList.remove('hide'), 500);
    }, 3000);
}

// Display server messages
<?php foreach ($messages as $msg): ?>
showMessage('<?= $msg['type'] ?>', '<?= $msg['text'] ?>');
<?php endforeach; ?>

// Restore Modal
function openRestoreModal(id) {
    document.getElementById('restore-ingredient-id').value = id;
    const modal = document.getElementById('restore-modal');
    modal.classList.add('show');
}
function closeRestoreModal() {
    const modal = document.getElementById('restore-modal');
    modal.classList.remove('show');
    setTimeout(() => { modal.style.display='none'; }, 300);
}

// Ensure modal hides after animation
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('transitionend', () => {
        if (!modal.classList.contains('show')) modal.style.display = 'none';
    });
});
</script>
</body>
</html>
