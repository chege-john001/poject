<?php
include 'db_connect.php';
session_start();

// Assign table number manually or automatically
if (!isset($_SESSION['table_number'])) {
    $_SESSION['table_number'] = "T" . rand(1, 20);
}
$table_number = $_SESSION['table_number'];

// ✅ Add new order
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_order'])) {
    $item = trim($_POST['item_name']);
    $qty = intval($_POST['quantity']);

    if ($item != "" && $qty > 0) {
        $stmt = $conn->prepare("INSERT INTO orders (table_number, item_name, quantity, status) VALUES (?, ?, ?, 'Pending')");
        $stmt->bind_param("ssi", $table_number, $item, $qty);
        $stmt->execute();
    }
    header("Location: index.php");
    exit;
}

// ✅ Update quantity
if (isset($_POST['update_order'])) {
    $order_id = intval($_POST['order_id']);
    $qty = intval($_POST['quantity']);
    $stmt = $conn->prepare("UPDATE orders SET quantity=? WHERE order_id=? AND status='Pending'");
    $stmt->bind_param("ii", $qty, $order_id);
    $stmt->execute();
    header("Location: index.php");
    exit;
}

// ✅ Cancel order
if (isset($_GET['cancel'])) {
    $order_id = intval($_GET['cancel']);
    $conn->query("DELETE FROM orders WHERE order_id=$order_id AND status='Pending'");
    header("Location: index.php");
    exit;
}

// ✅ Fetch all customer orders
$result = $conn->query("SELECT * FROM orders WHERE table_number='$table_number' ORDER BY order_time DESC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Choma Grill - Customer Order</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body {
    background: linear-gradient(135deg, #FFD700, #4E342E, #000);
    color: white;
    font-family: Arial, sans-serif;
    padding: 20px;
}
.card {
    background-color: #0D1B2A;
    border: 1px solid #FFD700;
    border-radius: 12px;
    padding: 20px;
}
.btn-warning {
    background-color: #FFD700;
    color: #000;
    font-weight: bold;
}
.btn-warning:hover {
    background-color: #e6c200;
}
</style>
</head>
<body>
<div class="container">
  <div class="card mb-4">
    <h3 class="text-center mb-3">🍽️ Welcome to Choma Grill</h3>
    <h5>Your Table: <span style="color:#FFD700;"><?php echo $table_number; ?></span></h5>
    <form method="POST" action="">
      <div class="row g-3">
        <div class="col-md-6">
          <input type="text" name="item_name" class="form-control" placeholder="Enter Item Name" required>
        </div>
        <div class="col-md-3">
          <input type="number" name="quantity" class="form-control" placeholder="Qty" min="1" required>
        </div>
        <div class="col-md-3 d-grid">
          <button type="submit" name="add_order" class="btn btn-warning">Place Order</button>
        </div>
      </div>
    </form>
  </div>

  <div class="card">
    <h4 class="text-center mb-3">📋 Your Orders</h4>
    <table class="table table-bordered text-center table-dark">
      <thead>
        <tr>
          <th>Item</th>
          <th>Qty</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['item_name']) ?></td>
          <td>
            <?php if ($row['status'] == 'Pending'): ?>
              <form method="POST" action="" class="d-inline">
                <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                <input type="number" name="quantity" value="<?= $row['quantity'] ?>" min="1" style="width:60px">
                <button type="submit" name="update_order" class="btn btn-sm btn-warning">Update</button>
              </form>
            <?php else: ?>
              <?= $row['quantity'] ?>
            <?php endif; ?>
          </td>
          <td><?= $row['status'] ?></td>
          <td>
            <?php if ($row['status'] == 'Pending'): ?>
              <a href="?cancel=<?= $row['order_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this order?');">Cancel</a>
            <?php else: ?>
              <span class="text-success fw-bold">✔</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
