USE inventory_system;

-- Run once after the earlier database upgrades have been applied.
ALTER TABLE sales ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_amount;
