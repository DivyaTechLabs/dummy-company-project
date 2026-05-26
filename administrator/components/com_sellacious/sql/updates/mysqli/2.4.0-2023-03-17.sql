ALTER TABLE `#__sellacious_field_values`
    ADD INDEX `tbl_record_field` (`table_name`, `record_id`, `field_id`);

ALTER TABLE `#__sellacious_variants`
    ADD INDEX `product_id` (`product_id`);

ALTER TABLE `#__sellacious_product_sellers`
    ADD INDEX `product_seller` (`product_id`, `seller_uid`);

ALTER TABLE `#__sellacious_pvs_barcodes`
    ADD INDEX `pvs` (`product_id`, `seller_uid`, `variant_id`);

ALTER TABLE `#__sellacious_variant_sellers`
    ADD INDEX `variant_id_only` (`variant_id`),
    ADD INDEX `seller_uid` (`seller_uid`);

-- Below were already added in installation but were missed on update
ALTER TABLE `#__sellacious_media`
    ADD INDEX `table_name_2` (`table_name`, `record_id`, `context`);

ALTER TABLE `#__sellacious_variant_sellers`
    ADD INDEX `variant_id` (`variant_id`, `seller_uid`);
