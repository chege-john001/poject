<?php
session_start();
include 'db_connect.php';

// Check session
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['table_number'])) {
    header("Location: table_number.php");
    exit;
}

$table_number = $_SESSION['table_number'];

// Handle logout / finish order and release table
if (isset($_POST['finish_order'])) {
    $stmt = $conn->prepare("UPDATE `tables` SET status='available' WHERE table_number=?");
    $stmt->bind_param("i", $table_number);
    $stmt->execute();

    session_destroy();
    header("Location: login.php");
    exit;
}

// Menu items by category
$menu_categories = [
    'Chicken' => [
        'Grilled Full Chicken' => 600, 'Grilled Half Chicken' => 300, 'Grilled Quarter Chicken' => 150,
        'Chicken Wings (6 pcs)' => 350, 'Chicken Drumsticks (4 pcs)' => 400, 'BBQ Chicken Pieces' => 450
    ],
    'Beef' => [
        'Beef Choma 1kg' => 900, 'Beef Choma 1/2kg' => 450, 'Beef Choma 1/4kg' => 200,
        'Beef Ribs (500g)' => 500, 'Beef Skewers (4 pcs)' => 400
    ],
    'Pork' => [
        'Pork Choma 1kg' => 850, 'Pork Choma 1/2kg' => 450, 'Pork Chops (2 pcs)' => 400, 'Pork Ribs (500g)' => 450
    ],
    'Fish' => [
        'Fried Fish' => 400, 'Grilled Tilapia' => 500, 'Grilled Kingfish' => 600, 'Fish Fillet (per plate)' => 450
    ],
    'Vegetables & Sides' => [
        'Sukuma Wiki' => 150, 'French Fries' => 200, 'Chapati' => 100, 'Vegetable Salad' => 250,
        'Ugali' => 120, 'Rice' => 150, 'Kachumbari' => 100
    ],
    'Combos' => [
        'Full Chicken + Ugali + Sukuma' => 850, 'Half Chicken + French Fries' => 450,
        'Beef Choma 1/2kg + Rice + Salad' => 650, 'Pork Choma 1/2kg + Ugali + Veg' => 600,
        'Grilled Fish + Ugali + Kachumbari' => 700
    ]
];

// Flatten menu for quick lookup
$menu_flat = [];
foreach ($menu_categories as $cat => $items) {
    foreach ($items as $item => $price) {
        $menu_flat[$item] = $price;
    }
}
// Handle comment submission (AJAX)
$raw_input = file_get_contents('php://input');
if ($raw_input) {
    $data = json_decode($raw_input, true);
    if (isset($data['comment'])) {
        if (!isset($_SESSION['table_number']) || $_SESSION['role'] !== 'customer') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $comment = trim($data['comment']);
        if (!$comment) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
            exit;
        }

        $table_number = $_SESSION['table_number'];

        $stmt = $conn->prepare("INSERT INTO customer_comments (table_number, comment, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $table_number, $comment);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Comment submitted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save comment']);
        }
        exit; // stop further HTML output
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choma Grill - Table <?php echo $table_number; ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body {
    background: linear-gradient(135deg,#2C1810,#4E342E,#FFD700);
    color: #FFF8DC;
    font-family: Arial, sans-serif;
    padding: 20px;
}
h2, h3 { color: #FFD700; text-align: center; }
.card {
    background-color: rgba(13,27,42,0.95);
    border: 2px solid #FFD700;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
}
.table th, .table td { text-align: center; vertical-align: middle; }
.back-btn { text-align: center; margin-bottom: 20px; }
.back-btn form { display: inline; }
.back-btn button {
    color: #fff;
    background-color: #ff6600;
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    font-weight: bold;
    cursor: pointer;
}
.back-btn button:hover { opacity: 0.85; }
.list-group-item { cursor: pointer; }
.category-title { font-weight: bold; background: #FFD700; color: #000; }
</style>
</head>
<body>

<div class="back-btn">
    <form method="POST"><button type="submit" name="finish_order">🚪 Finish / Logout</button></form>
</div>

<h2>🍽️ Choma Grill - Table <?php echo $table_number; ?></h2>

<!-- Order Input -->
<div class="card">
<h3>Place Your Order</h3>
<div class="row g-3 justify-content-center mb-2">
<div class="col-md-5 position-relative">
    <input type="text" id="item_input" class="form-control" placeholder="Enter Item Name" autocomplete="off">
    <div id="suggestions" class="list-group position-absolute w-100" style="z-index:1000;"></div>
</div>
<div class="col-md-3">
    <input type="number" id="qty_input" class="form-control" placeholder="Qty" min="1" value="1">
</div>
<div class="col-md-4 text-center">
    <button id="add_cart" class="btn btn-warning w-100">Add to Cart</button>
</div>
</div>

<h4>🛒 Your Cart</h4>
<table class="table table-bordered table-hover text-light" id="cart_table" style="display:none;">
<thead class="table-dark">
<tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th><th>Action</th></tr>
</thead>
<tbody></tbody>
<tfoot>
<tr><th colspan="3">Total</th><th id="cart_total">0</th><th></th></tr>
</tfoot>
</table>
<div class="text-center mb-3">
<button id="submit_cart" class="btn btn-success" style="display:none;">Submit All Orders</button>
</div>
</div>

<!-- Orders Table -->
<div class="card">
<h3>📋 Your Orders</h3>
<table class="table table-bordered table-hover text-light" id="orders_table">
<thead class="table-dark">
<tr>
<th style="font-size:0.85em;">ID</th>
<th>Item</th>
<th>Qty</th>
<th>Price</th>
<th>Waiter</th>
<th>Status</th>
<th>Time</th>
</tr>
</thead>
<tbody></tbody>
</table>
</div>

<!-- Feedback / Comment -->
<div class="card">
  <h3>📢 Submit a Comment</h3>
  <div class="row g-3 justify-content-center mb-2">
    <div class="col-md-9">
      <input type="text" id="report_message" class="form-control" placeholder="Write your comment here...">
    </div>
    <div class="col-md-3 text-center">
      <button id="submit_report" class="btn btn-danger w-100">Submit</button>
    </div>
  </div>
  <p id="report_status" style="text-align:center;"></p>
</div>


<script>
let menu_flat = <?php echo json_encode($menu_flat); ?>;
let menu_categories = <?php echo json_encode($menu_categories); ?>;
let cart = {};
const itemInput = document.getElementById('item_input');
const suggestions = document.getElementById('suggestions');

// Render Cart
function render_cart() {
    let tbody = document.querySelector('#cart_table tbody');
    tbody.innerHTML = '';
    let total = 0;
    for (let item in cart) {
        let price = menu_flat[item];
        let qty = cart[item];
        let row_total = price * qty;
        total += row_total;
        let tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item}</td>
            <td>${qty}</td>
            <td>${price.toFixed(2)}</td>
            <td>${row_total.toFixed(2)}</td>
            <td><button class="btn btn-danger btn-sm remove_item" data-item="${item}">Remove</button></td>`;
        tbody.appendChild(tr);
    }
    document.getElementById('cart_total').innerText = total.toFixed(2);
    document.getElementById('cart_table').style.display = Object.keys(cart).length ? 'table' : 'none';
    document.getElementById('submit_cart').style.display = Object.keys(cart).length ? 'inline-block' : 'none';
}

// Autocomplete
itemInput.addEventListener('input', () => {
    let val = itemInput.value.toLowerCase();
    suggestions.innerHTML = '';
    if (!val) return;
    for (let cat in menu_categories) {
        let matches = Object.keys(menu_categories[cat]).filter(item => item.toLowerCase().includes(val));
        if (matches.length > 0) {
            let catDiv = document.createElement('div');
            catDiv.classList.add('list-group-item', 'category-title');
            catDiv.innerText = cat;
            suggestions.appendChild(catDiv);
            matches.forEach(item => {
                let div = document.createElement('div');
                div.classList.add('list-group-item', 'list-group-item-action');
                div.innerText = `${item} - KES ${menu_categories[cat][item]}`;
                div.addEventListener('click', () => {
                    itemInput.value = item;
                    suggestions.innerHTML = '';
                });
                suggestions.appendChild(div);
            });
        }
    }
});

// Add to Cart
document.getElementById('add_cart').addEventListener('click', () => {
    let item = itemInput.value.trim();
    let qty = parseInt(document.getElementById('qty_input').value);
    if (!menu_flat[item]) { alert('Item not in menu!'); return; }
    if (cart[item]) cart[item] += qty; else cart[item] = qty;
    render_cart();
    itemInput.value = ''; document.getElementById('qty_input').value = 1;
});

// Remove Item
document.addEventListener('click', e => {
    if (e.target.classList.contains('remove_item')) {
        let item = e.target.getAttribute('data-item');
        delete cart[item];
        render_cart();
    }
});

// Submit Cart
document.getElementById('submit_cart').addEventListener('click', () => {
    if (Object.keys(cart).length === 0) { alert('Cart empty'); return; }
    fetch('customer_order_submit.php', {
        method: 'POST',
        body: JSON.stringify(cart)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            cart = {};
            render_cart();
            let tbody = document.querySelector('#orders_table tbody');
            tbody.innerHTML = '';
            data.orders.forEach(o => {
                let tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${o.order_id}</td>
                    <td>${o.item}</td>
                    <td>${o.quantity}</td>
                    <td>${parseFloat(o.price).toFixed(2)}</td>
                    <td>${o.waiter_name}</td>
                    <td>${o.status}</td>
                    <td>${o.order_time}</td>`;
                tbody.appendChild(tr);
            });
        } else {
            alert(data.message);
        }
    });
});

// Load Orders every 3 seconds
function load_orders() {
    fetch('fetch_orders.php')
    .then(res => res.text())
    .then(html => {
        document.querySelector('#orders_table tbody').innerHTML = html;
    });
}
setInterval(load_orders, 3000);
load_orders();

// Feedback / Complaint / Comment Submission
document.getElementById('submit_report').addEventListener('click', () => {
    const type = document.getElementById('report_type').value;
    const msg = document.getElementById('report_message').value.trim();

    if (!type) { alert('Please select the type of message.'); return; }
    if (!msg) { alert('Please enter your message.'); return; }

    fetch('customer_report_submit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type, message: msg })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById('report_type').value = '';
            document.getElementById('report_message').value = '';
            document.getElementById('report_status').innerText = '✅ ' + data.message;
        } else {
            document.getElementById('report_status').innerText = '❌ ' + data.message;
        }
    })
    .catch(() => {
        document.getElementById('report_status').innerText = '❌ Error sending your message.';
    });
});
</script>

</body>
</html>



