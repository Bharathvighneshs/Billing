<?php
header('Content-Type: application/json');

// Connect to the database
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get the search query from the URL
$search = isset($_GET['q']) ? $_GET['q'] : '';
$searchTerm = "%" . $search . "%";

// Prepare the SQL query to prevent SQL Injection
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE name LIKE ? OR code LIKE ? LIMIT 10");

if (!$stmt) {
    echo json_encode(['error' => 'Failed to prepare statement']);
    exit;
}

// Bind the parameter (s = string)
mysqli_stmt_bind_param($stmt, "ss", $searchTerm, $searchTerm);

// Execute the statement
mysqli_stmt_execute($stmt);

// Get the result set
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    echo json_encode(['error' => 'Query execution failed']);
    exit;
}

// Fetch all products into an array
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $products[] = $row;
}

// Send the products array as JSON
echo json_encode($products);

// Close the statement and connection
mysqli_stmt_close($stmt);
mysqli_close($conn);

?>