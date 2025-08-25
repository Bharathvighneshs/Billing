<?php
header('Content-Type: application/json');
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get mobile from query string
$mobile = isset($_GET['mobile']) ? $_GET['mobile'] : '';

if ($mobile !== '') {
    $mobile = mysqli_real_escape_string($conn, $mobile);
    $sql = "SELECT * FROM customers WHERE mobile = '$mobile' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $customer = mysqli_fetch_assoc($result);
        echo json_encode($customer);
    } else {
        echo json_encode(null);
    }
} else {
    echo json_encode(null);
}

mysqli_close($conn);
?>
