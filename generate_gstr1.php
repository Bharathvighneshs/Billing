<?php 
header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get duration filter
$duration = $_GET['duration'] ?? 'today';
$start_date = $end_date = date('Y-m-d');

if ($duration == '1month') {
    $start_date = date('Y-m-d', strtotime('-1 month'));
} elseif ($duration == '3month') {
    $start_date = date('Y-m-d', strtotime('-3 month'));
} elseif ($duration == '1year') {
    $start_date = date('Y-m-d', strtotime('-1 year'));
}

// ==================== B2CS (Sales) ====================
$query = "
    SELECT t.transaction_id, t.customer_name, t.created_at, t.grand_total,
           i.product_id, i.product_name, i.product_code as hsn, 
           i.quantity, i.amount, i.tax_rate, i.cgst, i.sgst, i.igst
    FROM transactions t
    JOIN transaction_items i ON t.transaction_id = i.transaction_id
    WHERE DATE(t.created_at) BETWEEN ? AND ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();
$salesItems = $result->fetch_all(MYSQLI_ASSOC);

// ==================== Sales Returns (CDNUR) ====================
$query = "
    SELECT r.credit_note_no, r.credit_note_date, r.transaction_id as original_invoice,
           r.product_id, p.name as product_name, p.code as hsn,
           r.quantity, r.taxable_value, r.cgst, r.sgst, r.igst
    FROM sales_returns r
    JOIN products p ON r.product_id = p.id
    WHERE DATE(r.credit_note_date) BETWEEN ? AND ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();
$returnItems = $result->fetch_all(MYSQLI_ASSOC);

// ==================== HSN Summary ====================
$hsnSummary = [];
foreach ($salesItems as $item) {
    $hsn = $item['hsn'];
    if (!isset($hsnSummary[$hsn])) {
        $hsnSummary[$hsn] = [
            'hsn_sc' => $hsn,
            'desc'   => $item['product_name'],
            'uqc'    => 'NOS',
            'qty'    => 0,
            'txval'  => 0,
            'camt'   => 0,
            'samt'   => 0,
            'iamt'   => 0,
            'csamt'  => 0
        ];
    }
    $hsnSummary[$hsn]['qty']   += $item['quantity'];
    $hsnSummary[$hsn]['txval'] += $item['amount'];
    $hsnSummary[$hsn]['camt']  += $item['cgst'];
    $hsnSummary[$hsn]['samt']  += $item['sgst'];
    $hsnSummary[$hsn]['iamt']  += $item['igst'];
}

// ==================== Build JSON ====================
$gstr1 = [
    'gstin' => '32ABCDE1234F1Z5',   // replace with your GSTIN
    'fp'    => date('my'),          // current month-year
    'b2cs'  => $salesItems,
    'cdnur' => $returnItems,
    'hsn'   => array_values($hsnSummary)
];

echo json_encode($gstr1, JSON_PRETTY_PRINT);
?>
