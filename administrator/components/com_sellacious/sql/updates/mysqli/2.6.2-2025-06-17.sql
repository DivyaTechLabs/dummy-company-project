ALTER TABLE `#__sellacious_sellers`
    ADD `product_count_total` int NOT NULL DEFAULT 0 AFTER `alias`,
    ADD `product_count_active` int NOT NULL DEFAULT 0 AFTER `alias`;
