ALTER TABLE `#__sellacious_categories`
    CHANGE `item_count` `item_count` INT(11) NOT NULL DEFAULT '0' COMMENT 'Number of active items which have assigned the category',
    ADD COLUMN `item_count_total` int NOT NULL DEFAULT 0 COMMENT 'Number of total active or inactive items which have assigned the category' AFTER `item_count`,
    ADD COLUMN `item_count_active` int NOT NULL DEFAULT 0 AFTER `item_count_total`,
    ADD COLUMN `item_count_inactive` int NOT NULL DEFAULT 0 AFTER `item_count_active`,
    ADD COLUMN `item_count_trashed` int NOT NULL DEFAULT 0 AFTER `item_count_inactive`;
