CREATE TABLE IF NOT EXISTS `#__sellacious_seller_additional_info` (
    `id` int NOT NULL AUTO_INCREMENT,
    `user_id` int NOT NULL DEFAULT 0,
    `terms` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `warranty` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `testing_fee` double NOT NULL DEFAULT 0,
    `testing_time` int NOT NULL DEFAULT 0,
    `units_burnt_in_testing` int NOT NULL DEFAULT 0,
    `testing_description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
