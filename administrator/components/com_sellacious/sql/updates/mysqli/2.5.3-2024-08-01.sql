ALTER TABLE `#__sellacious_sellers`
    ADD `alias` varchar(250) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER `code`;
