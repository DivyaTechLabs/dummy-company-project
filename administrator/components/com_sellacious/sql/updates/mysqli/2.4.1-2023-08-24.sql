ALTER TABLE `#__sellacious_fields` ADD `sortable` int DEFAULT 0 AFTER `filterable`;
ALTER TABLE `#__sellacious_category_fields` ADD `sortable` int DEFAULT NULL AFTER `filterable`;

UPDATE `#__sellacious_fields` SET `sortable` = `filterable`;
UPDATE `#__sellacious_category_fields` SET `sortable` = `filterable`;
