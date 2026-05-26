ALTER TABLE `#__sellacious_categories`
    ADD COLUMN `item_count` int NOT NULL DEFAULT 0 AFTER `variant_fields`,
    ADD COLUMN `itemcount_order_asc` int NOT NULL DEFAULT 0 COMMENT 'Ascending Ordering based on item_count with maintained hierarchy' AFTER `item_count`,
    ADD COLUMN `itemcount_order_desc` int NOT NULL DEFAULT 0 COMMENT 'Descending Ordering based on item_count with maintained hierarchy' AFTER `itemcount_order_asc`;
