<?php
$conn = mysqli_connect('localhost', 'root', 'root123', 'billing');

if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXFORZE Supermarket - Billing System</title>
    <link rel="stylesheet" href="style1.css">
    <link rel="stylesheet" href="cart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- <script src="script1.js" defer></script> -->
</head>
<body>
    <!-- Main Application -->
    <div id="mainApp" class="app-container">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <h1><i class="fas fa-shopping-cart"></i> NEXFORZE Supermarket</h1>
                <span id="currentUser" class="user-info"></span>
            </div>
        </header>

        <!-- Navigation Tabs -->
        <nav class="nav-tabs">
            <button class="tab-btn active" data-tab="billing" onclick="showTab('billing',this)">
                <i class="fas fa-cash-register"></i> Billing
            </button>
            <button class="tab-btn " data-tab="inventory" id="inventoryTab" onclick="showTab('inventory',this)">
                <i class="fas fa-boxes"></i> Inventory
            </button>
            <button class="tab-btn" data-tab="reports" id="reportsTab" onclick="showTab('reports',this); loadReports()">
                <i class="fas fa-chart-bar"></i> Reports
            </button>

            <a href="./demo.html">date_modify</a>
        </nav>

        <!-- Billing Tab -->
        <div id="billing" class="tab-content active">
            <div class="billing-layout">
                <!-- Left Panel - Product Search & Cart -->
                <div class="left-panel">
                    <!-- Customer Information -->
                    <div class="section customer-section">
                        <h3><i class="fas fa-user"></i> Customer Information</h3>
                        <div class="customer-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Customer Name *</label>
                                    <input type="text" id="customerName" placeholder="Enter customer name" required>
                                </div>
                                <div class="form-group">
                                    <label>Mobile Number *</label>
                                    <input type="tel" id="customerMobile" placeholder="Enter mobile number" required pattern="[0-9]{10}">
                                </div>
                            </div>  
                            <div class="customer-actions">
                                <button type="button" id="searchCustomer" class="btn secondary" onclick="searchCustomer()">
                                <i class="fas fa-search"></i> Search Existing
                                </button>

                                <button type="button" id="clearCustomer" class="btn danger" onclick="clearCustomer()">
                                    <i class="fas fa-times"></i> Clear
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Product Search -->
                    <div class="section product-search-section">
                        <h3><i class="fas fa-search"></i> Add Products</h3>
                        <div class="search-container">
                            <input type="text" id="productSearch" placeholder="Search products...">
                            <div id="searchResults"></div>
                        </div>
                        <div id="searchResults" class="search-results"></div>
                    </div>

                    <!-- Shopping Cart -->
                    <div class="section cart-section">
                        <h3><i class="fas fa-shopping-cart"></i> Shopping Cart</h3>
                        <div class="cart-items" id="cartItems">
                            <div class="empty-cart">
                                <i class="fas fa-shopping-cart"></i>
                                <p>Cart is empty. Add products to start billing.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Panel - Bill Summary & Actions -->
                <div class="right-panel">
                    <div class="section bill-summary">
                        <h3><i class="fas fa-receipt"></i> Bill Summary</h3>
                        <div class="summary-details">
                            <div class="summary-row">
                                <span>Items:</span>
                                <span id="totalItems">0</span>
                            </div>
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span id="subtotal">₹0.00</span>
                            </div>
                            <div class="summary-row hidden">
                                <span>Discount:</span>
                                <span id="totalDiscount">₹0.00</span>
                            </div>
                            <div class="summary-row">
                                <span>Tax (GST):</span>
                                <span id="taxAmount">₹0.00</span>
                            </div>
                            <div class="summary-row total">
                                <span>Grand Total:</span>
                                <span id="grandTotal">₹0.00</span>
                            </div>
                        </div>

                        <!-- Discount Section -->
                        

                        <!-- Action Buttons -->
                        <div class="action-buttons">
                            <button type="button" id="clearCart" class="btn danger" onclick="clearCart()">
                                <i class="fas fa-trash"></i> Clear Cart
                            </button>
                            <button class="btn success hello" id="processPayment"  onclick="showPaymentModal()"><i class="fas fa-credit-card"></i> Process Payment
                            </button>
                                
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inventory Tab -->
            <div id="inventory" class="tab-content">
                <div class="inventory-layout">
                    <!-- Add Product Section -->
                    <div class="section add-product-section">
                        <h3><i class="fas fa-plus"></i> Add New Product</h3>
                        <form id="addProductForm" class="product-form" onsubmit="addProduct(event)">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Product Name *</label>
                                    <input type="text" id="productName" name="productName" required>
                                </div>
                                <div class="form-group">
                                    <label>Product Code *</label>
                                    <input type="text" id="productCode" name="productCode" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Price (₹) *</label>
                                    <input type="number" id="productPrice" name="productPrice" step="0.01" min="0" required>
                                </div>
                                <div class="form-group">
                                    <label>Initial Stock *</label>
                                    <input type="number" id="productStock" name="productStock" min="0" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Category</label>
                                    <select id="productCategory" name="productCategory">
                                        <option value="General">General</option>
                                        <option value="Electronics">Electronics</option>
                                        <option value="Grocery">Grocery</option>
                                        <option value="Dairy">Dairy</option>
                                        <option value="Beverages">Beverages</option>
                                        <option value="Snacks">Snacks</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Tax Rate (%)</label>
                                    <input type="number" id="productTaxRate" name="productTaxRate" value="18" min="0" max="100" step="0.01">
                                </div>
                            </div>
                            <button type="submit" class="btn primary">
                                <i class="fas fa-plus"></i> Add Product
                            </button>
                        </form>
                    </div>
                </div>
            

                <!-- Product List -->
                <div class="section product-list-section">
                    <div class="section-header">
                        <h3><i class="fas fa-list"></i> Product Inventory</h3>
                        <div class="search-filter">
                            <input type="text" id="inventorySearch" placeholder="Search products...">
                        </div>
                    </div>
                    <div class="table-container">
                        <table id="productTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="productTableBody">
                                <!-- Products will be populated here -->
                            </tbody>
                        </table>
                    </div>
                </div>

<div id="editModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeEditForm()">&times;</span>
    <h3>Edit Product</h3>
    <form id="updateProductForm">
        <input type="hidden" name="id" id="editId">

        <label>Product Name</label>
        <input type="text" name="name" id="editName" required><br>

        <label>Code</label>
        <input type="text" name="code" id="editCode" required><br>

        <label>Price</label>
        <input type="number" name="price" id="editPrice" required><br>

        <label>Stock</label>
        <input type="number" name="stock" id="editStock" required><br>

        <label>Category</label>
        <input type="text" name="category" id="editCategory" required><br>

        <label>Tax Rate</label>
        <input type="number" name="taxRate" id="editTaxRate" required><br>

        <label>Status</label>
        <select name="status" id="editStatus" required>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select><br><br>

        <button type="submit" class="btn">Update Product</button>
        <button type="button" class="btn cancel" onclick="closeEditForm()">Cancel</button>
    </form>
  </div>
</div>
            </div>
        </div>

        <!-- Reports Tab -->
        <div id="reports" class="tab-content">
            <div class="reports-layout">
                <!-- Sales Summary -->
                <div class="section sales-summary">
                    <h3><i class="fas fa-chart-line"></i> Sales Summary</h3>
                    <div class="summary-cards">
                        <div class="summary-card">
                            <div class="card-icon"><i class="fas fa-rupee-sign"></i></div>
                            <div class="card-info">
                                <h4 id="todaySales">₹0.00</h4>
                                <p>Today's Sales</p>
                            </div>
                        </div>
                        <div class="summary-card">
                            <div class="card-icon"><i class="fas fa-receipt"></i></div>
                            <div class="card-info">
                                <h4 id="todayTransactions">0</h4>
                                <p>Today's Transactions</p>
                            </div>
                        </div>
                        <div class="summary-card">
                            <div class="card-icon"><i class="fas fa-boxes"></i></div>
                            <div class="card-info">
                                <h4 id="lowStockItems">0</h4>
                                <p>Low Stock Alerts</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transaction History -->
                <div class="section transaction-history">
                    <div class="section-header">
                        <h3><i class="fas fa-history"></i> Transaction History</h3>
                        <div class="date-filter">
                            <input type="date" id="fromDate">
                            <input type="date" id="toDate">
                            <button id="filterTransactions" class="btn primary">Filter</button>
                        </div>
                    </div>
                    <div class="table-container">
                        <table id="transactionTable" class="data-table">
                            <thead>
                                <tr>
                                    <th>Bill ID</th>
                                    <th>Date/Time</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="transactionTableBody">
                                <!-- Transactions will be populated here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-credit-card"></i> Process Payment</h3>
                <button class="modal-close" onclick="closePaymentModal() ">&times;</button>
            </div>
            <div class="payment-details">
                <div class="payment-summary">
                    <div class="summary-row">
                        <span>Total Amount:</span>
                        <span id="paymentTotal">₹0.00</span>
                    </div>
                </div>
                <div class="payment-methods">
                    <h4>Payment Method</h4>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="paymentMethod" value="cash" checked>
                            <span><i class="fas fa-money-bill"></i> Cash</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="paymentMethod" value="card">
                            <span><i class="fas fa-credit-card"></i> Card</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="paymentMethod" value="upi">
                            <span><i class="fas fa-mobile-alt"></i> UPI</span>
                        </label>
                    </div>
                </div>
                <div class="cash-payment" id="cashPayment">
                    <div class="form-group">
                        <label>Amount Received (₹)</label>
                        <input type="number" id="amountReceived" step="0.01" min="0">
                    </div>
                    <div class="change-amount">
                        <span>Change to Return:</span>
                        <span id="changeAmount">₹0.00</span>
                    </div>
                </div>
            </div>

            <div class="modal-actions">
                <!-- <button id="cancelPayment" class="btn secondary" >Cancel</button> -->
                <button id="confirmPayment" class="btn success" onclick="processPayment()">Confirm Payment</button>
            </div>
        </div>
    </div>

    <!-- Bill Preview Modal -->
    <div id="billModal" class="modal">
        <div class="modal-content bill-modal">
            <div class="modal-header">
                <h3><i class="fas fa-receipt"></i> Bill Preview</h3>
                <button class="modal-close" onclick="closeBilling()">&times;</button>
            </div>
            <div id="billPreview" class="bill-preview">
                <!-- Bill content will be generated here -->
            </div>
            <div class="modal-actions">
                <button id="printBill" class="btn primary" onclick="printBill()">
                    <i class="fas fa-print"></i> Print Bill
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Product</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form id="editProductForm" class="product-form">
                <input type="hidden" id="editProductId">
                <div class="form-row">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" id="editProductName" required>
                    </div>
                    <div class="form-group">
                        <label>Product Code *</label>
                        <input type="text" id="editProductCode" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Price (₹) *</label>
                        <input type="number" id="editProductPrice" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Stock *</label>
                        <input type="number" id="editProductStock" min="0" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select id="editProductCategory">
                            <option value="General">General</option>
                            <option value="Electronics">Electronics</option>
                            <option value="Grocery">Grocery</option>
                            <option value="Dairy">Dairy</option>
                            <option value="Beverages">Beverages</option>
                            <option value="Snacks">Snacks</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tax Rate (%)</label>
                        <input type="number" id="editProductTaxRate" min="0" max="100" step="0.01">
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="editProductStatus">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </form>
            <div class="modal-actions">
                <button id="cancelEdit" class="btn secondary">Cancel</button>
                <button id="saveProduct" class="btn primary">Save Changes</button>
            </div>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toastContainer" class="toast-container"></div>
<script>
let cart = [];
let currentDiscount = 0;
const typingDelay = 500;
    //display tab

  function showTab(tabId, element) {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.style.display = "none";
    });

    // Show the selected tab content
    document.getElementById(tabId).style.display = "block";

    // Remove active class from all tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Add active class to clicked button
    element.classList.add('active');

    // Run extra function when inventory tab is opened
    if (tabId === "inventory") {
        loadProductTable();
    }
}


// ===== CUSTOMER FUNCTIONS =====
// Trigger search as user types
document.getElementById('productSearch').addEventListener('input', function() {
    const query = this.value.trim();
    if (query.length < 2) {
        document.getElementById('searchResults').innerHTML = ""; // clear results
        return;
    }

    fetch('products.php?action=search&q=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(products => displaySearchResults(products))
        .catch(err => console.error(err));
});

// Reuse your existing function if you want button search too
function searchProducts() {
    const query = document.getElementById('productSearch').value.trim();
    if (query.length < 2) return;

    fetch('products.php?action=search&q=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(products => displaySearchResults(products))
        .catch(err => console.error(err));
}

// Example display function
function displaySearchResults(products) {
    const container = document.getElementById('searchResults');
    container.innerHTML = "";

    if (products.length === 0) {
        container.innerHTML = "<p>No products found</p>";
        return;
    }

    products.forEach(p => {
        const item = document.createElement('div');
        item.textContent = `${p.name} - ₹${p.price}`;
        container.appendChild(item);
    });
}

function searchCustomer() {
    const mobile = document.getElementById('customerMobile').value.trim();

    if (mobile.length >= 10) {
        fetch(`customer_fetch.php?mobile=${mobile}`)
            .then(res => res.json())
            .then(customer => {
                if (customer && customer.id) {
                    document.getElementById('customerName').value = customer.name;
                    showToast('Customer found!', 'success');
                } else {
                    document.getElementById('customerName').value = '';
                    showToast('Customer not found', 'error');
                }
            })
            .catch(err => {
                console.error("Customer search error:", err);
                showToast('Error fetching customer', 'error');
            });
    }
}

function clearCustomer() {
    console.log("helli");
    document.getElementById('customerName').value = '';
    document.getElementById('customerMobile').value = '';
}

// ===== PRODUCT SEARCH & CART =====
function searchProducts() {
    const query = document.getElementById('productSearch').value.trim();
    if (query.length < 2) return;

    fetch('products.php?action=search&q=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(products => displaySearchResults(products))
        .catch(err => console.error(err));
}

function displaySearchResults(products) {
    const container = document.getElementById('searchResults');
    if (!products.length) {
        container.innerHTML = `<div>No products found</div>`;
    } else {
        container.innerHTML = products.map(p => `
            <div class="search-result-item" onclick="addToCart(${p.id})">
                <b>${p.name}</b> | Code: ${p.code} | ₹${parseFloat(p.price).toFixed(2)}
                <span class="${getStockClass(p.stock)}">Stock: ${p.stock}</span>
            </div>
        `).join('');
    }
    container.classList.add('active');
}

function getStockClass(stock) {
    if (stock === 0) return 'out';
    if (stock <= 5) return 'low';
    return '';
}

function addToCart(productId) {
    fetch('products.php?action=get&id=' + productId)
        .then(res => res.json())
        .then(product => {
            if (!product || product.stock <= 0) return showToast('Out of stock', 'error');

            let existing = cart.find(c => c.productId == product.id);

            if (existing) {
                if (existing.quantity < product.stock) {
                    existing.quantity++;

                    // 🔽 Update stock in DB (decrement by 1)
                    updateProductStock(product.id, -1);
                } else {
                    return showToast('Insufficient stock', 'error');
                }
            } else {
                cart.push({
                    productId: product.id,
                    name: product.name,
                    code: product.code,
                    price: parseFloat(product.price),
                    quantity: 1,
                    maxStock: product.stock,
                    taxRate: parseFloat(product.tax_rate) || 0
                });

                // 🔽 Update stock in DB (decrement by 1)
                updateProductStock(product.id, -1);
            }

            updateCartDisplay();
            hideSearchResults();
        });
}

function closeBillModal() {
    document.getElementById('billModal').classList.remove('active');
      clearCustomer() ;
}

function showBillPreview(transaction) {
    console.log("showBillPreview CALLED", transaction);

    const billPreview = document.getElementById('billPreview');
    billPreview.innerHTML = `
        <div class="bill-header">
            <h2>NEXFORZE SUPERMARKET</h2>
            <p>123 Main Street, City - 123456</p>
            <p>Phone: +91 1234567890 | Email: info@nexforze.com</p>
        </div>
        
        <div class="bill-info">
            <div>
                <strong>Bill ID:</strong> ${transaction.id}<br>
                <strong>Date:</strong> ${transaction.date.toLocaleDateString()}<br>
                <strong>Time:</strong> ${transaction.date.toLocaleTimeString()}
            </div>
            <div>
                <strong>Customer:</strong> ${transaction.customer.name}<br>
                <strong>Mobile:</strong> ${transaction.customer.mobile}<br>
                <strong>Cashier:</strong> ${transaction.cashier}
            </div>
        </div>
        
        <div class="bill-items">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>price</th>
                        <th>Taxrate</th>
                        <th>Taxamt</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    ${transaction.items.map(item=> `
                        <tr>
                            <td>${item.name}</td>
                            <td>${item.quantity}</td>
                            <td>₹${item.price.toFixed(2)}</td>
                            <td>${item.taxRate}%</td>
                            <td>₹${item.taxAmount}</td>
                            <td>₹${(item.price * item.quantity).toFixed(2)}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
        
        <div class="bill-totals">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>₹${transaction.subtotal.toFixed(2)}</span>
            </div>
            ${transaction.discount.amount > 0 ? `
                <div class="summary-row">
                    <span>Discount (${transaction.discount.percentage}%):</span>
                    <span>-₹${transaction.discount.amount.toFixed(2)}</span>
                </div>
            ` : ''}
            <div class="summary-row">
                <span>Tax (GST):</span>
                <span>₹${transaction.tax.toFixed(2)}</span>
            </div>
            <div class="summary-row total">
                <span><strong>Grand Total:</strong></span>
                <span><strong>₹${transaction.grandTotal.toFixed(2)}</strong></span>
            </div>
        </div>
        
        <div class="bill-footer">
            <p>Thank you for shopping with us!</p>
            <p>Have a great day!</p>
        </div>
    `;
    
    document.getElementById('billModal').classList.add('active');
      clearCustomer() ;
}
function printBill() {
    window.print();
}
function reduceStock(productId, qty) {
    fetch('products.php?action=reduceStock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${productId}&quantity=${qty}`
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            showToast(data.message, 'error');
        } else {
            showToast('Stock updated successfully', 'success');
        }
    });
}

function updateCartDisplay() {
    const container = document.getElementById('cartItems');

    if (!cart.length) {
        container.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <p>Cart is empty. Add products to start billing.</p>
            </div>`;
    } else {
        container.innerHTML = cart.map((item, idx) => `
            <div class="cart-item" id="cart-item-${idx}">
                <span class="cart-name">${item.name}</span>
                <span class="cart-price">₹${item.price.toFixed(2)}</span>
                <span class="cart-tax">(${item.taxRate}%)</span>
                <div class="cart-quantity">
                    <button onclick="updateQuantity(${idx}, -1)">-</button>
                    <input 
                        id="qty-${idx}"
                        type="number" 
                        value="${item.quantity}" 
                        min="1" 
                        max="${item.maxStock}"
                        onchange="setQuantity(${idx}, this.value)"
                    >
                    <button onclick="updateQuantity(${idx}, 1)">+</button>
                </div>
                <span class="cart-total" id="total-${idx}">₹${(item.price * item.quantity).toFixed(2)}</span>
                <button class="remove-btn" onclick="removeFromCart(${idx})">Remove</button>
            </div>
        `).join('');
    }

    updateBillSummary();
}

/** Increment / decrement **/
function updateQuantity(index, change) {
    const item = cart[index];
    const newQty = item.quantity + change;

    if (newQty <= 0) { 
        removeFromCart(index); 
        return; 
    }
    if (newQty > item.maxStock) {
        return showToast('Insufficient stock', 'error');
    }

    // 🔹 Calculate difference (newQty - oldQty)
    const diff = newQty - item.quantity;

    // Update cart quantity
    item.quantity = newQty;

    // 🔹 Update stock in database based on diff
    if (diff !== 0) {
        updateProductStock(item.productId, -diff);
    }

    updateCartDisplay();
}

function updateProductStock(productId, change) {
    fetch('products.php?action=updateStock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + productId + '&change=' + change
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            showToast(data.message || 'Stock update failed', 'error');
        }
    });
}


/** Direct quantity set (spinner or manual typing) **/
function setQuantity(index, value) {
    let qty = parseInt(value) || 1;
    const item = cart[index];

    if (qty <= 0) {
        removeFromCart(index);
        return;
    }

    if (qty > item.maxStock) {
        document.getElementById(`qty-${index}`).value = item.quantity; // reset
        return showToast('Insufficient stock', 'error');
    }

    // 🔹 Calculate difference in quantity (new - old)
    const diff = qty - item.quantity;

    if (diff !== 0) {
        // Update stock in database
        updateProductStock(item.id, -diff);
    }

    // Update cart
    item.quantity = qty;

    // ✅ Update only that row
    document.getElementById(`total-${index}`).textContent = "₹" + (item.price * qty).toFixed(2);

    updateBillSummary();
}




function removeFromCart(index) { cart.splice(index,1); updateCartDisplay(); }
function clearCart() { cart = []; currentDiscount = 0; document.getElementById('discountPercent').value=''; updateCartDisplay(); }
function hideSearchResults(){ document.getElementById('searchResults').classList.remove('active'); }

// ===== BILL & PAYMENT =====
function updateBillSummary() {
    const subtotal = cart.reduce((sum,i)=>sum+i.price*i.quantity,0);
    const discountAmt = subtotal*currentDiscount/100;
    const taxable = subtotal - discountAmt;
    const taxAmt = cart.reduce((sum,i)=>{
        const itemTotal=i.price*i.quantity;
        const itemDisc=(itemTotal/subtotal)*discountAmt||0;
        return sum + ((itemTotal-itemDisc)*i.taxRate/100);
    },0);
    const grandTotal = taxable + taxAmt;

    document.getElementById('totalItems').textContent=cart.length;
    document.getElementById('subtotal').textContent='₹'+subtotal.toFixed(2);
    document.getElementById('totalDiscount').textContent='₹'+discountAmt.toFixed(2);
    document.getElementById('taxAmount').textContent='₹'+taxAmt.toFixed(2);
    document.getElementById('grandTotal').textContent='₹'+grandTotal.toFixed(2);

    const processBtn = document.getElementById('processPayment');
    const customerName = document.getElementById('customerName').value;
    const customerMobile = document.getElementById('customerMobile').value;
    // processBtn.disabled = !(cart.length>0 && customerName && customerMobile);

    document.getElementById('paymentTotal').textContent='₹'+grandTotal.toFixed(2);
}

function applyDiscount() {
    const d = parseFloat(document.getElementById('discountPercent').value) || 0;
    if(d<0||d>100){ alert('Discount must be 0-100'); return; }
    currentDiscount = d;
    updateBillSummary();
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.remove('active');
    document.getElementById('amountReceived').value = '';
    document.getElementById('changeAmount').textContent = '₹0.00';
}

function clearCart()
{ cart=[]; 
  updateCartDisplay(); 
}

function showPaymentModal() {
    const grandTotal = parseFloat(document.getElementById('grandTotal').textContent.replace('₹', ''));
    document.getElementById('paymentTotal').textContent = `₹${grandTotal.toFixed(2)}`;
    document.getElementById('paymentModal').classList.add('active');
}

function closePaymentModal() {
    document.getElementById('paymentModal').classList.remove('active');
    document.getElementById('amountReceived').value = '';
    document.getElementById('changeAmount').textContent = '₹0.00';
}

function togglePaymentMethod() {
    const selectedMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    const cashPayment = document.getElementById('cashPayment');
    
    if (selectedMethod === 'cash') {
        cashPayment.style.display = 'block';
    } else {
        cashPayment.style.display = 'none';
    }
}

function processPayment() {
    if (!cart.length) return showToast('Cart is empty', 'error');

    const paymentMethodEl = document.querySelector('input[name="paymentMethod"]:checked');
    if (!paymentMethodEl) return showToast('Select payment method', 'error');

    const paymentMethod = paymentMethodEl.value;
    const customerName = document.getElementById('customerName').value.trim();
    const customerMobile = document.getElementById('customerMobile').value.trim();

    if (!customerName || !customerMobile) return showToast('Customer details missing', 'error');

    // Calculate totals
    const subtotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    let discountAmt = 0; // Add discount logic if needed
    const taxAmt = cart.reduce((sum, item) => {
        const itemTotal = item.price * item.quantity;
        const itemTax = item.taxRate ? (itemTotal * item.taxRate / 100) : 0;
        return sum + itemTax;
    }, 0);
    const grandTotal = subtotal - discountAmt + taxAmt;

    // Handle cash payment
    // if (paymentMethod === 'cash') {
    //     const received = parseFloat(document.getElementById('amountReceived').value) || 0;
    //     if (received < grandTotal) return showToast('Insufficient amount', 'error');
    // }

    // Prepare transaction object
    console.log("Cart contents at payment:", cart); //check

    const transaction = {
        txnId: 'TXN_' + Date.now(),
        customer: { name: customerName, mobile: customerMobile },
        items: cart.map(i => ({
            id: i.productId,
            name: i.name,
            price: i.price,
            quantity: i.quantity,
            taxRate: i.taxRate || 0
        })),
        subtotal: subtotal,
        discount: discountAmt,
        tax: taxAmt,
        grandTotal: grandTotal,
        payment_method: paymentMethod
    };

    // Send to PHP
    fetch('process_payment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(transaction)
    })
    .then(res => {
        if (!res.ok) throw new Error('Network error');
        return res.json();
    })
    .then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            updateBillSummary();
            closePaymentModal();
            clearCart();
           

            let txn = res.transaction;
                showBillPreview({
                    id: txn.id,
                    date: new Date(txn.date),
                    customer: txn.customer,
                    cashier: txn.cashier,
                    items: txn.items,
                    subtotal: txn.subtotal,
                    discount: txn.discount,
                    tax: txn.tax,
                    grandTotal: txn.grandTotal
        });
        } else {
            showToast(res.error || 'Payment failed', 'error');
        }
    })
    .catch(err => {
        console.error('Fetch error:', err);
        showToast('Server error', 'error');
    });
}

// ===== PRODUCT MANAGEMENT =====
function deleteProduct(id) {
    if (!confirm("Are you sure you want to delete this product?")) {
        return;
    }

    fetch('products.php?action=delete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'id=' + encodeURIComponent(id)
    })
    .then(res => res.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            loadProductTable(); // refresh table
        }
    })
    .catch(err => console.error("Error:", err));
}
// Open the edit form with product data
// Open modal with product data
function editProduct(id) {
    fetch('products.php?action=get&id=' + id)
        .then(res => res.json())
        .then(product => {
            if (product.error) {
                alert(product.error);
                return;
            }

            // Fill the form
            document.getElementById('editId').value = product.id;
            document.getElementById('editName').value = product.name;
            document.getElementById('editCode').value = product.code;
            document.getElementById('editPrice').value = product.price;
            document.getElementById('editStock').value = product.stock;
            document.getElementById('editCategory').value = product.category;
            document.getElementById('editTaxRate').value = product.tax_rate;
            document.getElementById('editStatus').value = product.status;

            // Show modal
            document.getElementById('editModal').style.display = 'flex';
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Something went wrong while fetching product.');
        });
}

// Close modal
function closeEditForm() {
    document.getElementById('editModal').style.display = 'none';
}



// Close if clicked outside modal
window.onclick = function(event) {
    let modal = document.getElementById('editModal');
    if (event.target === modal) {
        modal.style.display = "none";
    }
}

//close billpreview

function closeBilling() {
    document.getElementById('billModal').classList.remove('active');
}

// Close when clicking outside the modal box
window.addEventListener('click', function(event) {
    const modal = document.getElementById('billModal');
    const preview = document.getElementById('billPreview');
    if (event.target === modal) {
        closeBilling();
    }
});


// Handle update form submit
document.getElementById('updateProductForm').addEventListener('submit', function(e) {
    e.preventDefault();

    let formData = new FormData(this);

    fetch('products.php?action=edit', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Product updated successfully!');
            closeEditForm();
            loadProductTable(); // Refresh list (make sure you have this function)
        } else {
            alert(data.error || 'Failed to update product.');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Something went wrong while updating.');
    });
});


function loadProductTable() {
    const query = document.getElementById('inventorySearch').value || '';
    fetch('products.php?action=list&q=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(products => {
            const tbody = document.getElementById('productTable');
            tbody.innerHTML = products.map(p => `
                <tr>
                    <td>${p.code}</td>
                    <td>${p.name}</td>
                    <td>${p.category}</td>
                    <td>₹${parseFloat(p.price).toFixed(2)}</td>
                    <td><span class="status-badge ${getStockClass(p.stock)}">${p.stock}</span></td>
                    <td><span class="status-badge ${p.status}">${p.status}</span></td>
                    <td>
                        <button class="btn primary" onclick="editProduct(${p.id})"><i class="fas fa-edit"></i></button>
                        <button class="btn danger" onclick="deleteProduct(${p.id})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('');
        });
}

function addProduct(e){
    e.preventDefault();

    let formData = new FormData(document.getElementById('addProductForm'));

    fetch('products.php?action=add', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        loadProductTable();
        document.getElementById('addProductForm').reset();
    })
    .catch(err => console.error("Error:", err));
    loadProductTable();
}

document.getElementById('addProductForm').addEventListener('submit', addProduct);

// ===== REPORTS =====

function viewTransaction(transactionId) {
    fetch('reports.php?action=transactions')
        .then(res=>res.json())
        .then(transactions=>{
            const txn = transactions.find(t=>t.transaction_id===transactionId);
            if(txn) showBillPreview(txn.transaction_id);
        });
}

function loadReports() {
    fetch('reports.php?action=summary')
        .then(res=>res.json())
        .then(summary=>{
            document.getElementById('todaySales').textContent = `₹${parseFloat(summary.todaySales).toFixed(2)}`;
            document.getElementById('todayTransactions').textContent = summary.todayTransactions;
            document.getElementById('lowStockItems').textContent = summary.lowStockItems;
        });

    fetch('reports.php?action=transactions')
        .then(res=>res.json())
        .then(transactions=>{
            const tbody = document.getElementById('transactionTableBody');
            tbody.innerHTML = transactions.map(t => `
                <tr>
                    <td>${t.transaction_id}</td>
                    <td>${new Date(t.created_at).toLocaleString()}</td>
                    <td>${t.customer_name}<br><small>${t.customer_mobile}</small></td>
                    <td>${t.items.length} items</td>
                    <td>₹${parseFloat(t.grand_total).toFixed(2)}</td>
                    <td>
                        <button class="btn info" onclick="viewTransaction('${t.transaction_id}')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        });
}



// ===== TOAST =====
function showToast(msg,type='info'){
    const toast = document.createElement('div');
    toast.className=`toast ${type}`;
    toast.innerHTML=`<span>${msg}</span>`;
    document.getElementById('toastContainer').appendChild(toast);
    setTimeout(()=>toast.classList.add('show'),100);
    setTimeout(()=>{toast.classList.remove('show'); setTimeout(()=>toast.remove(),300)},3000);
}


</script>
    
</body>
</html>
