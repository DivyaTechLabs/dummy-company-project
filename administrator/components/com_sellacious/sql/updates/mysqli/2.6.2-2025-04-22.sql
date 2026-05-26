CREATE TABLE IF NOT EXISTS `#__sellacious_psx_extras` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `psx_id` int(11) NOT NULL DEFAULT 0,
    `package` int(11) NOT NULL DEFAULT 0,
    `date_code` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    `on_order_qty` int(11) NOT NULL DEFAULT 0,
    `on_order_delivery` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
