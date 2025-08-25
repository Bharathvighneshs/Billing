
let products = [];
let cart = [];
let currentDiscount = 0;

function searchCustomer() {
    const mobile = document.getElementById('customerMobile').value;

    if (mobile.length >= 10) {
        fetch('fetch_customer.php?mobile=' + encodeURIComponent(mobile))
        .then(response => response.json())
        .then(customer => {
            if (customer) {
                document.getElementById('customerName').value = customer.name;
                showToast('Customer found!', 'success');
            } else {
                showToast('Customer not found', 'error');
                document.getElementById('customerName').value = '';
            }
        })
        .catch(err => console.error('Error fetching customer:', err));
    }
}

function showCustomerSearch() {
    showToast('Customer search feature available', 'info');
}

function clearCustomer() {
    document.getElementById('customerName').value = '';
    document.getElementById('customerMobile').value = '';
}

// Fetch products from PHP (for live search)
function searchProducts() {
    const query = document.getElementById('productSearch').value.trim();
    const resultsContainer = document.getElementById('searchResults');

    if (query.length < 2) {
        resultsContainer.innerHTML = '';
        resultsContainer.classList.remove('active');
        return;
    }

    fetch('customer_fetch.php?action=fetch&q=' + encodeURIComponent(query))
    .then(res => res.json())
    .then(data => {
        products = data;
        displaySearchResults(products);
    })
    .catch(err => console.error(err));
}

function displaySearchResults(products) {
    const resultsContainer = document.getElementById('searchResults');
    if(products.length === 0) {
        resultsContainer.innerHTML = '<div>No products found</div>';
    } else {
        resultsContainer.innerHTML = products.map(product => `
            <div class="search-result-item" onclick="addToCart(${product.id})">
                <b>${product.name}</b> | Code: ${product.code} | ₹${parseFloat(product.price).toFixed(2)}
                <span class="${getStockClass(product.stock)}">Stock: ${product.stock}</span>
            </div>
        `).join('');
    }
    resultsContainer.classList.add('active');
}

function getStockClass(stock) {
    if(stock==0) return 'out';
    if(stock<=5) return 'low';
    return '';
}

// Cart functions
function addToCart(productId) {
    const product = products.find(p => p.id == productId);
    if(!product) { alert('Product not found'); return; }
    if(product.stock==0){ alert('Out of stock'); return; }

    const existing = cart.find(c=>c.productId==productId);
    if(existing){
        if(existing.quantity<product.stock) existing.quantity++;
        else { alert('Insufficient stock'); return; }
    } else {
        cart.push({
            productId: product.id,
            name: product.name,
            code: product.code,
            price: parseFloat(product.price),
            quantity:1,
            maxStock: product.stock,
            taxRate: parseFloat(product.taxRate) || 0
        });
    }
    updateCartDisplay();
    hideSearchResults();
}

function updateCartDisplay(){
    const cartContainer = document.getElementById('cartItems');
    if(cart.length==0){
        cartContainer.innerHTML = `<div class="empty-cart">Cart is empty.</div>`;
    } else {
        cartContainer.innerHTML = cart.map((item,index)=>`
            <div class="cart-item">
                ${item.name} | ₹${item.price.toFixed(2)} x 
                <button onclick="updateQuantity(${index},-1)">-</button>
                <input type="number" value="${item.quantity}" onchange="setQuantity(${index},this.value)" min="1" max="${item.maxStock}">
                <button onclick="updateQuantity(${index},1)">+</button>
                = ₹${(item.price*item.quantity).toFixed(2)}
                <button onclick="removeFromCart(${index})">Remove</button>
            </div>
        `).join('');
    }
    updateBillSummary();
}

function updateQuantity(index,change){
    const item = cart[index];
    const newQty = item.quantity + change;
    if(newQty<=0){ removeFromCart(index); return; }
    if(newQty>item.maxStock){ alert('Insufficient stock'); return; }
    item.quantity = newQty;
    updateCartDisplay();
}

function setQuantity(index,value){
    const item = cart[index];
    const qty = parseInt(value);
    if(qty<=0){ removeFromCart(index); return; }
    if(qty>item.maxStock){ alert('Insufficient stock'); return; }
    item.quantity = qty;
    updateCartDisplay();
}

function removeFromCart(index){ cart.splice(index,1); updateCartDisplay(); }

function clearCart(){ cart=[]; currentDiscount=0; document.getElementById('discountPercent').value=''; updateCartDisplay(); }

function hideSearchResults(){ document.getElementById('searchResults').classList.remove('active'); }

function updateBillSummary(){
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
    processBtn.disabled = !(cart.length>0 && customerName && customerMobile);
}

function applyDiscount(){
    const d = parseFloat(document.getElementById('discountPercent').value) || 0;
    if(d<0||d>100){ alert('Discount must be 0-100'); return; }
    currentDiscount = d;
    updateBillSummary();
}

//process payment

function processPayment() {
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    const grandTotal = parseFloat(document.getElementById('paymentTotal').textContent.replace('₹',''));

    if (paymentMethod === 'cash') {
        const amountReceived = parseFloat(document.getElementById('amountReceived').value) || 0;
        if (amountReceived < grandTotal) {
            showToast('Insufficient amount received','error');
            return;
        }
    }

    const transaction = createTransaction(paymentMethod);

    // Send transaction to server
    fetch('process_payment.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(transaction)
    })
    .then(response => response.json())
    .then(res => {
        if (res.success) {
            showToast(res.message,'success');
            closePaymentModal();
            clearCart();
            updateCartDisplay();
        } else {
            showToast(res.error || 'Payment failed','error');
        }
    })
    .catch(err => {
        console.error(err);
        showToast('Server error','error');
    });
}

//show bill preview

function showBillPreview(txnId) {
    fetch('fetch_transaction.php?txn_id=' + encodeURIComponent(txnId))
    .then(res => res.json())
    .then(transaction => {
        if (transaction.error) {
            showToast(transaction.error, 'error');
            return;
        }

        const billPreview = document.getElementById('billPreview');
        const txnDate = new Date(transaction.txn_date);

        billPreview.innerHTML = `
            <div class="bill-header">
                <h2>NEXFORZE SUPERMARKET</h2>
                <p>123 Main Street, City - 123456</p>
                <p>Phone: +91 1234567890 | Email: info@nexforze.com</p>
            </div>

            <div class="bill-info">
                <div>
                    <strong>Bill ID:</strong> ${transaction.txn_id}<br>
                    <strong>Date:</strong> ${txnDate.toLocaleDateString()}<br>
                    <strong>Time:</strong> ${txnDate.toLocaleTimeString()}
                </div>
                <div>
                    <strong>Customer:</strong> ${transaction.customer_name}<br>
                    <strong>Mobile:</strong> ${transaction.customer_mobile}<br>
                    <strong>Cashier:</strong> ${transaction.cashier}
                </div>
            </div>

            <div class="bill-items">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${transaction.items.map(item => `
                            <tr>
                                <td>${item.name}</td>
                                <td>${item.quantity}</td>
                                <td>₹${parseFloat(item.price).toFixed(2)}</td>
                                <td>₹${(item.price * item.quantity).toFixed(2)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>

            <div class="bill-totals">
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>₹${parseFloat(transaction.subtotal).toFixed(2)}</span>
                </div>
                ${transaction.discount > 0 ? `
                    <div class="summary-row">
                        <span>Discount:</span>
                        <span>-₹${parseFloat(transaction.discount).toFixed(2)}</span>
                    </div>
                ` : ''}
                <div class="summary-row">
                    <span>Tax (GST):</span>
                    <span>₹${parseFloat(transaction.tax).toFixed(2)}</span>
                </div>
                <div class="summary-row total">
                    <span><strong>Grand Total:</strong></span>
                    <span><strong>₹${parseFloat(transaction.grand_total).toFixed(2)}</strong></span>
                </div>
            </div>

            <div class="bill-footer">
                <p>Thank you for shopping with us!</p>
                <p>Have a great day!</p>
            </div>
        `;
        document.getElementById('billModal').classList.add('active');
    })
    .catch(err => {
        console.error(err);
        showToast('Error fetching bill', 'error');
    });
}

//listing product

function loadProductTable() {
    const query = document.getElementById('inventorySearch').value || '';
    fetch('products.php?action=list&q=' + encodeURIComponent(query))
    .then(res => res.json())
    .then(products => {
        const tbody = document.getElementById('productTableBody');
        tbody.innerHTML = products.map(product => `
            <tr>
                <td>${product.code}</td>
                <td>${product.name}</td>
                <td>${product.category}</td>
                <td>₹${parseFloat(product.price).toFixed(2)}</td>
                <td><span class="status-badge ${getStockStatusClass(product.stock)}">${product.stock}</span></td>
                <td><span class="status-badge ${product.status}">${product.status}</span></td>
                <td>
                    <button class="btn primary" onclick="editProduct(${product.id})"><i class="fas fa-edit"></i></button>
                    <button class="btn danger" onclick="deleteProduct(${product.id})"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `).join('');
    });
}

//add product

function addProduct(e) {
    e.preventDefault();
    const formData = new FormData(document.getElementById('addProductForm'));
    
    fetch('products.php?action=add', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        loadProductTable();
        document.getElementById('addProductForm').reset();
    });
}

//reports

function loadReports() {
    fetch('reports.php?action=summary')
    .then(res => res.json())
    .then(summary => {
        document.getElementById('todaySales').textContent = `₹${parseFloat(summary.todaySales).toFixed(2)}`;
        document.getElementById('todayTransactions').textContent = summary.todayTransactions;
        document.getElementById('lowStockItems').textContent = summary.lowStockItems;
    });

    fetch('reports.php?action=transactions')
    .then(res => res.json())
    .then(transactions => {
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

function viewTransaction(transactionId) {
    fetch('reports.php?action=transactions')
    .then(res => res.json())
    .then(transactions => {
        const transaction = transactions.find(t => t.transaction_id === transactionId);
        if (transaction) showBillPreview(transaction);
    });
}
