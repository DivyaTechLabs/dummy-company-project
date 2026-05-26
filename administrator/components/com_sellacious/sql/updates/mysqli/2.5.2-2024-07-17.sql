ALTER TABLE `#__sellacious_files_index`
    ADD COLUMN `path_cs` varchar(255) COLLATE utf8mb4_bin,
    ADD COLUMN `state` int NOT NULL DEFAULT 1,
    ADD COLUMN `modified` timestamp NULL DEFAULT NULL,
    ADD COLUMN `ref_pattern` varchar(255),
    ADD INDEX `idx_state` (`state`),
    ADD INDEX `idx_path_state` (`path`, `state`),
    ADD INDEX `idx_path_cs_state` (`path_cs`, `state`),
    ADD UNIQUE KEY `idx_path_cs` (`path_cs`);

UPDATE `#__sellacious_files_index` SET `path_cs` = `path`;

CREATE TABLE IF NOT EXISTS `#__sellacious_files_index_linked` (
    `path_id` int(11) NOT NULL,
    `media_id` int(11) NOT NULL,
    `modified` timestamp NOT NULL,
    INDEX `idx_path_id` (`path_id`),
    INDEX `idx_media_id` (`media_id`),
    UNIQUE KEY `idx_path_id_media_id` (`path_id`, `media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
