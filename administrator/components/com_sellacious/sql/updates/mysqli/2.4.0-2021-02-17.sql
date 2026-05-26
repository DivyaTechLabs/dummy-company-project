CREATE TABLE IF NOT EXISTS `#__sellacious_product_package` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `product_id` int(11) NOT NULL,
    `whats_in_box` text COLLATE utf8mb4_unicode_ci NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__sellacious_listing_types` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `alias` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
    `parent_id` int(11) NOT NULL,
    `level` int(11) NOT NULL,
    `path` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
    `lft` int(11) NOT NULL,
    `rgt` int(11) NOT NULL,
    `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
    `description` TEXT NOT NULL,
    `usergroups` text COLLATE utf8mb4_unicode_ci NOT NULL,
    `state` int(11) NOT NULL,
    `created` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    `created_by` int(11) NOT NULL,
    `modified` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
    `modified_by` int(11) NOT NULL,
    `params` text COLLATE utf8mb4_unicode_ci NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__sellacious_listing_types` (`id`, `title`, `alias`, `parent_id`, `level`, `path`, `lft`, `rgt`, `type`, `description`, `usergroups`, `state`, `created`, `created_by`, `modified`, `modified_by`, `params`) VALUES
(1, 'ROOT', 'root', 0, 0, '', 0, 22, 'root', '', '', 1, '0000-00-00 00:00:00', 0, '0000-00-00 00:00:00', 0, ''),
(2, 'New', 'new', 1, 1, 'new', 0, 1, 'listing', '', '', 1, '2021-02-12 06:15:10', 258, '2021-02-12 06:27:01', 258, ''),
(3, 'Used', 'used', 1, 1, 'used', 2, 11, 'listing', '', '', 1, '2021-02-12 06:26:40', 258, '2021-02-12 06:53:21', 258, ''),
(4, 'Like New', 'like-new', 3, 2, 'used/like-new', 3, 4, 'item_condition', '', '', 1, '2021-02-12 06:26:40', 258, '2021-02-12 06:53:21', 258, ''),
(5, 'Average', 'average', 3, 2, 'used/average', 5, 6, 'item_condition', '', '', 1, '2021-02-12 06:53:21', 258, '0000-00-00 00:00:00', 0, ''),
(6, 'Good', 'good', 3, 2, 'used/good', 7, 8, 'item_condition', '', '', 1, '2021-02-12 06:53:21', 258, '0000-00-00 00:00:00', 0, ''),
(7, 'Poor', 'poor', 3, 2, 'used/poor', 9, 10, 'item_condition', '', '', 1, '2021-02-12 06:53:21', 258, '0000-00-00 00:00:00', 0, ''),
(8, 'Refurbished', 'refurbished', 1, 1, 'refurbished', 12, 21, 'listing', '', '', 1, '2021-02-12 06:55:04', 258, '0000-00-00 00:00:00', 0, ''),
(9, 'Like New', 'like-new', 8, 2, 'refurbished/like-new', 13, 14, 'item_condition', '', '', 1, '2021-02-12 06:55:04', 258, '0000-00-00 00:00:00', 0, ''),
(10, 'Average', 'average', 8, 2, 'refurbished/average', 15, 16, 'item_condition', '', '', 1, '2021-02-12 06:55:04', 258, '0000-00-00 00:00:00', 0, ''),
(11, 'Good', 'good', 8, 2, 'refurbished/good', 17, 18, 'item_condition', '', '', 1, '2021-02-12 06:55:04', 258, '0000-00-00 00:00:00', 0, ''),
(12, 'Poor', 'poor', 8, 2, 'refurbished/poor', 19, 20, 'item_condition', '', '', 1, '2021-02-12 06:55:04', 258, '0000-00-00 00:00:00', 0, '');

-- Update Product Listing types with correct ids
UPDATE `#__sellacious_physical_sellers`
SET listing_type = CASE
    WHEN listing_type = 1 THEN 2
    WHEN listing_type = 2 THEN 3
    WHEN listing_type = 3 THEN 8
END, item_condition = CASE
    WHEN listing_type = 2 THEN 2
    WHEN listing_type = 3 AND item_condition = 1 THEN 4
    WHEN listing_type = 3 AND item_condition = 2 THEN 5
    WHEN listing_type = 3 AND item_condition = 3 THEN 6
    WHEN listing_type = 3 AND item_condition = 4 THEN 7
    WHEN listing_type = 8 AND item_condition = 1 THEN 9
    WHEN listing_type = 8 AND item_condition = 2 THEN 10
    WHEN listing_type = 8 AND item_condition = 3 THEN 11
    WHEN listing_type = 8 AND item_condition = 4 THEN 12
END;

UPDATE `#__sellacious_package_sellers`
SET listing_type = CASE
    WHEN listing_type = 1 THEN 2
    WHEN listing_type = 2 THEN 3
    WHEN listing_type = 3 THEN 8
END, item_condition = CASE
    WHEN listing_type = 2 THEN 2
    WHEN listing_type = 3 AND item_condition = 1 THEN 4
    WHEN listing_type = 3 AND item_condition = 2 THEN 5
    WHEN listing_type = 3 AND item_condition = 3 THEN 6
    WHEN listing_type = 3 AND item_condition = 4 THEN 7
    WHEN listing_type = 8 AND item_condition = 1 THEN 9
    WHEN listing_type = 8 AND item_condition = 2 THEN 10
    WHEN listing_type = 8 AND item_condition = 3 THEN 11
    WHEN listing_type = 8 AND item_condition = 4 THEN 12
END;
