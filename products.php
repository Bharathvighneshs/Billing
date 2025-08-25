<?php
header('Content-Type: application/json');
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

/** 🔍 Search products **/
if ($action == 'search') {
    $search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
    $sql = "SELECT * FROM products 
            WHERE name LIKE '%$search%' OR code LIKE '%$search%' OR category LIKE '%$search%' 
            ORDER BY id DESC";
    $res = mysqli_query($conn, $sql);
    $products = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $products[] = $row;
    }
    echo json_encode($products);
}

/** 📦 Get single product **/
elseif ($action == 'get') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $sql = "SELECT * FROM products WHERE id='$id' LIMIT 1";
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        echo json_encode(mysqli_fetch_assoc($res));
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
    }
}

/** ➕ Add product **/
elseif ($action == 'add') {
    $name     = $_POST['productName'];
    $code     = $_POST['productCode'];
    $price    = $_POST['productPrice'];
    $stock    = $_POST['productStock'];
    $category = $_POST['productCategory'];
    $tax      = $_POST['productTaxRate'];
    $status   = "Active"; 

    $sql = "INSERT INTO products (name, code, price, stock, category, tax_rate, status) 
            VALUES ('$name','$code','$price','$stock','$category','$tax','$status')";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'message' => 'Product added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
}

/** 📋 List all products **/
elseif ($action == 'list') {
    $sql = "SELECT * FROM products ORDER BY id DESC";
    $res = mysqli_query($conn, $sql);
    $products = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $products[] = $row;
    }
    echo json_encode($products);
}

/** ✏️ Edit product **/
elseif ($action == 'edit') {
    $id       = $_POST['id'];
    $name     = $_POST['name'];
    $code     = $_POST['code'];
    $price    = $_POST['price'];
    $stock    = $_POST['stock'];
    $category = $_POST['category'];
    $tax      = $_POST['taxRate'];
    $status   = $_POST['status'];

    $sql = "UPDATE products 
            SET name='$name', code='$code', price='$price', stock='$stock', 
                category='$category', tax_rate='$tax', status='$status' 
            WHERE id='$id'";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
}

/** 🗑️ Delete product **/
elseif ($action == 'delete') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id > 0) {
        $sql = "DELETE FROM products WHERE id='$id'";
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    }
}

/** 🔄 Update stock **/
elseif ($action == 'updateStock') {
    $id = intval($_POST['id']);
    $change = intval($_POST['change']); // can be -1, +1, -5, etc.

    $sql = "UPDATE products 
            SET stock = stock + $change 
            WHERE id = $id AND stock + $change >= 0";

    if (mysqli_query($conn, $sql)) {
        if (mysqli_affected_rows($conn) > 0) {
            echo json_encode(['success' => true, 'message' => 'Stock updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
}

mysqli_close($conn);
?>
