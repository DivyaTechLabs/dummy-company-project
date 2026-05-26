ALTER TABLE `#__sellacious_field_values` ADD FULLTEXT(`field_html`);
ALTER TABLE `#__sellacious_field_values` ADD FULLTEXT(`field_value`);
ALTER TABLE `#__sellacious_field_values` ADD INDEX(`field_id`);
ALTER TABLE `#__sellacious_field_values` ADD INDEX(`is_json`);
ALTER TABLE `#__sellacious_field_values` ADD INDEX(`record_id`);
ALTER TABLE `#__sellacious_field_values` ADD INDEX(`table_name`);

ALTER TABLE `#__sellacious_media` ADD INDEX(`context`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`ordering`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`original_name`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`record_id`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`size`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`state`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`table_name`);
ALTER TABLE `#__sellacious_media` ADD INDEX(`type`);

ALTER TABLE `#__sellacious_order_items` ADD INDEX(`item_uid`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`local_sku`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`manufacturer_id`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`order_id`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`product_id`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`seller_uid`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`variant_id`);
ALTER TABLE `#__sellacious_order_items` ADD INDEX(`variant_sku`);

ALTER TABLE `#__sellacious_orders` ADD INDEX(`customer_uid`);
ALTER TABLE `#__sellacious_orders` ADD INDEX(`order_number`);

ALTER TABLE `#__sellacious_physical_sellers` ADD INDEX(`item_condition`);
ALTER TABLE `#__sellacious_physical_sellers` ADD INDEX(`listing_type`);
ALTER TABLE `#__sellacious_physical_sellers` ADD INDEX(`psx_id`);

ALTER TABLE `#__sellacious_product_physical` ADD INDEX(`product_id`);

ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`edate`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`is_fallback`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`product_id`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`qty_max`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`qty_min`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`sdate`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`seller_uid`);
ALTER TABLE `#__sellacious_product_prices` ADD INDEX(`state`);

ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`disable_stock`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`over_stock`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`pricing_type`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`product_id`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`seller_sku`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`seller_uid`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`state`);
ALTER TABLE `#__sellacious_product_sellers` ADD INDEX(`stock`);

ALTER TABLE `#__sellacious_products` ADD INDEX(`alias`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`created_by`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`language`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`local_sku`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`manufacturer_id`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`manufacturer_sku`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`modified_by`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`ordering`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`owned_by`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`parent_id`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`title`);
ALTER TABLE `#__sellacious_products` ADD INDEX(`type`);

ALTER TABLE `#__sellacious_sellers` ADD INDEX(`category_id`);
ALTER TABLE `#__sellacious_sellers` ADD INDEX(`user_id`);

ALTER TABLE `#__sellacious_transactions` ADD INDEX(`context_id`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`created_by`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`created`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`modified`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`order_id`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`payment_method_id`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`state`);
ALTER TABLE `#__sellacious_transactions` ADD INDEX(`user_id`);

