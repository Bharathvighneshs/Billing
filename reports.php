<?php
header('Content-Type: application/json');
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');
if (!$conn) { echo json_encode(['error'=>'DB connection failed']); exit; }

$action = isset($_GET['action']) ? $_GET['action'] : 'summary';

if ($action == 'summary') {
    $today = date('Y-m-d');
    
    // Today's transactions
    $res = mysqli_query($conn, "SELECT * FROM transactions WHERE DATE(created_at)='$today'");
    $transactions = [];
    $todaySales = 0;
    while($row = mysqli_fetch_assoc($res)) {
        $transactions[] = $row;
        $todaySales += $row['grand_total'];
    }
    
    // Low stock count
    $res = mysqli_query($conn, "SELECT COUNT(*) AS lowStock FROM products WHERE stock<=5 AND status='active'");
    $lowStock = mysqli_fetch_assoc($res)['lowStock'];
    
    echo json_encode([
        'todaySales' => $todaySales,
        'todayTransactions' => count($transactions),
        'lowStockItems' => $lowStock
    ]);
}

elseif ($action == 'transactions') {
    $res = mysqli_query($conn, "SELECT * FROM transactions ORDER BY created_at DESC LIMIT 20");
    $transactions = [];
    while($row = mysqli_fetch_assoc($res)) {
        $resItems = mysqli_query($conn, "SELECT * FROM transaction_items WHERE transaction_id='{$row['transaction_id']}'");
        $items = [];
        while($item = mysqli_fetch_assoc($resItems)) $items[] = $item;
        $row['items'] = $items;
        $transactions[] = $row;
    }
    echo json_encode($transactions);
}

mysqli_close($conn);
?>
