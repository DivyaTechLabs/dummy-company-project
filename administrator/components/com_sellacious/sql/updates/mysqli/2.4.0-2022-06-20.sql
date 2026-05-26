CREATE TABLE IF NOT EXISTS `#__sellacious_category_fields` (
    `category_id` int(11) NOT NULL,
    `field_id` int(11) NOT NULL,
    `title` varchar(255) CHARACTER SET utf8 DEFAULT NULL,
    `required` varchar(15) CHARACTER SET utf8 DEFAULT NULL,
    `filterable` int(11) DEFAULT NULL,
    `scope` varchar(255) CHARACTER SET utf8 NOT NULL,
    `ordering` int(11) NOT NULL,
    UNIQUE KEY `category_id` (`category_id`,`field_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
