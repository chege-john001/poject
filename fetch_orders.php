<?php
session_start();
include 'db_connect.php';

// Ensure customer session is valid
if(!isset($_SESSION['table_number']) || $_SESSION['role'] !== 'customer') exit;

$table_number = $_SESSION['table_number'];
$session_id = session_id(); // only fetch orders for this customer session

// Fetch orders for this table AND session
$result = $conn->query("
    SELECT * FROM orders 
    WHERE table_number='$table_number' AND session_id='$session_id'
    ORDER BY order_time DESC
");

if($result->num_rows == 0){
    echo '<tr><td colspan="7" style="text-align:center;">No orders yet.</td></tr>';
    exit;
}

// Output each order row
while($row = $result->fetch_assoc()){
    echo '<tr>
        <td style="font-size:0.85em;">'. $row['order_id'] .'</td>
        <td>'. htmlspecialchars($row['items']) .'</td>
        <td>'. $row['quantity'] .'</td>
        <td>'. number_format($row['price'], 2) .'</td>
        <td>'. htmlspecialchars($row['staff_name']) .'</td>
        <td>'. htmlspecialchars($row['status']) .'</td>
        <td>'. $row['order_time'] .'</td>
    </tr>';
}
?>

