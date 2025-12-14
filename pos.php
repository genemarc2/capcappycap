<?php
include '../includes/db.php';

// Define categories and fetch products
$categories = ['Coffee', 'Hot & Cold Coffee Based', 'Matcha Series', 'Non-Coffee', 'Iced Blended', 'Refreshers', 'Cakes & Pastries', 'Starters'];
$products_by_category = [];

foreach ($categories as $cat) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE status = 'Active' AND category = ? ORDER BY name");
    $stmt->bind_param("s", $cat);
    $stmt->execute();
    $result = $stmt->get_result();
    $products_by_category[$cat] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>The Brew Cafe | POS Kiosk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Segoe UI', sans-serif; background: #f5f5f5; }
        .main-container { display: flex; height: 100vh; overflow: hidden; }

        .products-section { flex: 3; padding: 20px; overflow-y: auto; background: #fdfdfd; }
        .sticky-header { position: sticky; top: 0; background: #fdfdfd; padding: 10px 0; z-index: 100; }
        .sticky-header .btn { border-radius: 8px; background: #000; color: #fff; border: none; }
        .sticky-header .btn:hover { background: #333; }

        .category-title { font-weight: 600; font-size: 1.2rem; color: #000; }

        .product-card { 
            border: 1px solid #e0e0e0; 
            border-radius: 12px; 
            background: #fff; 
            cursor: pointer; 
            padding: 15px; 
            text-align: center; 
            transition: transform 0.2s ease, box-shadow 0.2s ease; 
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }
        .product-card:hover { transform: translateY(-3px); box-shadow: 0 6px 12px rgba(0,0,0,0.12); }
        .product-card h6 { color: #000; font-weight: 600; margin-bottom: 5px; }
        .product-card p { color: #333; font-weight: 500; margin: 0; }

        .sidebar-cart { flex: 1; background-color: #fff; border-left: 1px solid #ddd; display: flex; flex-direction: column; padding: 20px; box-shadow: inset 0 0 10px rgba(0,0,0,0.02); }
        .cart-title { font-size: 1.3rem; font-weight: 600; color: #000; margin-bottom: 10px; }
        .cart-body { flex-grow: 1; overflow-y: auto; border-top: 1px solid #e0e0e0; border-bottom: 1px solid #e0e0e0; padding: 10px 0; margin: 10px 0; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 8px; background: #fafafa; border-radius: 8px; margin-bottom: 8px; }
        .cart-item.discounted { background: #fff3cd; } /* highlight discounted item */
        .cart-item strong { color: #000; }
        .cart-item-buttons button { padding: 2px 8px; font-size: 0.8rem; }

        .cart-total { font-size: 1.2rem; font-weight: bold; text-align: right; margin-top: 10px; color: #000; }

        .btn-success { background-color: #000; color: #fff; border: none; border-radius: 8px; }
        .btn-success:hover { background-color: #333; }
        .btn-outline-danger { border-radius: 8px; border-color: #ddd; color: #000; }
        .btn-outline-danger:hover { background-color: #f5f5f5; }

        /* Small PWD/Senior buttons */
        .discount-btn { border-radius: 8px; border: 1px solid #ddd; color: #000; margin-top: 5px; font-size: 0.7rem; padding: 1px 4px; }
        .discount-btn.active { background-color: #000; color: #fff; border: none; }
        .discount-btn:hover { background-color: #333; color: #fff; border: none; }

        input.form-control { border-radius: 8px; border: 1px solid #ddd; background: #f9f9f9; color: #000; }
        input.form-control:focus { border-color: #000; box-shadow: none; }

        .pos-modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.55);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.pos-modal-box {
    background: #fff;
    padding: 30px;
    width: 360px;
    text-align: center;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.25);
}

.pos-modal-box h3 {
    font-size: 22px;
    margin-bottom: 10px;
}

.pos-modal-box p {
    font-size: 16px;
    margin-bottom: 20px;
}

.pos-modal-box button {
    background: #000;
    color: #fff;
    border: none;
    padding: 12px 20px;
    font-size: 16px;
    border-radius: 8px;
    cursor: pointer;
}

.pos-modal-box button:hover {
    background: #333;
}

    </style>
</head>
<body>
<div class="main-container">
    <!-- Products -->
    <div class="products-section">
        <div class="sticky-header">
            <a href="../dashboard.php" class="btn">Back to Dashboard</a>
        </div>
        <h2 class="mb-3" style="color:#000;">Kiosk</h2>

        <div class="accordion" id="productsAccordion">
            <?php foreach ($products_by_category as $category => $items): ?>
                <?php if (count($items) > 0): ?>
                    <div class="accordion-item mb-2 border-0 shadow-sm rounded">
                        <h2 class="accordion-header" id="heading-<?= md5($category) ?>">
                            <button class="accordion-button collapsed category-title" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?= md5($category) ?>" aria-expanded="false">
                                <?= htmlspecialchars($category) ?>
                            </button>
                        </h2>
                        <div id="collapse-<?= md5($category) ?>" class="accordion-collapse collapse" data-bs-parent="#productsAccordion">
                            <div class="accordion-body">
                                <div class="row g-3">
                                    <?php foreach ($items as $row): ?>
                                        <div class="col-6 col-md-4 col-lg-3">
                                            <div class="card product-card" onclick="addToCart(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>', <?= $row['price'] ?>)">
                                                <h6 class="mb-1 text-truncate"><?= htmlspecialchars($row['name']) ?></h6>
                                                <p class="mb-0 small">₱ <?= number_format($row['price'], 2) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Sidebar Cart -->
    <div class="sidebar-cart">
        <div class="cart-title">Your Order</div>
        <input type="text" id="customerNameInput" class="form-control mb-2" placeholder="Enter customer name">
        <div class="cart-body">
            <ul id="cart-list" class="list-unstyled mb-0"></ul>
        </div>
        <div class="cart-total">Total: ₱ <span id="cart-total">0.00</span></div>
        <div class="d-grid gap-2 mt-3">
            <button class="btn btn-success" onclick="placeOrder()">Place Order</button>
            <button class="btn btn-outline-danger" onclick="clearCart()">Clear Cart</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let cart = [];
let discountedItemId = null;
let discountType = ''; // 'pwd' or 'senior'

function addToCart(id, name, price) {
    const item = cart.find(i => i.id === id);
    if (item) item.qty += 1;
    else cart.push({ id, name, price, qty: 1 });
    renderCart();
}

function increaseQty(id) { 
    const item = cart.find(i => i.id === id); 
    if(item) {item.qty+=1; renderCart();}
}
function decreaseQty(id) { 
    const item = cart.find(i => i.id === id); 
    if(item){ 
        item.qty--; 
        if(item.qty <= 0){ 
            if(discountedItemId === id) discountedItemId = null;
            cart = cart.filter(i => i.id !== id); 
        } 
        renderCart(); 
    } 
}
function clearCart() { 
    cart = []; 
    discountedItemId = null; 
    discountType = ''; 
    renderCart(); 
}

// Toggle discount for one unit of the selected item
function toggleItemDiscount(id, type) {
    if(discountedItemId === id && discountType === type){
        discountedItemId = null;
        discountType = '';
    } else {
        discountedItemId = id;
        discountType = type;
    }
    renderCart();
}

function renderCart() {
    const list = document.getElementById('cart-list');
    const totalDisplay = document.getElementById('cart-total');
    list.innerHTML = '';
    let total = 0;

    cart.forEach(item => {
        let itemTotal = item.price * item.qty;
        let discountedUnit = 0;
        let liClass = '';
        let badge = '';

        if(item.id === discountedItemId){
            discountedUnit = 1;
            itemTotal = item.price * (item.qty - discountedUnit) + item.price * 0.8 * discountedUnit;
            liClass = 'discounted';
            badge = `<span class="badge bg-warning text-dark ms-2" style="font-size:0.7rem;">20% OFF</span>`;
        }

        let discountButtons = `
            <button class="btn discount-btn ${item.id === discountedItemId && discountType==='pwd'?'active':''}" onclick="toggleItemDiscount(${item.id}, 'pwd')">P</button>
            <button class="btn discount-btn ${item.id === discountedItemId && discountType==='senior'?'active':''}" onclick="toggleItemDiscount(${item.id}, 'senior')">S</button>
        `;

        total += itemTotal;

        const li = document.createElement('li');
        li.className = `cart-item ${liClass}`;
        li.innerHTML = `
            <div>
                <strong>${item.name}</strong> x${item.qty} ${badge}
                <div class="cart-item-buttons mt-1">
                    <button class="btn btn-sm btn-outline-success me-1" onclick="increaseQty(${item.id})">+</button>
                    <button class="btn btn-sm btn-outline-danger me-1" onclick="decreaseQty(${item.id})">-</button>
                    ${discountButtons}
                </div>
            </div>
            <span>₱ ${itemTotal.toFixed(2)}</span>
        `;
        list.appendChild(li);
    });

    totalDisplay.textContent = total.toFixed(2);
}

function showPosModal(title, message) {
    document.getElementById('posModalTitle').innerText = title;
    document.getElementById('posModalMessage').innerText = message;
    document.getElementById('posModal').classList.remove('d-none');
}

function closePosModal() {
    document.getElementById('posModal').classList.add('d-none');
}

function placeOrder() {
    const customerName = document.getElementById('customerNameInput').value.trim();
    if(!customerName){
    showPosModal('Missing Name', 'Please enter the customer name.');
    return;
}

if(cart.length === 0){
    showPosModal('Empty Cart', 'Please add items to your order.');
    return;
}


    fetch('place_order.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({
            customer_name: customerName,
            cart: cart,
            discount_item_id: discountedItemId,
            discount_type: discountType
        })
    })
    .then(r => r.json())
    .then(data => {
        if(data.success){
    showPosModal('Order Successful', 'Your order has been placed.');
    clearCart();
    setTimeout(() => {
        window.location.href = `receipt.php?order_id=${data.order_id}`;
    }, 1200);
} else {
    showPosModal('Order Failed', data.message || 'Something went wrong.');
}

    })
    .catch(() => {
    showPosModal('System Error', 'Unable to place order. Please try again.');
});

}
</script>
<!-- POS Message Modal -->
<div id="posModal" class="pos-modal d-none">
    <div class="pos-modal-box">
        <h3 id="posModalTitle"></h3>
        <p id="posModalMessage"></p>
        <button onclick="closePosModal()">Order Again</button>
    </div>
</div>

</body>
</html>
