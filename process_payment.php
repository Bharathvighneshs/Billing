<?php
header('Content-Type: application/json');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

// Database connection
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');
if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

// Get JSON data from JS
$data = json_decode(file_get_contents('php://input'), true);

// DEBUG: log input (for checking what frontend sends)
file_put_contents("debug_log.txt", print_r($data, true));

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

// Validate customer
$customerName = isset($data['customer']['name']) ? mysqli_real_escape_string($conn, $data['customer']['name']) : '';
$customerMobile = isset($data['customer']['mobile']) ? mysqli_real_escape_string($conn, $data['customer']['mobile']) : '';
if (!$customerName || !$customerMobile) {
    echo json_encode(['success' => false, 'error' => 'Customer information missing']);
    exit;
}

// Save customer if not exists
$checkCustomer = mysqli_query($conn, "SELECT id FROM customers WHERE mobile='$customerMobile'");
if (!$checkCustomer) {
    echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
    exit;
}
if (mysqli_num_rows($checkCustomer) == 0) {
    mysqli_query($conn, "INSERT INTO customers (name, mobile) VALUES ('$customerName', '$customerMobile')");
}

// Transaction info
$txnId = isset($data['txnId']) ? mysqli_real_escape_string($conn, $data['txnId']) : uniqid('TXN_');
$subtotal = isset($data['subtotal']) ? (float)$data['subtotal'] : 0;
$discount = isset($data['discount']) ? (float)$data['discount'] : 0;
$tax = isset($data['tax']) ? (float)$data['tax'] : 0;
$grandTotal = isset($data['grandTotal']) ? (float)$data['grandTotal'] : 0;
$paymentMethod = isset($data['payment_method']) ? mysqli_real_escape_string($conn, $data['payment_method']) : 'cash';
$cashier = 'cashier';

// Insert transaction
$query = "INSERT INTO transactions 
    (transaction_id, customer_name, customer_mobile, subtotal, discount, tax, grand_total, payment_method, cashier, created_at)
    VALUES ('$txnId','$customerName','$customerMobile',$subtotal,$discount,$tax,$grandTotal,'$paymentMethod','$cashier',NOW())";

if (!mysqli_query($conn, $query)) {
    echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
    exit;
}

$transactionId = mysqli_insert_id($conn);

// Save transaction items & calculate per-item tax
$itemsResponse = [];
if (!empty($data['items']) && is_array($data['items'])) {
    foreach ($data['items'] as $item) {
        $productId = isset($item['id']) ? (int)$item['id'] : 0;
        $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
        $price = isset($item['price']) ? (float)$item['price'] : 0;
        $taxRate = isset($item['taxRate']) ? (float)$item['taxRate'] : 0;
        $name = isset($item['name']) ? mysqli_real_escape_string($conn, $item['name']) : '';

        if ($productId && $quantity) {
            $itemTax = $taxRate ? ($price * $quantity * $taxRate / 100) : 0;
            $amount = $price * $quantity;

            $cgst = $sgst = $itemTax / 2;
            $igst = 0; // Modify logic if you want IGST instead (interstate sales)

            // Insert item with CGST/SGST/IGST
            mysqli_query($conn, "INSERT INTO transaction_items 
                (transaction_id, product_id, product_name, quantity, rate, amount, tax_rate, cgst, sgst, igst) 
                VALUES ('$txnId', '$productId', '$name', '$quantity', '$price', '$amount', '$taxRate', '$cgst', '$sgst', '$igst')");


            mysqli_query($conn, "UPDATE products SET stock = stock - $quantity WHERE id = $productId");

            $itemsResponse[] = [
                'id' => $productId,
                'name' => $item['name'],
                'quantity' => $quantity,
                'price' => $price,
                'amount' => $amount,
                'taxRate' => $taxRate,
                'taxAmount' => $itemTax
            ];
        }
    }
}

// ✅ Fetch back full transaction details (for bill preview)
$txnQuery = mysqli_query($conn, "SELECT * FROM transactions WHERE id = $transactionId");
$txnData = mysqli_fetch_assoc($txnQuery);

// Return success JSON with full bill details
echo json_encode([
    'success' => true,
    'message' => 'Payment processed successfully',
    'transaction' => [
        'id' => $txnData['transaction_id'],
        'date' => $txnData['created_at'],
        'customer' => [
            'name' => $txnData['customer_name'],
            'mobile' => $txnData['customer_mobile']
        ],
        'cashier' => $txnData['cashier'],
        'items' => $itemsResponse,
        'subtotal' => (float)$txnData['subtotal'],
        'discount' => [
            'percentage' => $txnData['discount'] > 0 ? round(($txnData['discount'] / $txnData['subtotal']) * 100, 2) : 0,
            'amount' => (float)$txnData['discount']
        ],
        'tax' => (float)$txnData['tax'],
        'grandTotal' => (float)$txnData['grand_total'],
        'paymentMethod' => $txnData['payment_method']
    ]
]);
exit;
?>
