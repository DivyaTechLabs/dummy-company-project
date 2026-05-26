ALTER TABLE `#__sellacious_media`
    ADD COLUMN `label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `original_name`;

UPDATE `#__sellacious_media` SET `label` = `original_name`;
