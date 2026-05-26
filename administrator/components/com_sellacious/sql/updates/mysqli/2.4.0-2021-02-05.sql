CREATE TABLE IF NOT EXISTS `#__sellacious_pvs_barcodes` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `seller_uid` int(11) NOT NULL,
    `variant_id` int(11) NOT NULL,
    `ean13` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `ean8` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `jan13` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `isbn` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `issn` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `upca` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `upce` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `itf14` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
