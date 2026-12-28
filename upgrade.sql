USE inventory_system;

-- Run once on a database created from the earlier project schema.
ALTER TABLE products
  ADD COLUMN selling_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER price;
UPDATE products SET selling_price = price;

ALTER TABLE sales
  ADD COLUMN customer_name VARCHAR(100) NULL AFTER sale_date,
  ADD COLUMN amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_amount,
  ADD COLUMN balance_due DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER amount_paid,
  ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid' AFTER balance_due;
-- Earlier sales had no payment tracking. Treat those completed sales as paid.
UPDATE sales SET amount_paid = total_amount, balance_due = 0, payment_status = 'paid';

ALTER TABLE sale_details
  ADD COLUMN unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER unit_price;
-- Older rows did not keep product cost, so their profit cannot be recovered.
UPDATE sale_details SET unit_cost = unit_price;
