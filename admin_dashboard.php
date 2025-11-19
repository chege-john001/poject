<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'db_connect.php';

// Check if logged-in user is admin
if (!isset($_SESSION['username']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: login.php");
    exit;
}

// =======================
// Update order status
// =======================
if (isset($_GET['order_id'], $_GET['action'])) {
    $order_id = intval($_GET['order_id']);
    $action = $_GET['action'];
    $valid_status = ['Pending', 'In Progress', 'Ready'];

    if (in_array($action, $valid_status)) {
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
        $stmt->bind_param("si", $action, $order_id);
        $stmt->execute();

        // Free staff if order is Ready
        if ($action === 'Ready') {
            $staff_stmt = $conn->prepare("SELECT staff_name FROM orders WHERE order_id=?");
            $staff_stmt->bind_param("i", $order_id);
            $staff_stmt->execute();
            $staff_result = $staff_stmt->get_result();
            $staff_row = $staff_result->fetch_assoc();
            $staff_name = $staff_row['staff_name'] ?? null;

            if ($staff_name) {
                $update_staff = $conn->prepare("UPDATE user SET status='Free' WHERE Username=?");
                $update_staff->bind_param("s", $staff_name);
                $update_staff->execute();
            }
        }
    }
    header("Location: admin_dashboard.php");
    exit;
}

// =======================
// Delete staff
// =======================
if (isset($_GET['delete_user'])) {
    $username_to_delete = $_GET['delete_user'];
    if ($username_to_delete === $_SESSION['username']) {
        echo "<script>alert('You cannot delete your own account.'); window.location='admin_dashboard.php';</script>";
        exit;
    }
    $stmt = $conn->prepare("DELETE FROM user WHERE Username=? AND role='staff'");
    $stmt->bind_param("s", $username_to_delete);
    $stmt->execute();
    header("Location: admin_dashboard.php");
    exit;
}

// =======================
// Add staff
// =======================
$staff_error = '';
$staff_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($username) || empty($password) || empty($confirm_password)) {
        $staff_error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $staff_error = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM user WHERE Username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $staff_error = "Username already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO user (Username, Password, role, status) VALUES (?, ?, 'staff', 'Free')");
            $stmt->bind_param("ss", $username, $hashed_password);
            if ($stmt->execute()) {
                $staff_success = "Staff added successfully!";
            } else {
                $staff_error = "Database error: Could not add staff.";
            }
        }
    }
}

// =======================
// Fetch data
// =======================
$orders = $conn->query("SELECT * FROM orders ORDER BY order_time DESC");
$staff = $conn->query("SELECT * FROM user WHERE role='staff' ORDER BY date_added DESC");
$users = $conn->query("SELECT Username, role, date_added FROM user ORDER BY date_added DESC");
$reports = $conn->query("SELECT * FROM reports ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard - Choma Grill</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background: linear-gradient(135deg,#1E0F00,#4E342E,#FFD700); color:#FFF8DC; font-family:Arial,sans-serif; padding:20px; }
.card { background-color: rgba(13,27,42,0.95); border:3px solid #FFD700; border-radius:20px; padding:20px; margin-bottom:20px; }
h2,h3 { color:#FFD700; }
.table th { background-color:#1e90ff; color:#fff; text-align:center; }
.table td { text-align:center; }
.status-badge { padding:5px 12px; border-radius:12px; font-weight:bold; font-size:0.9rem; }
.status-Pending { background-color:#ff9800; color:#000; }
.status-In-Progress { background-color:#03a9f4; color:#fff; }
.status-Ready { background-color:#4caf50; color:#fff; }
.status-light { width:15px; height:15px; border-radius:50%; display:inline-block; margin-right:5px; }
.status-Free { background-color:green; }
.status-Busy { background-color:red; }
.btn-status { margin:2px; font-weight:bold; border:none; border-radius:5px; padding:5px 10px; color:#fff; text-decoration:none; }
.btn-status-start { background-color: #28a745; }
.btn-status-ready { background-color: #dc3545; }
.logout-btn { margin-top:20px; }
@media print { #printFinancial { display: none; } }
</style>
</head>
<body>

<div class="card">
<h2>Welcome back, Admin <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>

<!-- Navigation Tabs -->
<ul class="nav nav-tabs mb-3" id="adminTab" role="tablist">
<li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#orders">🍽️ Orders</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#staff">👩‍🍳 Staff</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#users">👥 Users</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#reports">📢 Reports</button></li>
<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#financial">💰 Financial Statement</button></li>
</ul>

<div class="tab-content">

<!-- Orders Tab -->
<div class="tab-pane fade show active" id="orders">
<h3>All Orders</h3>
<table class="table table-bordered table-hover">
<thead><tr><th>ID</th><th>Table</th><th>Items</th><th>Qty</th><th>Status</th><th>Staff</th><th>Time</th><th>Action</th></tr></thead>
<tbody>
<?php
if($orders->num_rows > 0){
    while($o = $orders->fetch_assoc()){
        $status_class = str_replace(' ','-',$o['status']);
        echo "<tr>
                <td>{$o['order_id']}</td>
                <td>{$o['table_number']}</td>
                <td>".htmlspecialchars($o['items'])."</td>
                <td>{$o['quantity']}</td>
                <td><span class='status-badge status-{$status_class}'>{$o['status']}</span></td>
                <td>{$o['staff_name']}</td>
                <td>{$o['order_time']}</td>
                <td>";
        if($o['status'] == 'Pending'){
            echo "<a href='?order_id={$o['order_id']}&action=".urlencode('In Progress')."' class='btn-status btn-status-start btn-sm'>Start</a>";
        } elseif($o['status'] == 'In Progress'){
            echo "<a href='?order_id={$o['order_id']}&action=Ready' class='btn-status btn-status-ready btn-sm'>Ready</a>";
        } else {
            echo "<span class='status-ready'>✔ Ready</span>";
        }
        echo "</td></tr>";
    }
} else {
    echo "<tr><td colspan='8'>No orders found.</td></tr>";
}
?>
</tbody>
</table>
</div>

<!-- Staff Tab -->
<div class="tab-pane fade" id="staff">
<h3>Manage Staff</h3>
<?php if($staff_error) echo "<div class='alert alert-danger'>$staff_error</div>"; ?>
<?php if($staff_success) echo "<div class='alert alert-success'>$staff_success</div>"; ?>
<form method="POST" class="row g-2 mb-3">
<input type="hidden" name="add_staff" value="1">
<div class="col-md-4"><input type="text" name="username" class="form-control" placeholder="Username" required></div>
<div class="col-md-4"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
<div class="col-md-4"><input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required></div>
<div class="col-md-12 mt-2"><button type="submit" class="btn btn-success w-100">Add Staff</button></div>
</form>
<table class="table table-bordered table-hover">
<thead><tr><th>Username</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php
if($staff->num_rows > 0){
    while($s = $staff->fetch_assoc()){
        $status_class = ($s['status']==='Free') ? 'status-Free' : 'status-Busy';
        echo "<tr>
                <td>{$s['Username']}</td>
                <td><span class='status-light $status_class'></span> {$s['status']}</td>
                <td><a href='?delete_user=".urlencode($s['Username'])."' class='btn btn-danger btn-sm' onclick=\"return confirm('Delete staff?');\">Delete</a></td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='3'>No staff found.</td></tr>";
}
?>
</tbody>
</table>
</div>

<!-- Users Tab -->
<div class="tab-pane fade" id="users">
<h3>All Users</h3>
<table class="table table-bordered table-hover">
<thead><tr><th>Username</th><th>Role</th><th>Date Added</th></tr></thead>
<tbody>
<?php
if($users->num_rows > 0){
    while($u = $users->fetch_assoc()){
        echo "<tr>
                <td>{$u['Username']}</td>
                <td>{$u['role']}</td>
                <td>{$u['date_added']}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='3'>No users found.</td></tr>";
}
?>
</tbody>
</table>
</div>

<!-- Reports Tab -->
<div class="tab-pane fade" id="reports">
<h3>User Reports / Complaints</h3>
<table class="table table-bordered table-hover">
<thead><tr><th>Report ID</th><th>Table</th><th>Message</th><th>Time</th></tr></thead>
<tbody>
<?php
if($reports->num_rows > 0){
    while($r = $reports->fetch_assoc()){
        echo "<tr>
                <td>{$r['report_id']}</td>
                <td>{$r['table_number']}</td>
                <td>".htmlspecialchars($r['message'])."</td>
                <td>{$r['created_at']}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='4'>No reports found.</td></tr>";
}
?>
</tbody>
</table>
</div>

<!-- Financial Statement Tab -->
<div class="tab-pane fade" id="financial">
<h3>Financial Statement</h3>
<div class="text-center mb-3">
    <button id="printFinancial" class="btn btn-primary" onclick="window.print()">🖨️ Print Statement</button>
</div>
<div class="table-responsive">
<table class="table table-bordered table-hover">
<thead class="table-dark">
<tr>
<th>Date</th>
<th>Item</th>
<th>Quantity Sold</th>
<th>Unit Price (KES)</th>
<th>Revenue (KES)</th>
</tr>
</thead>
<tbody>
<?php
$stmt = $conn->prepare("
    SELECT DATE(order_time) AS order_date, items, SUM(quantity) AS qty_sold, price, SUM(quantity*price) AS revenue
    FROM orders
    GROUP BY order_date, items, price
    ORDER BY order_date DESC, revenue DESC
");
$stmt->execute();
$result = $stmt->get_result();

$totalRevenue = 0;
if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        echo "<tr>
                <td>{$row['order_date']}</td>
                <td>".htmlspecialchars($row['items'])."</td>
                <td>{$row['qty_sold']}</td>
                <td>".number_format($row['price'],2)."</td>
                <td>".number_format($row['revenue'],2)."</td>
              </tr>";
        $totalRevenue += $row['revenue'];
    }
} else {
    echo "<tr><td colspan='5'>No orders found.</td></tr>";
}
?>
</tbody>
<tfoot>
<tr class="table-success">
<th colspan="4">Total Revenue</th>
<th><?php echo number_format($totalRevenue,2); ?> KES</th>
</tr>
</tfoot>
</table>
</div>
</div>

</div>

<!-- Logout Button -->
<div class="logout-btn text-center">
    <a href="logout.php" class="btn btn-danger btn-lg">Logout</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
