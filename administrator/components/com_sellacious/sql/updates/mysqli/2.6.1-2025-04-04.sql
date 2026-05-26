CREATE TABLE IF NOT EXISTS `#__sellacious_manufacturer_sellers` (
  `manufacturer_id` int NOT NULL,
  `seller_uid` int NOT NULL,
  `is_selling` int NOT NULL DEFAULT 0,
  `is_authorised` int NOT NULL DEFAULT 0,
  UNIQUE KEY `idx_mfr_seller` (`manufacturer_id`,`seller_uid`) USING BTREE,
  KEY `manufacturer_id` (`manufacturer_id`) USING BTREE,
  KEY `seller_uid` (`seller_uid`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
