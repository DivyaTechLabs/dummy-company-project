-- --------------------------------------------
-- Setting default values to NOT NULL columns except for text type columns which should be default NULL.
-- --------------------------------------------

ALTER TABLE `#__sellacious_addresses`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `name` SET DEFAULT '',
    ALTER COLUMN `first_name` SET DEFAULT '',
    ALTER COLUMN `middle_name` SET DEFAULT '',
    ALTER COLUMN `last_name` SET DEFAULT '',
    ALTER COLUMN `address` SET DEFAULT '',
    ALTER COLUMN `address_line_1` SET DEFAULT '',
    ALTER COLUMN `address_line_2` SET DEFAULT '',
    ALTER COLUMN `address_line_3` SET DEFAULT '',
    ALTER COLUMN `district` SET DEFAULT '',
    ALTER COLUMN `landmark` SET DEFAULT '',
    ALTER COLUMN `country` SET DEFAULT '',
    ALTER COLUMN `state_loc` SET DEFAULT '',
    ALTER COLUMN `city` SET DEFAULT '',
    ALTER COLUMN `zip` SET DEFAULT '',
    ALTER COLUMN `mobile` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `company` SET DEFAULT '',
    ALTER COLUMN `po_box` SET DEFAULT '',
    ALTER COLUMN `province` SET DEFAULT '',
    ALTER COLUMN `street` SET DEFAULT '',
    ALTER COLUMN `locality` SET DEFAULT '',
    ALTER COLUMN `settlement` SET DEFAULT '',
    ALTER COLUMN `municipality` SET DEFAULT '',
    ALTER COLUMN `federal_entity` SET DEFAULT '',
    ALTER COLUMN `residential` SET DEFAULT 0,
    ALTER COLUMN `is_primary` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_address_presets`
    ALTER COLUMN `title` SET DEFAULT '',
    MODIFY `form_config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `address_config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_address_preset_countries`
    ALTER COLUMN `preset_id` SET DEFAULT 0,
    ALTER COLUMN `country_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_associations`
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `assoc_key` SET DEFAULT '';

ALTER TABLE `#__sellacious_cart`
    ALTER COLUMN `uid` SET DEFAULT '',
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `quantity` SET DEFAULT 0,
    MODIFY `ship_quotes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `ship_quote_id` SET DEFAULT '',
    ALTER COLUMN `remote_ip` SET DEFAULT '',
    ALTER COLUMN `token` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `cart_version` SET DEFAULT '';

ALTER TABLE `#__sellacious_cart_info`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `billing` SET DEFAULT 0,
    ALTER COLUMN `shipping` SET DEFAULT 0,
    MODIFY `ship_quotes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `ship_quote_id` SET DEFAULT '',
    MODIFY `seller_ship_quotes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_ship_quote_ids` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipment_params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `currency` SET DEFAULT '',
    ALTER COLUMN `coupon` SET DEFAULT '',
    ALTER COLUMN `cart_hash` SET DEFAULT '',
    ALTER COLUMN `cart_id` SET DEFAULT '',
    ALTER COLUMN `cart_token` SET DEFAULT '',
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `cart_version` SET DEFAULT '';

ALTER TABLE `#__sellacious_categories`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `introtext` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `level` SET DEFAULT 0,
    ALTER COLUMN `path` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `rgt` SET DEFAULT 0,
    ALTER COLUMN `mfr_id` SET DEFAULT 0,
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `is_default` SET DEFAULT 0,
    ALTER COLUMN `compare` SET DEFAULT 0,
    ALTER COLUMN `usergroups` SET DEFAULT '',
    ALTER COLUMN `ledgergroup` SET DEFAULT 0,
    ALTER COLUMN `seller_commission` SET DEFAULT '',
    ALTER COLUMN `commission` SET DEFAULT '',
    MODIFY `core_fields` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `variant_fields` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;


ALTER TABLE `#__sellacious_category_commissions`
    ALTER COLUMN `product_catid` SET DEFAULT 0,
    ALTER COLUMN `seller_catid` SET DEFAULT 0,
    ALTER COLUMN `commission` SET DEFAULT '';

ALTER TABLE `#__sellacious_category_fields`
    ALTER COLUMN `category_id` SET DEFAULT 0,
    ALTER COLUMN `field_id` SET DEFAULT 0,
    ALTER COLUMN `scope` SET DEFAULT 'variant',
    ALTER COLUMN `ordering` SET DEFAULT 0;

ALTER TABLE `#__sellacious_category_types`
    ALTER COLUMN `title` SET DEFAULT '',
    MODIFY `description` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_class_shoprules_xref`
    ALTER COLUMN `shoprule_id` SET DEFAULT 0,
    ALTER COLUMN `class_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_clients`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0,
    ALTER COLUMN `business_name` SET DEFAULT '',
    ALTER COLUMN `client_type` SET DEFAULT '',
    ALTER COLUMN `org_reg_no` SET DEFAULT '',
    ALTER COLUMN `location` SET DEFAULT '',
    ALTER COLUMN `credit_limit` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_client_authorised`
    ALTER COLUMN `client_uid` SET DEFAULT 0,
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `credit_limit` SET DEFAULT 0;

ALTER TABLE `#__sellacious_client_types`
    ALTER COLUMN `client_type` SET DEFAULT '',
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0;

ALTER TABLE `#__sellacious_config`
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `subcontext` SET DEFAULT '',
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_coupons`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `coupon_code` SET DEFAULT '',
    ALTER COLUMN `discount_amount` SET DEFAULT '',
    ALTER COLUMN `min_purchase` SET DEFAULT 0,
    ALTER COLUMN `max_discount` SET DEFAULT 0,
    ALTER COLUMN `max_discount_total` SET DEFAULT 0,
    ALTER COLUMN `apply_on_all_products` SET DEFAULT 0,
    MODIFY `hide_publicly` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_coupon_usage`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `coupon_title` SET DEFAULT '',
    ALTER COLUMN `code` SET DEFAULT '',
    ALTER COLUMN `amount` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_currencies`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    ALTER COLUMN `code_2` SET DEFAULT '',
    ALTER COLUMN `code_3` SET DEFAULT '',
    ALTER COLUMN `code_n` SET DEFAULT 0,
    ALTER COLUMN `symbol` SET DEFAULT '',
    ALTER COLUMN `decimal_places` SET DEFAULT '',
    ALTER COLUMN `decimal_sep` SET DEFAULT '',
    ALTER COLUMN `thousand_sep` SET DEFAULT '',
    ALTER COLUMN `format_pos` SET DEFAULT '',
    ALTER COLUMN `format_neg` SET DEFAULT '',
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_emailtemplates`
    MODIFY `subject` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `recipients` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sender` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bcc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `replyto` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `recipient_category` SET DEFAULT 0,
    ALTER COLUMN `send_attachment` SET DEFAULT 0,
    ALTER COLUMN `message_type` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_delivery`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `item_uid` SET DEFAULT '',
    ALTER COLUMN `product_name` SET DEFAULT '',
    ALTER COLUMN `license_id` SET DEFAULT 0,
    ALTER COLUMN `mode` SET DEFAULT '',
    ALTER COLUMN `download_limit` SET DEFAULT 0,
    ALTER COLUMN `preview_mode` SET DEFAULT '',
    ALTER COLUMN `preview_url` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_eproduct_downloads`
    ALTER COLUMN `delivery_id` SET DEFAULT 0,
    ALTER COLUMN `ep_media_id` SET DEFAULT 0,
    ALTER COLUMN `media_ctx` SET DEFAULT '',
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `file_id` SET DEFAULT 0,
    ALTER COLUMN `file_name` SET DEFAULT '',
    ALTER COLUMN `dl_count` SET DEFAULT 0,
    ALTER COLUMN `ip` SET DEFAULT '',
    ALTER COLUMN `hash` SET DEFAULT '';

ALTER TABLE `#__sellacious_eproduct_media`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `media_url` SET DEFAULT '',
    ALTER COLUMN `sample_url` SET DEFAULT '',
    ALTER COLUMN `tags` SET DEFAULT '',
    ALTER COLUMN `files_group` SET DEFAULT '',
    ALTER COLUMN `version` SET DEFAULT '',
    ALTER COLUMN `released` SET DEFAULT '',
    ALTER COLUMN `is_latest` SET DEFAULT 0,
    ALTER COLUMN `hotlink` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_eproduct_sellers`
    ALTER COLUMN `psx_id` SET DEFAULT 0,
    ALTER COLUMN `delivery_mode` SET DEFAULT '',
    ALTER COLUMN `download_limit` SET DEFAULT 0,
    ALTER COLUMN `download_period` SET DEFAULT '',
    ALTER COLUMN `license` SET DEFAULT 0,
    ALTER COLUMN `license_on` SET DEFAULT '',
    ALTER COLUMN `license_count` SET DEFAULT 0,
    ALTER COLUMN `preview_mode` SET DEFAULT '',
    MODIFY `preview_url` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_fields`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `level` SET DEFAULT 0,
    MODIFY `path` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `lft` SET DEFAULT 0,
    ALTER COLUMN `rgt` SET DEFAULT 0,
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `context` SET DEFAULT '',
    MODIFY `message` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `class` SET DEFAULT '',
    ALTER COLUMN `validate` SET DEFAULT '',
    ALTER COLUMN `filterable` SET DEFAULT 0,
    ALTER COLUMN `global` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `xml_cache` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_field_tags`
    ALTER COLUMN `field_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_field_values`
    ALTER COLUMN `table_name` SET DEFAULT '',
    ALTER COLUMN `record_id` SET DEFAULT 0,
    ALTER COLUMN `field_id` SET DEFAULT 0,
    ALTER COLUMN `is_json` SET DEFAULT 0,
    MODIFY `field_value` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `field_html` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_forex`
    ALTER COLUMN `x_from` SET DEFAULT '',
    ALTER COLUMN `x_to` SET DEFAULT '',
    ALTER COLUMN `x_factor` SET DEFAULT 0,
    ALTER COLUMN `note` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_licenses`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `description` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `external_link` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_listing_orders`
    ALTER COLUMN `customer_id` SET DEFAULT 0,
    ALTER COLUMN `customer_firstname` SET DEFAULT '',
    ALTER COLUMN `customer_lastname` SET DEFAULT '',
    ALTER COLUMN `customer_company` SET DEFAULT '',
    ALTER COLUMN `customer_phone` SET DEFAULT '',
    ALTER COLUMN `customer_email` SET DEFAULT '',
    ALTER COLUMN `customer_fax` SET DEFAULT '',
    ALTER COLUMN `customer_ip` SET DEFAULT '',
    ALTER COLUMN `billing_street1` SET DEFAULT '',
    ALTER COLUMN `billing_street2` SET DEFAULT '',
    ALTER COLUMN `billing_district` SET DEFAULT '',
    ALTER COLUMN `billing_landmark` SET DEFAULT '',
    ALTER COLUMN `billing_city` SET DEFAULT '',
    ALTER COLUMN `billing_state` SET DEFAULT '',
    ALTER COLUMN `billing_zip` SET DEFAULT '',
    ALTER COLUMN `billing_country` SET DEFAULT '',
    ALTER COLUMN `billing_phone` SET DEFAULT '',
    ALTER COLUMN `order_status` SET DEFAULT '',
    ALTER COLUMN `discount_name` SET DEFAULT '',
    ALTER COLUMN `discount_code` SET DEFAULT '',
    ALTER COLUMN `discount_amount` SET DEFAULT 0,
    ALTER COLUMN `order_tax` SET DEFAULT 0,
    ALTER COLUMN `total_tax` SET DEFAULT 0,
    ALTER COLUMN `trans_id` SET DEFAULT '',
    ALTER COLUMN `trans_fee_percent` SET DEFAULT 0,
    ALTER COLUMN `trans_fee` SET DEFAULT 0,
    ALTER COLUMN `payment_type` SET DEFAULT '',
    ALTER COLUMN `sales_notes` SET DEFAULT '',
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_listing_types`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `level` SET DEFAULT 0,
    MODIFY `path` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `lft` SET DEFAULT 0,
    ALTER COLUMN `rgt` SET DEFAULT 0,
    ALTER COLUMN `type` SET DEFAULT '',
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `usergroups` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_locations`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `iso_code` SET DEFAULT '',
    ALTER COLUMN `iso_alpha_2` SET DEFAULT '',
    ALTER COLUMN `iso_alpha_3` SET DEFAULT '',
    ALTER COLUMN `iso_numeric` SET DEFAULT '',
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `zip_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_longtexts`
    MODIFY `contents` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;


ALTER TABLE `#__sellacious_mailqueue`
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `reference` SET DEFAULT 0,
    MODIFY `recipients` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `sender` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `cc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `bcc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `replyto` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `subject` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `is_html` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `test_mode` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    MODIFY `response` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `retries` SET DEFAULT 0,
    ALTER COLUMN `lock_token` SET DEFAULT '',
    ALTER COLUMN `lock_time` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_manufacturers`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0,
    ALTER COLUMN `title` SET DEFAULT '',
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `code` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_media`
    ALTER COLUMN `table_name` SET DEFAULT '',
    ALTER COLUMN `record_id` SET DEFAULT 0,
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `path` SET DEFAULT '',
    ALTER COLUMN `original_name` SET DEFAULT '',
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `size` SET DEFAULT 0,
    ALTER COLUMN `doc_type` SET DEFAULT '',
    ALTER COLUMN `doc_reference` SET DEFAULT '',
    ALTER COLUMN `protected` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_messages`
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `sender` SET DEFAULT 0,
    ALTER COLUMN `recipient` SET DEFAULT 0,
    ALTER COLUMN `is_read` SET DEFAULT 0,
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `path` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `ref_id` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `lft` SET DEFAULT 0,
    ALTER COLUMN `rgt` SET DEFAULT 0,
    ALTER COLUMN `level` SET DEFAULT 0,
    ALTER COLUMN `remote_ip` SET DEFAULT '',
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_message_recipients`
    ALTER COLUMN `message_id` SET DEFAULT 0,
    ALTER COLUMN `recipient` SET DEFAULT 0;

ALTER TABLE `#__sellacious_mimes`
    ALTER COLUMN `extension` SET DEFAULT '',
    ALTER COLUMN `mime` SET DEFAULT '',
    ALTER COLUMN `category` SET DEFAULT '',
    ALTER COLUMN `note` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0;

ALTER TABLE `#__sellacious_orders`
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `cart_hash` SET DEFAULT '',
    ALTER COLUMN `order_number` SET DEFAULT '',
    ALTER COLUMN `customer_uid` SET DEFAULT 0,
    ALTER COLUMN `customer_name` SET DEFAULT '',
    ALTER COLUMN `customer_email` SET DEFAULT '',
    ALTER COLUMN `customer_ip` SET DEFAULT '',
    ALTER COLUMN `bt_name` SET DEFAULT '',
    ALTER COLUMN `bt_first_name` SET DEFAULT '',
    ALTER COLUMN `bt_middle_name` SET DEFAULT '',
    ALTER COLUMN `bt_last_name` SET DEFAULT '',
    MODIFY `bt_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `bt_district` SET DEFAULT '',
    ALTER COLUMN `bt_landmark` SET DEFAULT '',
    ALTER COLUMN `bt_city` SET DEFAULT '',
    ALTER COLUMN `bt_state` SET DEFAULT '',
    ALTER COLUMN `bt_state_id` SET DEFAULT 0,
    ALTER COLUMN `bt_zip` SET DEFAULT '',
    ALTER COLUMN `bt_country` SET DEFAULT '',
    ALTER COLUMN `bt_country_id` SET DEFAULT 0,
    ALTER COLUMN `bt_mobile` SET DEFAULT '',
    ALTER COLUMN `bt_company` SET DEFAULT '',
    ALTER COLUMN `bt_po_box` SET DEFAULT '',
    ALTER COLUMN `bt_province` SET DEFAULT '',
    ALTER COLUMN `bt_street` SET DEFAULT '',
    ALTER COLUMN `bt_locality` SET DEFAULT '',
    ALTER COLUMN `bt_municipality` SET DEFAULT '',
    ALTER COLUMN `bt_federal_entity` SET DEFAULT '',
    ALTER COLUMN `bt_residential` SET DEFAULT 0,
    ALTER COLUMN `st_name` SET DEFAULT '',
    ALTER COLUMN `st_first_name` SET DEFAULT '',
    ALTER COLUMN `st_middle_name` SET DEFAULT '',
    ALTER COLUMN `st_last_name` SET DEFAULT '',
    MODIFY `st_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `st_district` SET DEFAULT '',
    ALTER COLUMN `st_landmark` SET DEFAULT '',
    ALTER COLUMN `st_city` SET DEFAULT '',
    ALTER COLUMN `st_state` SET DEFAULT '',
    ALTER COLUMN `st_state_id` SET DEFAULT 0,
    ALTER COLUMN `st_zip` SET DEFAULT '',
    ALTER COLUMN `st_country` SET DEFAULT '',
    ALTER COLUMN `st_country_id` SET DEFAULT 0,
    ALTER COLUMN `st_mobile` SET DEFAULT '',
    ALTER COLUMN `st_company` SET DEFAULT '',
    ALTER COLUMN `st_po_box` SET DEFAULT '',
    ALTER COLUMN `st_province` SET DEFAULT '',
    ALTER COLUMN `st_street` SET DEFAULT '',
    ALTER COLUMN `st_locality` SET DEFAULT '',
    ALTER COLUMN `st_settlement` SET DEFAULT '',
    ALTER COLUMN `st_municipality` SET DEFAULT '',
    ALTER COLUMN `st_federal_entity` SET DEFAULT '',
    ALTER COLUMN `st_residential` SET DEFAULT 0,
    ALTER COLUMN `bt_same_st` SET DEFAULT 0,
    ALTER COLUMN `currency` SET DEFAULT '',
    ALTER COLUMN `product_total` SET DEFAULT 0,
    ALTER COLUMN `product_taxes` SET DEFAULT 0,
    ALTER COLUMN `product_discounts` SET DEFAULT 0,
    ALTER COLUMN `product_subtotal` SET DEFAULT 0,
    ALTER COLUMN `product_shipping` SET DEFAULT 0,
    ALTER COLUMN `product_shipping_taxes` SET DEFAULT 0,
    ALTER COLUMN `product_shipping_discounts` SET DEFAULT 0,
    ALTER COLUMN `product_shipping_subtotal` SET DEFAULT 0,
    ALTER COLUMN `product_ship_tbd` SET DEFAULT 0,
    ALTER COLUMN `shipping_rule` SET DEFAULT '',
    ALTER COLUMN `shipping_service` SET DEFAULT '',
    ALTER COLUMN `shipping_service_code` SET DEFAULT '',
    MODIFY `shipping_params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_shipping_rules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `seller_shipping_rule_ids` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `checkout_forms` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `cart_total` SET DEFAULT 0,
    ALTER COLUMN `cart_taxes` SET DEFAULT 0,
    ALTER COLUMN `cart_discounts` SET DEFAULT 0,
    ALTER COLUMN `grand_total` SET DEFAULT 0,
    ALTER COLUMN `order_status` SET DEFAULT '',
    MODIFY `shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `test_mode` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_delivery_slot`
    ALTER COLUMN `order_item_id` SET DEFAULT 0,
    ALTER COLUMN `full_day` SET DEFAULT 0,
    ALTER COLUMN `source` SET DEFAULT '',
    ALTER COLUMN `status` SET DEFAULT 0;

ALTER TABLE `#__sellacious_order_invoices`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `invoice_number` SET DEFAULT '',
    MODIFY `invoice_data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_rma_requests`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `item_uid` SET DEFAULT '',
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `order_payment_id` SET DEFAULT 0,
    ALTER COLUMN `order_status_id` SET DEFAULT 0,
    ALTER COLUMN `request_status` SET DEFAULT 0,
    ALTER COLUMN `refunded_to_source` SET DEFAULT '',
    ALTER COLUMN `refund_to_source_status` SET DEFAULT 0,
    MODIFY `refund_source_response` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `manual_payment` SET DEFAULT 0,
    ALTER COLUMN `payment_mode` SET DEFAULT '',
    MODIFY `payment_comments` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_rma_request_status`
    ALTER COLUMN `request_id` SET DEFAULT 0,
    ALTER COLUMN `total_amount` SET DEFAULT 0,
    ALTER COLUMN `refunded_amount` SET DEFAULT 0,
    ALTER COLUMN `approval_status` SET DEFAULT 0,
    ALTER COLUMN `status_id` SET DEFAULT 0,
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_order_items`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `item_uid` SET DEFAULT '',
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `product_title` SET DEFAULT '',
    ALTER COLUMN `product_type` SET DEFAULT '',
    MODIFY `product_categories` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `product_listing_type` SET DEFAULT '',
    ALTER COLUMN `local_sku` SET DEFAULT '',
    ALTER COLUMN `marketplace_sku` SET DEFAULT '',
    ALTER COLUMN `manufacturer_sku` SET DEFAULT '',
    ALTER COLUMN `manufacturer_id` SET DEFAULT 0,
    ALTER COLUMN `manufacturer_title` SET DEFAULT '',
    MODIFY `features` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `dimension` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `specifications` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `variant_title` SET DEFAULT '',
    ALTER COLUMN `variant_sku` SET DEFAULT '',
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `seller_email` SET DEFAULT '',
    ALTER COLUMN `seller_code` SET DEFAULT '',
    ALTER COLUMN `seller_name` SET DEFAULT '',
    ALTER COLUMN `seller_company` SET DEFAULT '',
    ALTER COLUMN `seller_money_back` SET DEFAULT 0,
    ALTER COLUMN `seller_flat_shipping` SET DEFAULT 0,
    MODIFY `seller_whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `return_days` SET DEFAULT 0,
    MODIFY `return_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `exchange_days` SET DEFAULT 0,
    MODIFY `exchange_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `cost_price` SET DEFAULT 0,
    ALTER COLUMN `price_margin` SET DEFAULT 0,
    ALTER COLUMN `price_perc_margin` SET DEFAULT 0,
    ALTER COLUMN `list_price` SET DEFAULT 0,
    ALTER COLUMN `calculated_price` SET DEFAULT 0,
    ALTER COLUMN `override_price` SET DEFAULT 0,
    ALTER COLUMN `product_price` SET DEFAULT 0,
    ALTER COLUMN `sales_price` SET DEFAULT 0,
    ALTER COLUMN `variant_price` SET DEFAULT 0,
    ALTER COLUMN `basic_price` SET DEFAULT 0,
    ALTER COLUMN `discount_amount` SET DEFAULT 0,
    ALTER COLUMN `tax_amount` SET DEFAULT 0,
    ALTER COLUMN `shipping_rule` SET DEFAULT '',
    ALTER COLUMN `shipping_service` SET DEFAULT '',
    ALTER COLUMN `shipping_service_code` SET DEFAULT '',
    ALTER COLUMN `shipping_free` SET DEFAULT 0,
    ALTER COLUMN `shipping_amount` SET DEFAULT 0,
    ALTER COLUMN `shipping_taxes` SET DEFAULT 0,
    ALTER COLUMN `shipping_discounts` SET DEFAULT 0,
    ALTER COLUMN `shipping_subtotal` SET DEFAULT 0,
    ALTER COLUMN `shipping_tbd` SET DEFAULT 0,
    MODIFY `shipping_rules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `shipping_note` SET DEFAULT '',
    MODIFY `shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipping_shoprules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `quantity` SET DEFAULT 0,
    ALTER COLUMN `sub_total` SET DEFAULT 0,
    ALTER COLUMN `cart_id` SET DEFAULT '',
    ALTER COLUMN `transaction_id` SET DEFAULT '',
    ALTER COLUMN `source_id` SET DEFAULT '',
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_package_items`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `order_item_id` SET DEFAULT 0,
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `product_sku` SET DEFAULT '',
    ALTER COLUMN `product_title` SET DEFAULT '',
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `variant_sku` SET DEFAULT '',
    ALTER COLUMN `variant_title` SET DEFAULT '',
    ALTER COLUMN `manufacturer_id` SET DEFAULT 0,
    ALTER COLUMN `manufacturer_sku` SET DEFAULT '',
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `code` SET DEFAULT '',
    MODIFY `extras` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_order_shipments`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `item_uid` SET DEFAULT '',
    ALTER COLUMN `shipper` SET DEFAULT '',
    ALTER COLUMN `tracking_url` SET DEFAULT '',
    ALTER COLUMN `tracking_number` SET DEFAULT '',
    MODIFY `source_address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `source_district` SET DEFAULT '',
    ALTER COLUMN `source_city` SET DEFAULT '',
    ALTER COLUMN `source_state` SET DEFAULT '',
    ALTER COLUMN `source_country` SET DEFAULT '',
    ALTER COLUMN `source_zip` SET DEFAULT '',
    ALTER COLUMN `item_serial` SET DEFAULT '',
    MODIFY `ship_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_order_shiprates`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `item_uid` SET DEFAULT '',
    ALTER COLUMN `rule_id` SET DEFAULT 0,
    ALTER COLUMN `rule_title` SET DEFAULT '',
    ALTER COLUMN `rule_handler` SET DEFAULT '',
    ALTER COLUMN `amount` SET DEFAULT 0,
    ALTER COLUMN `tbd` SET DEFAULT 0;

ALTER TABLE `#__sellacious_order_status`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `item_uid` SET DEFAULT '',
    ALTER COLUMN `status` SET DEFAULT 0,
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `shipment` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_package_items`
    ALTER COLUMN `package_id` SET DEFAULT 0,
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_package_sellers`
    ALTER COLUMN `psx_id` SET DEFAULT 0,
    ALTER COLUMN `listing_type` SET DEFAULT 0,
    ALTER COLUMN `item_condition` SET DEFAULT 0,
    ALTER COLUMN `flat_shipping` SET DEFAULT 0,
    ALTER COLUMN `shipping_flat_fee` SET DEFAULT 0,
    ALTER COLUMN `length` SET DEFAULT '',
    ALTER COLUMN `width` SET DEFAULT '',
    ALTER COLUMN `height` SET DEFAULT '',
    ALTER COLUMN `weight` SET DEFAULT '',
    ALTER COLUMN `shipping_country` SET DEFAULT 0,
    ALTER COLUMN `shipping_state` SET DEFAULT 0,
    ALTER COLUMN `shipping_district` SET DEFAULT 0,
    ALTER COLUMN `shipping_city` SET DEFAULT 0,
    ALTER COLUMN `shipping_zip` SET DEFAULT 0,
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `return_days` SET DEFAULT 0,
    MODIFY `return_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `exchange_days` SET DEFAULT 0,
    MODIFY `exchange_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_paymentmethods`
    ALTER COLUMN `title` SET DEFAULT '',
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `handler` SET DEFAULT '',
    ALTER COLUMN `success_status` SET DEFAULT 0,
    ALTER COLUMN `percent_fee` SET DEFAULT 0,
    ALTER COLUMN `flat_fee` SET DEFAULT 0,
    MODIFY `contexts` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `allow_guest` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_payments`
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `method_id` SET DEFAULT 0,
    ALTER COLUMN `beneficiary_id` SET DEFAULT 0,
    ALTER COLUMN `handler` SET DEFAULT '',
    ALTER COLUMN `method_name` SET DEFAULT '',
    ALTER COLUMN `handler_name` SET DEFAULT '',
    MODIFY `user_data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `test_mode` SET DEFAULT 0,
    ALTER COLUMN `currency` SET DEFAULT '',
    ALTER COLUMN `flat_fee` SET DEFAULT 0,
    ALTER COLUMN `percent_fee` SET DEFAULT 0,
    ALTER COLUMN `order_amount` SET DEFAULT 0,
    ALTER COLUMN `fee_amount` SET DEFAULT 0,
    ALTER COLUMN `amount_payable` SET DEFAULT 0,
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `customer_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `response_code` SET DEFAULT '',
    ALTER COLUMN `response_state` SET DEFAULT '',
    ALTER COLUMN `response_message` SET DEFAULT '',
    MODIFY `response_data` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `transaction_id` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_permissions`
    ALTER COLUMN `level` SET DEFAULT 0,
    ALTER COLUMN `name` SET DEFAULT '',
    ALTER COLUMN `title` SET DEFAULT '',
    MODIFY `rules` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'JSON encoded access control.';

ALTER TABLE `#__sellacious_physical_sellers`
    ALTER COLUMN `psx_id` SET DEFAULT 0,
    ALTER COLUMN `listing_type` SET DEFAULT 0,
    ALTER COLUMN `item_condition` SET DEFAULT 0,
    ALTER COLUMN `flat_shipping` SET DEFAULT 0,
    ALTER COLUMN `shipping_flat_fee` SET DEFAULT 0,
    ALTER COLUMN `length` SET DEFAULT '',
    ALTER COLUMN `width` SET DEFAULT '',
    ALTER COLUMN `height` SET DEFAULT '',
    ALTER COLUMN `weight` SET DEFAULT '',
    ALTER COLUMN `shipping_country` SET DEFAULT 0,
    ALTER COLUMN `shipping_state` SET DEFAULT 0,
    ALTER COLUMN `shipping_district` SET DEFAULT 0,
    ALTER COLUMN `shipping_city` SET DEFAULT 0,
    ALTER COLUMN `shipping_zip` SET DEFAULT 0,
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `return_days` SET DEFAULT 0,
    MODIFY `return_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `exchange_days` SET DEFAULT 0,
    MODIFY `exchange_tnc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_productprices_clientcategory_xref`
    ALTER COLUMN `product_price_id` SET DEFAULT 0,
    ALTER COLUMN `cat_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_products`
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `local_sku` SET DEFAULT '',
    ALTER COLUMN `marketplace_sku` SET DEFAULT '',
    ALTER COLUMN `manufacturer_sku` SET DEFAULT '',
    ALTER COLUMN `manufacturer_id` SET DEFAULT 0,
    MODIFY `features` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `introtext` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `metakey` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `metadesc` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `primary_video_url` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `owned_by` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `tags` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `language` SET DEFAULT '';

ALTER TABLE `#__sellacious_product_buttons`
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_categories`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_product_gst`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `hsn_sac` SET DEFAULT '';

ALTER TABLE `#__sellacious_product_package`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_physical`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `length` SET DEFAULT '',
    ALTER COLUMN `width` SET DEFAULT '',
    ALTER COLUMN `height` SET DEFAULT '',
    ALTER COLUMN `weight` SET DEFAULT '',
    MODIFY `whats_in_box` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `#__sellacious_product_prices`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `qty_min` SET DEFAULT 0,
    ALTER COLUMN `qty_max` SET DEFAULT 0,
    ALTER COLUMN `cost_price` SET DEFAULT 0,
    ALTER COLUMN `margin` SET DEFAULT 0,
    ALTER COLUMN `margin_type` SET DEFAULT 0,
    ALTER COLUMN `list_price` SET DEFAULT 0,
    ALTER COLUMN `calculated_price` SET DEFAULT 0,
    ALTER COLUMN `ovr_price` SET DEFAULT 0,
    ALTER COLUMN `product_price` SET DEFAULT 0,
    ALTER COLUMN `is_fallback` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_product_questions`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `questioner_name` SET DEFAULT '',
    ALTER COLUMN `questioner_email` SET DEFAULT '',
    MODIFY `question` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `answer` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_product_sellers`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `seller_sku` SET DEFAULT '',
    ALTER COLUMN `disable_stock` SET DEFAULT 0,
    ALTER COLUMN `stock` SET DEFAULT 0,
    ALTER COLUMN `over_stock` SET DEFAULT 0,
    ALTER COLUMN `stock_reserved` SET DEFAULT 0,
    ALTER COLUMN `stock_sold` SET DEFAULT 0,
    ALTER COLUMN `price_display` SET DEFAULT 0,
    MODIFY `query_form` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `product_address` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `product_location` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_product_seller_slot_limits`
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `full_day` SET DEFAULT 0,
    ALTER COLUMN `slot_limit` SET DEFAULT 0,
    ALTER COLUMN `slot_count` SET DEFAULT 0;

ALTER TABLE `#__sellacious_profiles`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `mobile` SET DEFAULT '',
    ALTER COLUMN `website` SET DEFAULT '',
    ALTER COLUMN `currency` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_pvs_barcodes`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `barcode` SET DEFAULT '',
    ALTER COLUMN `ean13` SET DEFAULT '',
    ALTER COLUMN `ean8` SET DEFAULT '',
    ALTER COLUMN `jan13` SET DEFAULT '',
    ALTER COLUMN `isbn` SET DEFAULT '',
    ALTER COLUMN `issn` SET DEFAULT '',
    ALTER COLUMN `upca` SET DEFAULT '',
    ALTER COLUMN `upce` SET DEFAULT '',
    ALTER COLUMN `itf14` SET DEFAULT '';

ALTER TABLE `#__sellacious_ratings`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `author_id` SET DEFAULT 0,
    ALTER COLUMN `author_name` SET DEFAULT '',
    ALTER COLUMN `author_email` SET DEFAULT '',
    ALTER COLUMN `buyer` SET DEFAULT 0,
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `rating` SET DEFAULT 0,
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `comment` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `reported` SET DEFAULT 0;

ALTER TABLE `#__sellacious_relatedproduct_groups`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `label_as_related` SET DEFAULT '',
    ALTER COLUMN `label_for_related` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_relatedproducts_xref`
    ALTER COLUMN `group_id` SET DEFAULT 0,
    ALTER COLUMN `parent_product_id` SET DEFAULT 0,
    ALTER COLUMN `child_product_id` SET DEFAULT 0;

ALTER TABLE `#__sellacious_reports`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    ALTER COLUMN `handler` SET DEFAULT '',
    MODIFY `columns` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `filter` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_reports_permissions`
    ALTER COLUMN `report_id` SET DEFAULT 0,
    ALTER COLUMN `user_cat_id` SET DEFAULT 0,
    ALTER COLUMN `permission_type` SET DEFAULT '';

ALTER TABLE `#__sellacious_rule_products`
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `rule_id` SET DEFAULT 0,
    ALTER COLUMN `class_id` SET DEFAULT 0,
    ALTER COLUMN `product_id` SET DEFAULT '',
    ALTER COLUMN `assignment` SET DEFAULT 0;

ALTER TABLE `#__sellacious_sellers`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0,
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `code` SET DEFAULT '',
    ALTER COLUMN `store_name` SET DEFAULT '',
    MODIFY `store_description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `store_address` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `currency` SET DEFAULT '',
    ALTER COLUMN `commission` SET DEFAULT '',
    ALTER COLUMN `store_location` SET DEFAULT '',
    ALTER COLUMN `ship_origin_address_line1` SET DEFAULT '',
    ALTER COLUMN `ship_origin_address_line2` SET DEFAULT '',
    ALTER COLUMN `ship_origin_address_line3` SET DEFAULT '',
    ALTER COLUMN `ship_origin_country` SET DEFAULT 0,
    ALTER COLUMN `ship_origin_state` SET DEFAULT 0,
    ALTER COLUMN `ship_origin_district` SET DEFAULT 0,
    ALTER COLUMN `ship_origin_zip` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_seller_commissions`
    ALTER COLUMN `product_catid` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `commission` SET DEFAULT '';

ALTER TABLE `#__sellacious_seller_listing`
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0,
    ALTER COLUMN `recurrence` SET DEFAULT 0,
    ALTER COLUMN `days` SET DEFAULT 0,
    ALTER COLUMN `slots` SET DEFAULT 0,
    ALTER COLUMN `slot_fee` SET DEFAULT 0,
    ALTER COLUMN `fee_total` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_seller_time_slots`
    ALTER COLUMN `timing_id` SET DEFAULT 0,
    ALTER COLUMN `from_time` SET DEFAULT '00:00:00',
    ALTER COLUMN `to_time` SET DEFAULT '00:00:00';

ALTER TABLE `#__sellacious_seller_timings`
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `week_day` SET DEFAULT 0,
    ALTER COLUMN `slot_window` SET DEFAULT 0,
    ALTER COLUMN `slot_window_unit` SET DEFAULT '',
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shippingrules`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `method_name` SET DEFAULT '',
    ALTER COLUMN `amount` SET DEFAULT 0,
    ALTER COLUMN `amount_additional` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    MODIFY `config` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `credit_to` SET DEFAULT '',
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_shippingrule_slabs`
    ALTER COLUMN `rule_id` SET DEFAULT 0,
    ALTER COLUMN `u` SET DEFAULT 0;

ALTER TABLE `#__sellacious_shiprule_next_time_rates`
    ALTER COLUMN `shippingrule_id` SET DEFAULT 0,
    MODIFY `next_x_time` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `amount` SET DEFAULT 0,
    ALTER COLUMN `add_to_slot_rates` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_shiprule_time_slot_rates`
    ALTER COLUMN `shippingrule_id` SET DEFAULT 0,
    ALTER COLUMN `slot_id` SET DEFAULT 0,
    ALTER COLUMN `amount` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_shoprules`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `terms` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `path` SET DEFAULT '',
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `filterable` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `ledger_id` SET DEFAULT 0,
    ALTER COLUMN `amount` SET DEFAULT '',
    ALTER COLUMN `sum_method` SET DEFAULT '',
    ALTER COLUMN `apply_on_all_products` SET DEFAULT 0,
    ALTER COLUMN `apply_rule_on_price_display` SET DEFAULT 0,
    ALTER COLUMN `apply_rule_on_list_price` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `rgt` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_shoprule_slabs`
    ALTER COLUMN `zip` SET DEFAULT '',
    ALTER COLUMN `unit` SET DEFAULT '';

ALTER TABLE `#__sellacious_splcategories`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `recurrence` SET DEFAULT 0,
    ALTER COLUMN `fee_amount` SET DEFAULT '',
    MODIFY `images` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `usergroups` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `parent_id` SET DEFAULT 0,
    ALTER COLUMN `path` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `rgt` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `access` SET DEFAULT 0;

ALTER TABLE `#__sellacious_staffs`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `category_id` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_statuses`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `type` SET DEFAULT '',
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `stock` SET DEFAULT '',
    ALTER COLUMN `is_stable` SET DEFAULT 0,
    ALTER COLUMN `notes_required` SET DEFAULT 0,
    MODIFY `allow_change_to` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `alert` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `usergroups` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `color_code` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `ordering` SET DEFAULT 0,
    ALTER COLUMN `is_core` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_transactions`
    ALTER COLUMN `txn_number` SET DEFAULT '',
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `order_id` SET DEFAULT 0,
    ALTER COLUMN `order_item_id` SET DEFAULT 0,
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `context_id` SET DEFAULT 0,
    ALTER COLUMN `reason` SET DEFAULT '',
    ALTER COLUMN `crdr` SET DEFAULT '',
    ALTER COLUMN `amount` SET DEFAULT 0,
    ALTER COLUMN `currency` SET DEFAULT '',
    ALTER COLUMN `balance` SET DEFAULT 0,
    ALTER COLUMN `payment_method_id` SET DEFAULT 0,
    MODIFY `payment_params` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `user_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `admin_notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `approved_by` SET DEFAULT 0,
    ALTER COLUMN `tags` SET DEFAULT 0,
    MODIFY `locked_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `test_mode` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_translations`
    ALTER COLUMN `language_code` SET DEFAULT '',
    ALTER COLUMN `reference_id` SET DEFAULT 0,
    ALTER COLUMN `reference_table` SET DEFAULT '',
    ALTER COLUMN `reference_field` SET DEFAULT '',
    MODIFY `value` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_user_favorites`
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `author_id` SET DEFAULT 0,
    ALTER COLUMN `record_id` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_user_gst`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `gst_num` SET DEFAULT '',
    ALTER COLUMN `pan_num` SET DEFAULT '',
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_utm`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `session_id` SET DEFAULT '',
    ALTER COLUMN `platform` SET DEFAULT '',
    ALTER COLUMN `browser` SET DEFAULT '',
    ALTER COLUMN `browser_version` SET DEFAULT '',
    ALTER COLUMN `is_mobile` SET DEFAULT 0,
    ALTER COLUMN `is_robot` SET DEFAULT 0,
    ALTER COLUMN `ip_address` SET DEFAULT '',
    ALTER COLUMN `session_start` SET DEFAULT '',
    ALTER COLUMN `session_hit` SET DEFAULT 0;

ALTER TABLE `#__sellacious_utm_links`
    ALTER COLUMN `utm_id` SET DEFAULT 0,
    ALTER COLUMN `page_url` SET DEFAULT '',
    ALTER COLUMN `hits` SET DEFAULT 0;

ALTER TABLE `#__sellacious_variants`
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    ALTER COLUMN `local_sku` SET DEFAULT '',
    MODIFY `features` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `owned_by` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `tags` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_variant_sellers`
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    ALTER COLUMN `price_mod` SET DEFAULT 0,
    ALTER COLUMN `price_mod_perc` SET DEFAULT 0,
    ALTER COLUMN `stock` SET DEFAULT 0,
    ALTER COLUMN `over_stock` SET DEFAULT 0,
    ALTER COLUMN `stock_reserved` SET DEFAULT 0,
    ALTER COLUMN `stock_sold` SET DEFAULT 0,
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0;

ALTER TABLE `#__sellacious_viewtemplates`
    ALTER COLUMN `title` SET DEFAULT '',
    ALTER COLUMN `alias` SET DEFAULT '',
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `state` SET DEFAULT 0,
    ALTER COLUMN `created_by` SET DEFAULT 0,
    ALTER COLUMN `modified_by` SET DEFAULT 0,
    MODIFY `params` text CHARACTER SET utf32 COLLATE utf32_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_viewtemplate_defaults`
    ALTER COLUMN `context` SET DEFAULT '',
    MODIFY `body` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_wishlist`
    ALTER COLUMN `user_id` SET DEFAULT 0,
    ALTER COLUMN `product_id` SET DEFAULT 0,
    ALTER COLUMN `variant_id` SET DEFAULT 0,
    ALTER COLUMN `seller_uid` SET DEFAULT 0,
    MODIFY `params` text COLLATE utf8mb4_unicode_ci DEFAULT NULL;

ALTER TABLE `#__sellacious_payment_charges`
    ALTER COLUMN `payment_id` SET DEFAULT 0,
    ALTER COLUMN `context` SET DEFAULT '',
    ALTER COLUMN `context_id` SET DEFAULT '',
    ALTER COLUMN `shipping` SET DEFAULT 0,
    ALTER COLUMN `tax_amount` SET DEFAULT 0,
    ALTER COLUMN `discount` SET DEFAULT 0,
    ALTER COLUMN `total` SET DEFAULT 0;
