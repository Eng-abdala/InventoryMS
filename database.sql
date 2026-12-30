CREATE DATABASE IF NOT EXISTS inventory_system;
USE inventory_system;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  gender VARCHAR(10), username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL, phone VARCHAR(20), email VARCHAR(100),
  profile_picture VARCHAR(255), user_type VARCHAR(20) DEFAULT 'staff',
  status VARCHAR(20) DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY, category_name VARCHAR(100) NOT NULL, description TEXT
);
CREATE TABLE IF NOT EXISTS suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY, supplier_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20), email VARCHAR(100), address VARCHAR(255)
);
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY, product_name VARCHAR(100) NOT NULL,
  category_id INT NULL, supplier_id INT NULL, quantity INT NOT NULL DEFAULT 0,
  price DECIMAL(10,2) NOT NULL COMMENT 'Original cost per unit',
  selling_price DECIMAL(10,2) NOT NULL COMMENT 'Normal selling price per unit', description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS sales (
  id INT AUTO_INCREMENT PRIMARY KEY, sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
  customer_name VARCHAR(100) NULL, customer_phone VARCHAR(20) NULL,
  total_amount DECIMAL(10,2) NOT NULL, discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
  balance_due DECIMAL(10,2) NOT NULL DEFAULT 0, payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid', user_id INT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS sale_details (
  id INT AUTO_INCREMENT PRIMARY KEY, sale_id INT NOT NULL, product_id INT NOT NULL,
  quantity INT NOT NULL, unit_price DECIMAL(10,2) NOT NULL, unit_cost DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);
CREATE INDEX idx_products_name ON products(product_name);
