CREATE TABLE IF NOT EXISTS `#__sellacious_manufacturer_category` (
    `category_id` int(11) NOT NULL,
    `manufacturer_id` int(11) NOT NULL,
    `item_count` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
