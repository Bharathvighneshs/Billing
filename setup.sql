CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL UNIQUE
);
INSERT INTO customers (name, mobile) VALUES
('John Doe', '9876543210'),
('Jane Smith', '9123456789'),
('Alice Johnson', '9988776655');

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    code VARCHAR(50) UNIQUE,
    price DECIMAL(10,2),
    stock INT,
    category VARCHAR(100),
    tax_rate DECIMAL(5,2),
    status ENUM('active','inactive')
);


CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(50) UNIQUE,
    customer_name VARCHAR(255),
    customer_mobile VARCHAR(20),
    subtotal DECIMAL(10,2),
    discount DECIMAL(10,2),
    discount_percentage DECIMAL(5,2),
    tax DECIMAL(10,2),
    grand_total DECIMAL(10,2),
    payment_method ENUM('cash','card','upi'),
    cashier VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(50),
    product_id INT,
    product_name VARCHAR(255),
    product_code VARCHAR(50),
    quantity INT,
    rate DECIMAL(10,2),
    amount DECIMAL(10,2),
    tax_rate DECIMAL(5,2)
);

ALTER TABLE transaction_items 
ADD COLUMN cgst DECIMAL(10,2) AFTER tax_rate,
ADD COLUMN sgst DECIMAL(10,2) AFTER cgst,
ADD COLUMN igst DECIMAL(10,2) AFTER sgst;


CREATE TABLE sales_returns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(50),   -- original transaction
    product_id INT,
    quantity INT,
    taxable_value DECIMAL(10,2),
    cgst DECIMAL(10,2),
    sgst DECIMAL(10,2),
    igst DECIMAL(10,2),
    credit_note_no VARCHAR(50) NOT NULL,
    credit_note_date DATE NOT NULL
);
