-- --------------------------------------------
-- Setting default values to NOT NULL columns except for text type columns which should be default NULL
-- --------------------------------------------

ALTER TABLE `#__sellacious_address_presets`
    MODIFY `form_config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address_config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_cart`
    MODIFY `ship_quotes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_cart_info`
    MODIFY `ship_quotes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_ship_quotes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_ship_quote_ids` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipment_params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_categories`
    MODIFY `introtext` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `core_fields` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `variant_fields` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_category_types`
    MODIFY `description` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_clients`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_config`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_coupons`
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `hide_publicly` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_emailtemplates`
    MODIFY `subject` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `recipients` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sender` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bcc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `replyto` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_media`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_sellers`
    MODIFY `preview_url` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_fields`
    MODIFY `path` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `message` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `xml_cache` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_field_values`
    MODIFY `field_value` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `field_html` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_licenses`
    MODIFY `description` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_listing_orders`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_listing_types`
    MODIFY `path` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `usergroups` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_longtexts`
    MODIFY `contents` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_mailqueue`
    MODIFY `recipients` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sender` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bcc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `replyto` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `subject` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `response` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_manufacturers`
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_media`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_messages`
    MODIFY `path` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_orders`
    MODIFY `bt_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `st_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_shipping_rules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_shipping_rule_ids` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `checkout_forms` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_invoices`
    MODIFY `invoice_data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_rma_requests`
    MODIFY `refund_source_response` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `payment_comments` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_rma_request_status`
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_items`
    MODIFY `product_categories` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `features` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `dimension` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `specifications` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `return_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `exchange_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_rules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_package_items`
    MODIFY `extras` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_shipments`
    MODIFY `source_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `ship_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_status`
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipment` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_package_sellers`
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `return_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `exchange_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_paymentmethods`
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `contexts` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_payments`
    MODIFY `user_data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `response_data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_permissions`
    MODIFY `rules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'JSON encoded access control.';

ALTER TABLE `#__sellacious_physical_sellers`
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `return_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `exchange_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_products`
    MODIFY `features` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `introtext` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `metakey` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `metadesc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `primary_video_url` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `tags` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_buttons`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_package`
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_physical`
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `#__sellacious_product_questions`
    MODIFY `question` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `answer` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_sellers`
    MODIFY `query_form` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_address` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_profiles`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_relatedproduct_groups`
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_reports`
    MODIFY `columns` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `filter` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_sellers`
    MODIFY `store_description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `store_address` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_seller_listing`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_seller_timings`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shippingrules`
    MODIFY `config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shiprule_next_time_rates`
    MODIFY `next_x_time` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shoprules`
    MODIFY `terms` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_splcategories`
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `images` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `usergroups` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_statuses`
    MODIFY `allow_change_to` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alert` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `usergroups` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_transactions`
    MODIFY `payment_params` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `user_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `admin_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `locked_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_translations`
    MODIFY `value` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_user_gst`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_variants`
    MODIFY `features` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `tags` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_viewtemplates`
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text CHARACTER SET utf32 COLLATE utf32_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_viewtemplate_defaults`
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_wishlist`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;
