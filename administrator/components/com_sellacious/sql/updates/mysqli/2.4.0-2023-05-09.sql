ALTER TABLE `#__sellacious_manufacturers`
    ADD COLUMN `product_count_active` int NOT NULL DEFAULT 0 AFTER `state`,
    ADD COLUMN `product_count_total` int NOT NULL DEFAULT 0 AFTER `product_count_active`;
