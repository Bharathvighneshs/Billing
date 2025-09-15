<?php
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get duration filter
$duration = $_GET['duration'] ?? 'today';

$end_date = date('Y-m-d'); // always today
$start_date = $end_date;   // default = today

if($duration == '1month'){
    $start_date = date('Y-m-d', strtotime('-1 month'));
} elseif($duration == '3month'){
    $start_date = date('Y-m-d', strtotime('-3 month'));
} elseif($duration == '1year'){
    $start_date = date('Y-m-d', strtotime('-1 year'));
}



if ($duration == 'today'){

    $query = "
    SELECT t.transaction_id, t.customer_name, t.created_at, t.grand_total,
           SUM(i.amount * i.tax_rate / 100) AS total_tax
    FROM transactions t
    JOIN transaction_items i ON t.transaction_id = i.transaction_id
    -- WHERE DATE(t.created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY t.transaction_id
    ORDER BY t.created_at DESC
";
}
else{

$query = "
    SELECT t.transaction_id, t.customer_name, t.created_at, t.grand_total,
           SUM(i.amount * i.tax_rate / 100) AS total_tax
    FROM transactions t
    JOIN transaction_items i ON t.transaction_id = i.transaction_id
    WHERE t.created_at BETWEEN '{$start_date} 00:00:00' AND '{$end_date} 23:59:59'
    GROUP BY t.transaction_id
    ORDER BY t.created_at DESC
";
}





$result = mysqli_query($conn, $query);
$sales = [];

if ($result) {
    while($row = mysqli_fetch_assoc($result)){
        // Split total tax into CGST + SGST (50% each) for B2C
        $cgst = $sgst = $row['total_tax'] / 2;
        $igst = 0; // assuming intra-state

        $sales[] = [
            'transaction_id' => $row['transaction_id'],
            'created_at' => $row['created_at'],
            'customer_name' => $row['customer_name'],
            'grand_total' => (float)$row['grand_total'],
            'cgst' => round($cgst,2),
            'sgst' => round($sgst,2),
            'igst' => round($igst,2)
        ];
    }
}

echo json_encode($sales);
?>
