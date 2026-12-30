USE inventory_system;

-- Run once after upgrade.sql has been applied.
ALTER TABLE sales ADD COLUMN customer_phone VARCHAR(20) NULL AFTER customer_name;
