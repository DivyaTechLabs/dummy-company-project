CREATE TABLE IF NOT EXISTS `#__sellacious_longtexts` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `table_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `record_id` int(11) NOT NULL,
    `field_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `contents` longtext,
    `state` int(11) NOT NULL DEFAULT 1,
    `created` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    `created_by` int(11) NOT NULL,
    `modified` timestamp DEFAULT '0000-00-00 00:00:00',
    `modified_by` int(11),
    `params` text COLLATE utf8mb4_unicode_ci,
    PRIMARY KEY (`id`),
    KEY `field_name` (`field_name`),
    KEY `record_id` (`record_id`),
    KEY `state` (`state`),
    KEY `table_name` (`table_name`),
    KEY `table_name_2` (`table_name`,`record_id`,`field_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
