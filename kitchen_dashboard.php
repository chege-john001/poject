<?php
session_start();
include 'db_connect.php';

// Only chief/kitchen
if(!isset($_SESSION['username']) || $_SESSION['username']!=='chief' || $_SESSION['role']!=='kitchen'){
    header("Location: login.php");
    exit;
}

// AJAX order update handler
if(isset($_POST['ajax_order_id'], $_POST['ajax_action'])){
    $order_id = intval($_POST['ajax_order_id']);
    $action = $_POST['ajax_action'];
    $valid_status = ['Pending','In Progress','Ready'];

    if(in_array($action, $valid_status)){
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
        $stmt->bind_param("si",$action,$order_id);
        if($stmt->execute()){
            echo json_encode(['success'=>true,'new_status'=>$action]);
        } else {
            echo json_encode(['success'=>false,'error'=>'DB update failed']);
        }
    } else {
        echo json_encode(['success'=>false,'error'=>'Invalid action']);
    }
    exit;
}

// Fetch all orders
$orders_stmt = $conn->prepare("SELECT * FROM orders ORDER BY table_number ASC, order_time ASC");
$orders_stmt->execute();
$result = $orders_stmt->get_result();

$orders_by_table = [];
while($o = $result->fetch_assoc()) $orders_by_table[$o['table_number']][] = $o;

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kitchen Dashboard - Choma Grill</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background:#0D1B2A; color:#FFD700; font-family:Arial,sans-serif; padding:20px; }
.card { background-color: rgba(13,27,42,0.95); border:3px solid #FFD700; border-radius:20px; padding:20px; margin-bottom:20px; }
h2,h3 { color:#FFD700; }
.table th { background-color:#1e90ff; color:#fff; text-align:center; }
.table td { text-align:center; }
.status-badge { padding:5px 12px; border-radius:12px; font-weight:bold; font-size:0.9rem; }
.status-Pending { background-color:#ff9800; color:#000; }
.status-In-Progress { background-color:#03a9f4; color:#fff; }
.status-Ready { background-color:#4caf50; color:#fff; }
.btn-status { margin:2px; font-weight:bold; border:none; border-radius:5px; padding:5px 10px; color:#fff; cursor:pointer; }
.btn-status-start { background-color:#28a745; }
.btn-status-ready { background-color:#dc3545; }
.logout-btn { margin-top:20px; }
</style>
</head>
<body>

<div class="card">
<h2>Kitchen Dashboard - Chief</h2>

<?php if(!empty($orders_by_table)): ?>
    <?php foreach($orders_by_table as $table=>$orders): ?>
        <h3>Table <?php echo htmlspecialchars($table); ?></h3>
        <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead><tr><th>Order ID</th><th>Item</th><th>Qty</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach($orders as $o):
                $cls = str_replace(' ','-',$o['status']); ?>
                <tr>
                    <td><?php echo $o['order_id']; ?></td>
                    <td><?php echo htmlspecialchars($o['items']); ?></td>
                    <td><?php echo $o['quantity']; ?></td>
                    <td><span class="status-badge status-<?php echo $cls; ?>"><?php echo $o['status']; ?></span></td>
                    <td>
                        <?php
                        $next = '';
                        if($o['status']==='Pending') $next='In Progress';
                        elseif($o['status']==='In Progress') $next='Ready';
                        ?>
                        <?php if($next): ?>
                        <button class="btn-status <?php echo ($next==='Ready')?'btn-status-ready':'btn-status-start'; ?>" 
                                onclick="updateStatus(<?php echo $o['order_id']; ?>,'<?php echo $next; ?>',this)">
                            <?php echo $next; ?>
                        </button>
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
<?php else: ?>
    <p>No orders yet.</p>
<?php endif; ?>

<form method="POST" action="logout.php">
    <button type="submit" class="btn btn-danger w-100 logout-btn">Logout</button>
</form>
</div>

<script>
function updateStatus(orderId, nextStatus, btn){
    fetch('kitchen_dashboard.php', {
        method:'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `ajax_order_id=${orderId}&ajax_action=${encodeURIComponent(nextStatus)}`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            const row = btn.closest('tr');
            const badge = row.querySelector('.status-badge');
            badge.textContent = data.new_status;
            badge.className = 'status-badge status-' + data.new_status.replace(' ','-');
            
            if(data.new_status==='In Progress'){
                btn.textContent='Ready';
                btn.className='btn-status btn-status-ready';
            } else if(data.new_status==='Ready'){
                btn.remove();
            }
        } else {
            alert('Update failed: ' + (data.error || 'Unknown error'));
        }
    });
}
</script>

</body>
</html>


