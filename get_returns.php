<?php
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$duration = $_GET['duration'] ?? 'today';
$start_date = $end_date = date('Y-m-d');

if($duration == '1month'){
    $start_date = date('Y-m-d', strtotime('-1 month'));
} elseif($duration == '3month'){
    $start_date = date('Y-m-d', strtotime('-3 month'));
} elseif($duration == '1year'){
    $start_date = date('Y-m-d', strtotime('-1 year'));
}

$stmt = $conn->prepare("
    SELECT r.credit_note_no, r.credit_note_date, r.transaction_id as original_invoice, 
           r.taxable_value as total, r.cgst, r.sgst, r.igst
    FROM sales_returns r
    WHERE DATE(r.credit_note_date) BETWEEN :start AND :end
    ORDER BY r.credit_note_date DESC
");
$stmt->execute(['start'=>$start_date, 'end'=>$end_date]);
$returns = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($returns);
?>
