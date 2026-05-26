ALTER TABLE `#__sellacious_addresses`
    MODIFY `name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `first_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `middle_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `last_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address_line_1` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address_line_2` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address_line_3` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `district` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `landmark` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `state_loc` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `mobile` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `company` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `po_box` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `province` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `street` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `locality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `settlement` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `municipality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `federal_entity` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_address_presets`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `form_config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address_config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_associations`
    MODIFY `context` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'The context of the associated item.';

ALTER TABLE `#__sellacious_cart`
    MODIFY `uid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ship_quote_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `remote_ip` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'most recent accessed from ipv4 or ipv6',
    MODIFY `token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cart_version` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_cart_info`
    MODIFY `ship_quote_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `currency` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `coupon` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cart_hash` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cart_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cart_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cart_version` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_category_commissions`
    MODIFY `commission` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_category_types`
    MODIFY `path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_clients`
    MODIFY `business_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `client_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `org_reg_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_client_types`
    MODIFY `client_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_config`
    MODIFY `context` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `subcontext` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. - seller.42 (for a seller''s settings for that extension)';

ALTER TABLE `#__sellacious_coupons`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `coupon_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `discount_amount` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_coupon_usage`
    MODIFY `coupon_title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_currencies`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `code_2` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `code_3` varchar(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `symbol` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `decimal_places` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `decimal_sep` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `thousand_sep` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `format_pos` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `format_neg` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_emailtemplates`
    MODIFY `context` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `message_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_delivery`
    MODIFY `item_uid` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_name` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `preview_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `preview_url` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_downloads`
    MODIFY `media_ctx` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `file_name` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ip` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `hash` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_media`
    MODIFY `media_url` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sample_url` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `tags` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `files_group` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `version` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_sellers`
    MODIFY `delivery_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `download_period` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `license_on` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `preview_mode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_fields`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'name of the resp, plugin',
    MODIFY `context` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `class` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `validate` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_field_values`
    MODIFY `table_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_forex`
    MODIFY `x_from` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `x_to` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `note` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_licenses`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `external_link` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_listing_orders`
    MODIFY `customer_firstname` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_lastname` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_company` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_fax` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_street1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_street2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_district` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_landmark` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_state` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `billing_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `order_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `discount_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `discount_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `trans_id` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `payment_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sales_notes` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_listing_types`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_locations`
    MODIFY `title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `iso_code` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `iso_alpha_2` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `iso_alpha_3` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `iso_numeric` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_mailqueue`
    MODIFY `context` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `lock_token` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_manufacturers`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_media`
    MODIFY `table_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `context` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `path` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `original_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `doc_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `doc_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_messages`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `context` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `remote_ip` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_mimes`
    MODIFY `extension` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `category` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `note` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_orders`
    MODIFY `cart_hash` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `order_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'user viewable order identifier',
    MODIFY `customer_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_ip` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_first_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_middle_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_last_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_district` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_landmark` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_company` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_po_box` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_province` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_street` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_locality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_settlement` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_municipality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bt_federal_entity` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_first_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_middle_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_last_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_district` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_landmark` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_company` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_po_box` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_province` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_street` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_locality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_settlement` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_municipality` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_federal_entity` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `currency` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_rule` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_handler` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_service` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_service_code` VARCHAR(100) DEFAULT NULL COMMENT 'shortcode for shipping service (eg. Product Code in DHL)',
    MODIFY `order_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_delivery_slot`
    MODIFY `source` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_invoices`
    MODIFY `item_uid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `invoice_number` varchar(250) DEFAULT NULL;

ALTER TABLE `#__sellacious_rma_requests`
    MODIFY `item_uid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `context` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `refunded_to_source` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_items`
    MODIFY `item_uid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_listing_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `local_sku` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `marketplace_sku` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `manufacturer_sku` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `manufacturer_title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `variant_title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `variant_sku` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_company` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_rule` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_handler` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_service` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_service_code` VARCHAR(100) DEFAULT NULL COMMENT 'shortcode for shipping service (eg. Product Code in DHL)',
    MODIFY `shipping_note` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cart_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `transaction_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `source_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_package_items`
    MODIFY `product_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_title` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `variant_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `variant_title` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `manufacturer_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_shipments`
    MODIFY `item_uid` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipper` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `tracking_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `tracking_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `source_district` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `source_city` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `source_state` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `source_country` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `source_zip` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `item_serial` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_shiprates`
    MODIFY `item_uid` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `rule_title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `rule_handler` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_status`
    MODIFY `item_uid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_package_sellers`
    MODIFY `length` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `width` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `height` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `weight` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_paymentmethods`
    MODIFY `title` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `handler` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_payments`
    MODIFY `context` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `handler` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `method_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `handler_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '@unused,future use',
    MODIFY `currency` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `response_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `response_state` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `response_message` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `transaction_id` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_permissions`
    MODIFY `name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'The unique name for the asset.\n',
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'The descriptive title for the asset.';

ALTER TABLE `#__sellacious_physical_sellers`
    MODIFY `length` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `width` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `height` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `weight` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_products`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `local_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `marketplace_sku` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `manufacturer_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `language` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'The language code for the product.';

ALTER TABLE `#__sellacious_product_buttons`
    MODIFY `title` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_gst`
    MODIFY `hsn_sac` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_questions`
    MODIFY `questioner_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `questioner_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_sellers`
    MODIFY `seller_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `pricing_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_profiles`
    MODIFY `mobile` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `website` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `currency` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_pvs_barcodes`
    MODIFY `barcode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ean13` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ean8` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `jan13` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `isbn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `issn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `upca` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `upce` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `itf14` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_ratings`
    MODIFY `author_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `author_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `title` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `comment` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_relatedproduct_groups`
    MODIFY `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `label_as_related` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `label_for_related` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_reports`
    MODIFY `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `handler` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_reports_permissions`
    MODIFY `permission_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_rule_products`
    MODIFY `context` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Product Id or Code';

ALTER TABLE `#__sellacious_sellers`
    MODIFY `title` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `store_name` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `currency` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `commission` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `store_location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ship_origin_address_line1` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ship_origin_address_line2` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ship_origin_address_line3` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_seller_commissions`
    MODIFY `commission` varchar(15) CHARACTER SET utf8mb4 DEFAULT NULL;

ALTER TABLE `#__sellacious_seller_timings`
    MODIFY `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `slot_window_unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shippingrules`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `method_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `credit_to` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shippingrule_slabs`
    MODIFY `origin_zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shoprules`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `amount` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sum_method` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shoprule_class`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shoprule_slabs`
    MODIFY `origin_zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `zip` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_splcategories`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `fee_amount` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_statuses`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `context` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `stock` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `color_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_transactions`
    MODIFY `txn_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `context` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `reason` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `crdr` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `currency` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `tags` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_translations`
    MODIFY `language_code` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `reference_table` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `reference_field` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_user_favorites`
    MODIFY `context` varchar(255) CHARACTER SET utf8 DEFAULT NULL;

ALTER TABLE `#__sellacious_user_gst`
    MODIFY `gst_num` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `pan_num` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_utm`
    MODIFY `session_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `platform` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `browser` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `browser_version` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ip_address` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `session_start` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_utm_links`
    MODIFY `page_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_variants`
    MODIFY `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `local_sku` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_viewtemplates`
    MODIFY `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alias` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `context` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_viewtemplate_defaults`
    MODIFY `context` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__languages_strings`
    MODIFY `lang_constant` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `client` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `extension` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `filename` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL;
