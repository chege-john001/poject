<?php
session_start();
include 'db_connect.php';
if(!isset($_SESSION['username']) || $_SESSION['role']!=='staff') header("Location: login.php");
$staff_username=$_SESSION['username'];

// Handle order status update
if(isset($_GET['order_id'],$_GET['action'])){
    $order_id=intval($_GET['order_id']);
    $action=$_GET['action'];
    $valid_status=['Pending','In Progress','Ready'];

    $check_stmt=$conn->prepare("SELECT staff_name FROM orders WHERE order_id=?");
    $check_stmt->bind_param("i",$order_id);
    $check_stmt->execute();
    $res=$check_stmt->get_result()->fetch_assoc();

    if($res && $res['staff_name']===$staff_username && in_array($action,$valid_status)){
        $stmt=$conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
        $stmt->bind_param("si",$action,$order_id);
        $stmt->execute();

        if($action==='Ready'){
            $update_staff=$conn->prepare("UPDATE user SET status='Free' WHERE Username=?");
            $update_staff->bind_param("s",$staff_username);
            $update_staff->execute();
        }
    }
    header("Location: staff_dashboard.php");
    exit;
}

// Fetch staff orders grouped by table
$orders_stmt=$conn->prepare("SELECT * FROM orders WHERE staff_name=? ORDER BY table_number ASC, order_time ASC");
$orders_stmt->bind_param("s",$staff_username);
$orders_stmt->execute();
$result=$orders_stmt->get_result();

$orders_by_table=[];
while($o=$result->fetch_assoc()) $orders_by_table[$o['table_number']][]=$o;

// Staff status
$status_stmt=$conn->prepare("SELECT status FROM user WHERE Username=?");
$status_stmt->bind_param("s",$staff_username);
$status_stmt->execute();
$staff_status=$status_stmt->get_result()->fetch_assoc()['status'];
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff Dashboard - Choma Grill</title>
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
</style>
</head>
<body>

<div class="card">
<h2>Welcome, <?php echo htmlspecialchars($staff_username); ?>!</h2>
<p>Status: <span class="status-light <?php echo ($staff_status==='Free') ? 'status-Free' : 'status-Busy'; ?>"></span> <?php echo $staff_status; ?></p>

<?php if(!empty($orders_by_table)): ?>

```
<?php foreach($orders_by_table as $table=>$orders): ?>
    <h3>Table <?php echo htmlspecialchars($table); ?></h3>
    <div class="table-responsive">
    <table class="table table-bordered table-hover">
    <thead><tr><th>Order ID</th><th>Item</th><th>Qty</th><th>Price</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($orders as $o):
        $cls=str_replace(' ','-',$o['status']); ?>
        <tr>
            <td><?php echo $o['order_id']; ?></td>
            <td><?php echo htmlspecialchars($o['items'] ?? $o['item_name']); ?></td>
            <td><?php echo $o['quantity']; ?></td>
            <td><?php echo $o['price'] ?? '-'; ?></td>
            <td><span class="status-badge status-<?php echo $cls; ?>"><?php echo $o['status']; ?></span></td>
            <td>
                <?php
                $next='';
                if($o['status']==='Pending') $next='In Progress';
                elseif($o['status']==='In Progress') $next='Ready';
                if($next): ?>
                    <a href="?order_id=<?php echo $o['order_id']; ?>&action=<?php echo $next; ?>" class="btn-status <?php echo ($next==='Ready')?'btn-status-ready':'btn-status-start'; ?>"><?php echo $next; ?></a>
                <?php else: ?>
                    <span class="status-badge status-Ready">✔ Ready</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    </table>
    </div>
<?php endforeach; ?>
```

<?php else: ?>

```
<p>No orders assigned to you.</p>
```

<?php endif; ?>

<form method="POST" action="logout.php">
    <button type="submit" class="btn btn-danger w-100 logout-btn">Logout</button>
</form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>








