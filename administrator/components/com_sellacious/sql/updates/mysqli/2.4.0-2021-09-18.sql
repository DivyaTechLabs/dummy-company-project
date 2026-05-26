CREATE TABLE IF NOT EXISTS `#__sellacious_manufacturer_names` (
  `manufacturer_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `name` varchar(200) DEFAULT NULL,
  UNIQUE KEY `user_id_name` (`user_id`,`name`) USING BTREE,
  KEY `manufacturer_id` (`manufacturer_id`),
  KEY `user_id` (`user_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
