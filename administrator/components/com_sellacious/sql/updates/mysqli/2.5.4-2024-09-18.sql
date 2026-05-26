ALTER TABLE `#__sellacious_categories` ADD INDEX(`state`);
ALTER TABLE `#__sellacious_field_values` ADD INDEX(`table_name`, `is_json`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`state`);
ALTER TABLE `#__sellacious_product_categories` ADD INDEX(`product_id`), ADD INDEX(`category_id`);
ALTER TABLE `#__sellacious_variants` ADD INDEX(`state`);
