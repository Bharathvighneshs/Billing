let cart = [];
let currentDiscount = 0;

// ===== CUSTOMER FUNCTIONS =====
function searchCustomer() {
    const mobile = document.getElementById('customerMobile').value;
    if (mobile.length < 10) return;

    fetch('customer_fetch.php?mobile=' + encodeURIComponent(mobile))
        .then(res => res.json())
        .then(customer => {
            if (customer) {
                document.getElementById('customerName').value = customer.name;
                showToast('Customer found!', 'success');
            } else {
                showToast('Customer not found', 'error');
                document.getElementById('customerName').value = '';
            }
        })
        .catch(err => console.error(err));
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
                if (existing.quantity < product.stock) existing.quantity++;
                else return showToast('Insufficient stock', 'error');
            } else {
                cart.push({
                    productId: product.id,
                    name: product.name,
                    code: product.code,
                    price: parseFloat(product.price),
                    quantity: 1,
                    maxStock: product.stock,
                    taxRate: parseFloat(product.taxRate) || 0
                });
            }
            updateCartDisplay();
            hideSearchResults();
        });
}

function updateCartDisplay() {
    const container = document.getElementById('cartItems');
    if (!cart.length) {
        container.innerHTML = `<div class="empty-cart">Cart is empty.</div>`;
    } else {
        container.innerHTML = cart.map((item, idx) => `
            <div class="cart-item">
                <span class="cart-name">${item.name}</span>
                <span class="cart-price">₹${item.price.toFixed(2)}</span>
                <span class="cart-tax">(${item.taxRate}%)</span>
                <div class="cart-quantity">
                    <button onclick="updateQuantity(${idx},-1)">-</button>
                    <input type="number" value="${item.quantity}" onchange="setQuantity(${idx},this.value)" min="1" max="${item.maxStock}">
                    <button onclick="updateQuantity(${idx},1)">+</button>
                </div>
                <span class="cart-total">₹${(item.price*item.quantity).toFixed(2)}</span>
                <button class="remove-btn" onclick="removeFromCart(${idx})">Remove</button>
            </div>
        `).join('');
    }

    updateBillSummary(); // keep totals updated
}


function updateQuantity(index, change) {
    const item = cart[index];
    const newQty = item.quantity + change;
    if (newQty <= 0) { removeFromCart(index); return; }
    if (newQty > item.maxStock) return showToast('Insufficient stock', 'error');
    item.quantity = newQty;
    updateCartDisplay();
}

function setQuantity(index, value) {
    const qty = parseInt(value);
    if (qty <= 0) { removeFromCart(index); return; }
    if (qty > cart[index].maxStock) return showToast('Insufficient stock', 'error');
    cart[index].quantity = qty;
    updateCartDisplay();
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
    processBtn.disabled = !(cart.length>0 && customerName && customerMobile);

    document.getElementById('paymentTotal').textContent='₹'+grandTotal.toFixed(2);
}

function applyDiscount() {
    const d = parseFloat(document.getElementById('discountPercent').value) || 0;
    if(d<0||d>100){ alert('Discount must be 0-100'); return; }
    currentDiscount = d;
    updateBillSummary();
}

function processPayment() {
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    const grandTotal = parseFloat(document.getElementById('paymentTotal').textContent.replace('₹',''));

    if(paymentMethod==='cash') {
        const received = parseFloat(document.getElementById('amountReceived').value) || 0;
        if(received < grandTotal) return showToast('Insufficient amount','error');
    }

    const transaction = {
        customer_name: document.getElementById('customerName').value,
        customer_mobile: document.getElementById('customerMobile').value,
        items: cart,
        discount: currentDiscount,
        payment_method: paymentMethod
    };

    fetch('process_payment.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify(transaction)
    })
    .then(res=>res.json())
    .then(res=>{
        if(res.success){
            showToast(res.message,'success');
            closePaymentModal();
            clearCart();
        } else showToast(res.error||'Payment failed','error');
    }).catch(err=>{ console.error(err); showToast('Server error','error'); });
}

// ===== PRODUCT MANAGEMENT =====
function loadProductTable() {
    const query = document.getElementById('inventorySearch').value || '';
    fetch('products.php?action=list&q=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(products => {
            const tbody = document.getElementById('productTableBody');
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
    const formData = new FormData(document.getElementById('addProductForm'));
    fetch('products.php?action=add',{method:'POST',body:formData})
        .then(res=>res.json())
        .then(data=>{
            showToast(data.message,data.success?'success':'error');
            loadProductTable();
            document.getElementById('addProductForm').reset();
        });
}

// ===== REPORTS =====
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

function viewTransaction(transactionId) {
    fetch('reports.php?action=transactions')
        .then(res=>res.json())
        .then(transactions=>{
            const txn = transactions.find(t=>t.transaction_id===transactionId);
            if(txn) showBillPreview(txn.transaction_id);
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
