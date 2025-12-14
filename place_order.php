<?php
include '../includes/db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

// Check customer name
$customer_name = trim($data['customer_name'] ?? '');
if (!$customer_name) {
    echo json_encode(['success' => false, 'type' => 'warning', 'message' => 'Please enter the customer name.']);
    exit;
}

// Check cart
if (!isset($data['cart']) || empty($data['cart'])) {
    echo json_encode(['success' => false, 'type' => 'warning', 'message' => 'Your cart is empty.']);
    exit;
}

$cart = $data['cart'];
$discountType = $data['discount_type'] ?? '';
$discountedItemId = $data['discount_item_id'] ?? null;

$total = 0;
$conn->begin_transaction();

try {

    foreach ($cart as $item) {
        $product_id = $item['id'];
        $qty_ordered = $item['qty'];

        // Fetch product
        $stmt_prod = $conn->prepare("SELECT category, stock_quantity, price, name FROM products WHERE id = ?");
        $stmt_prod->bind_param("i", $product_id);
        $stmt_prod->execute();
        $prod = $stmt_prod->get_result()->fetch_assoc();
        $stmt_prod->close();

        if (!$prod) throw new Exception("Product ID $product_id not found.");
        $category = $prod['category'];
        $product_name = $prod['name'];

        // Cakes & Pastries stock check
        if ($category === 'Cakes & Pastries') {
            if ($qty_ordered > $prod['stock_quantity']) {
                throw new Exception("Only {$prod['stock_quantity']} '{$product_name}' left in stock.");
            }
        }

        // Drinks ingredient/material validation
        if ($category !== 'Cakes & Pastries') {
            // Check if ingredients or materials exist
            $hasIngredients = $conn->prepare("SELECT COUNT(*) AS total FROM product_ingredients WHERE product_id = ?");
            $hasIngredients->bind_param("i", $product_id);
            $hasIngredients->execute();
            $res_ing = $hasIngredients->get_result()->fetch_assoc()['total'];
            $hasIngredients->close();

            $hasMaterials = $conn->prepare("SELECT COUNT(*) AS total FROM product_materials WHERE product_id = ?");
            $hasMaterials->bind_param("i", $product_id);
            $hasMaterials->execute();
            $res_mat = $hasMaterials->get_result()->fetch_assoc()['total'];
            $hasMaterials->close();

            if ($res_ing == 0 && $res_mat == 0) {
                throw new Exception("'$product_name' has no ingredients or materials assigned.");
            }

            // Check ingredient stock
            $stmt_ing = $conn->prepare("
                SELECT pi.ingredient_id, pi.quantity, i.name, i.stock_quantity 
                FROM product_ingredients pi 
                JOIN ingredients i ON pi.ingredient_id = i.id 
                WHERE pi.product_id = ?
            ");
            $stmt_ing->bind_param("i", $product_id);
            $stmt_ing->execute();
            $result_ing = $stmt_ing->get_result();

            while ($row = $result_ing->fetch_assoc()) {
                $required = $row['quantity'] * $qty_ordered;
                if ($row['stock_quantity'] < $required) {
                    throw new Exception("Ingredient '{$row['name']}' is insufficient for '$product_name'.");
                }
            }
            $stmt_ing->close();

            // Check material stock
            $stmt_mat = $conn->prepare("
                SELECT pm.material_id, pm.quantity, m.name, m.stock_quantity 
                FROM product_materials pm 
                JOIN materials m ON pm.material_id = m.id 
                WHERE pm.product_id = ?
            ");
            $stmt_mat->bind_param("i", $product_id);
            $stmt_mat->execute();
            $result_mat = $stmt_mat->get_result();

            while ($row = $result_mat->fetch_assoc()) {
                $required = $row['quantity'] * $qty_ordered;
                if ($row['stock_quantity'] < $required) {
                    throw new Exception("Material '{$row['name']}' is insufficient for '$product_name'.");
                }
            }
            $stmt_mat->close();
        }

        // Calculate total
        $price = $prod['price'];
        if ($discountedItemId && $product_id == $discountedItemId && $discountType) {
            $total += $price * ($qty_ordered - 1) + $price * 0.8;
        } else {
            $total += $price * $qty_ordered;
        }
    }

    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (customer_name, total_amount, status, discount_type, discounted_item_id) 
                            VALUES (?, ?, 'Completed', ?, ?)");
    $stmt->bind_param("sdsi", $customer_name, $total, $discountType, $discountedItemId);
    if (!$stmt->execute()) throw new Exception("Failed to insert order: " . $stmt->error);
    $order_id = $stmt->insert_id;
    $stmt->close();

    // Insert order items and deduct stock
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");

    foreach ($cart as $item) {
        $product_id = $item['id'];
        $qty_ordered = $item['qty'];

        $stmt_prod = $conn->prepare("SELECT category, stock_quantity, price FROM products WHERE id = ?");
        $stmt_prod->bind_param("i", $product_id);
        $stmt_prod->execute();
        $prod = $stmt_prod->get_result()->fetch_assoc();
        $stmt_prod->close();

        $price = $prod['price'];
        $stmt_item->bind_param("iiid", $order_id, $product_id, $qty_ordered, $price);
        if (!$stmt_item->execute()) throw new Exception("Failed to insert order item.");

        // Deduct Cakes & Pastries
        if ($prod['category'] === 'Cakes & Pastries') {
            $new_stock = max(0, $prod['stock_quantity'] - $qty_ordered);
            $stmt_stock = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
            $stmt_stock->bind_param("ii", $new_stock, $product_id);
            $stmt_stock->execute();
            $stmt_stock->close();

            $stmt_log = $conn->prepare("
                INSERT INTO inventory_log (item_type, item_id, product_id, order_id, quantity_used, created_at) 
                VALUES ('cake', ?, ?, ?, ?, NOW())
            ");
            $stmt_log->bind_param("iiid", $product_id, $product_id, $order_id, $qty_ordered);
            $stmt_log->execute();
            $stmt_log->close();
        }
    }
    $stmt_item->close();

    // Deduct ingredients and materials for drinks
    foreach ($cart as $item) {
        $product_id = $item['id'];
        $qty_ordered = $item['qty'];

        // Ingredients
        $stmt_ing = $conn->prepare("SELECT ingredient_id, quantity FROM product_ingredients WHERE product_id = ?");
        $stmt_ing->bind_param("i", $product_id);
        $stmt_ing->execute();
        $result_ing = $stmt_ing->get_result();

        while ($row = $result_ing->fetch_assoc()) {
            $ingredient_id = $row['ingredient_id'];
            $used_qty = $row['quantity'] * $qty_ordered;
            $update = $conn->prepare("UPDATE ingredients SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $update->bind_param("di", $used_qty, $ingredient_id);
            $update->execute();

            $log = $conn->prepare("
                INSERT INTO inventory_log (item_type, item_id, product_id, order_id, quantity_used, created_at) 
                VALUES ('ingredient', ?, ?, ?, ?, NOW())
            ");
            $log->bind_param("iiid", $ingredient_id, $product_id, $order_id, $used_qty);
            $log->execute();
        }
        $stmt_ing->close();

        // Materials
        $stmt_mat = $conn->prepare("SELECT material_id, quantity FROM product_materials WHERE product_id = ?");
        $stmt_mat->bind_param("i", $product_id);
        $stmt_mat->execute();
        $result_mat = $stmt_mat->get_result();

        while ($row = $result_mat->fetch_assoc()) {
            $material_id = $row['material_id'];
            $used_qty = $row['quantity'] * $qty_ordered;
            $update = $conn->prepare("UPDATE materials SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $update->bind_param("di", $used_qty, $material_id);
            $update->execute();

            $log = $conn->prepare("
                INSERT INTO inventory_log (item_type, item_id, product_id, order_id, quantity_used, created_at) 
                VALUES ('material', ?, ?, ?, ?, NOW())
            ");
            $log->bind_param("iiid", $material_id, $product_id, $order_id, $used_qty);
            $log->execute();
        }
        $stmt_mat->close();
    }

    $conn->commit();
    echo json_encode([
        'success' => true,
        'type' => 'success',
        'message' => 'Order placed successfully!',
        'order_id' => $order_id
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'type' => 'error',
        'message' => 'Failed to place order: ' . $e->getMessage()
    ]);
}
