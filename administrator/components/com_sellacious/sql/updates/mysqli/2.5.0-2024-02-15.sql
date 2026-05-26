CREATE TABLE IF NOT EXISTS `#__sellacious_stats_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `changed_products` int NOT NULL DEFAULT 0,
    `total_products` int NOT NULL DEFAULT 0,
    `changed_variants` int NOT NULL DEFAULT 0,
    `total_variants` int NOT NULL DEFAULT 0,
    `changed_listings` int NOT NULL DEFAULT 0,
    `total_listings` int NOT NULL DEFAULT 0,
    `created` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
