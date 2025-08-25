<?php
header('Content-Type: application/json');
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$txnId = isset($_GET['txn_id']) ? mysqli_real_escape_string($conn, $_GET['txn_id']) : '';

if ($txnId == '') {
    echo json_encode(['error' => 'Transaction ID required']);
    exit;
}

// Fetch transaction
$txnQuery = "SELECT * FROM transactions WHERE txn_id = '$txnId'";
$txnResult = mysqli_query($conn, $txnQuery);

if (mysqli_num_rows($txnResult) == 0) {
    echo json_encode(['error' => 'Transaction not found']);
    exit;
}

$transaction = mysqli_fetch_assoc($txnResult);

// Fetch items
$itemsQuery = "SELECT ti.*, p.name FROM transaction_items ti 
               JOIN products p ON ti.product_id = p.id 
               WHERE ti.transaction_id = " . $transaction['id'];
$itemsResult = mysqli_query($conn, $itemsQuery);

$items = [];
while ($row = mysqli_fetch_assoc($itemsResult)) {
    $items[] = $row;
}

$transaction['items'] = $items;
echo json_encode($transaction);
mysqli_close($conn);
?>
