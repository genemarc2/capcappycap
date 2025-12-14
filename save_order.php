<?php
include '../includes/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['cart']) || count($data['cart']) === 0) {
    http_response_code(400);
    echo json_encode(["message" => "Cart is empty or invalid."]);
    exit;
}

$cart = $data['cart'];
$total = 0;

foreach ($cart as $item) {
    $total += $item['price'] * $item['qty'];
}

// Insert order
$stmt = $conn->prepare("INSERT INTO orders (total) VALUES (?)");
$stmt->bind_param("d", $total);
$stmt->execute();
$order_id = $stmt->insert_id;
$stmt->close();

// Insert order items
$stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
foreach ($cart as $item) {
    $stmt->bind_param("iiid", $order_id, $item['id'], $item['qty'], $item['price']);
    $stmt->execute();
}
$stmt->close();

echo json_encode(["message" => "Order saved successfully!", "order_id" => $order_id]);
?>