ALTER TABLE `#__sellacious_orders`
    ADD `shipping_service_code` VARCHAR(100) NOT NULL COMMENT 'shortcode for shipping service (eg. Product Code in DHL)' AFTER `shipping_service`;

ALTER TABLE `#__sellacious_order_items`
    ADD `shipping_service_code` VARCHAR(100) NOT NULL COMMENT 'shortcode for shipping service (eg. Product Code in DHL)' AFTER `shipping_service`;
