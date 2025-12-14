<?php
include '../includes/auth.php';
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];

    // Handle multiple ingredients
    if (!empty($_POST['ingredients']) && is_array($_POST['ingredients'])) {
        foreach ($_POST['ingredients'] as $ingredient) {
            $ingredient_id = $ingredient['id'];
            $quantity = $ingredient['quantity'];

            if (!empty($ingredient_id) && !empty($quantity) && is_numeric($quantity)) {
                $stmt = $conn->prepare("INSERT INTO product_items (product_id, item_type, item_id, quantity) VALUES (?, 'ingredient', ?, ?)");
                $stmt->bind_param("iid", $product_id, $ingredient_id, $quantity);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    // Handle multiple materials
    if (!empty($_POST['materials']) && is_array($_POST['materials'])) {
        foreach ($_POST['materials'] as $material) {
            $material_id = $material['id'];
            $quantity = $material['quantity'];

            if (!empty($material_id) && !empty($quantity) && is_numeric($quantity)) {
                $stmt = $conn->prepare("INSERT INTO product_items (product_id, item_type, item_id, quantity) VALUES (?, 'material', ?, ?)");
                $stmt->bind_param("iid", $product_id, $material_id, $quantity);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    header("Location: products.php");
    exit();
}
?>