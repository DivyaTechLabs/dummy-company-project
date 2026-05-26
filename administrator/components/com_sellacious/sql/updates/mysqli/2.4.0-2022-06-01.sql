CREATE TABLE IF NOT EXISTS `#__sellacious_relatedproduct_groups` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `alias` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
    `label_as_related` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `label_for_related` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
    `seller_uid` int(11) NOT NULL DEFAULT 0 COMMENT 'If zero, then group has global scope, else seller-wise.',
    `is_collection` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'If enabled, then each product in this group will be a sibling',
    `protected` tinyint(1) NOT NULL DEFAULT 0,
    `state` tinyint(1) NOT NULL,
    `created` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    `created_by` int(11) NOT NULL,
    `modified` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    `modified_by` int(11) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__sellacious_relatedproduct_groups` (`id`, `title`, `alias`, `description`, `label_as_related`, `label_for_related`, `seller_uid`, `is_collection`, `protected`, `state`, `created`, `created_by`, `modified`, `modified_by`) VALUES
(1, 'Cross-selling', 'cross-selling', '', '', '', 0, 0, 1, 1, '2022-03-04 01:19:43', 114, '2022-03-04 05:17:05', 114),
(2, 'Upselling', 'upselling', '', '', '', 0, 0, 1, 1, '2022-03-04 01:32:39', 114, '2022-03-15 01:55:01', 114);

CREATE TABLE IF NOT EXISTS `#__sellacious_relatedproducts_xref` (
    `group_id` int(11) NOT NULL,
    `parent_product_id` int(11) NOT NULL,
    `child_product_id` int(11) NOT NULL,
    UNIQUE KEY `group_id` (`group_id`,`parent_product_id`,`child_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `#__sellacious_relatedproducts` COMMENT = 'This table is deprecated and will be used only for migration';

