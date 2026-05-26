ALTER TABLE `#__sellacious_coupons`
    CHANGE `min_purchase` `min_purchase` DOUBLE NOT NULL,
    CHANGE `max_discount` `max_discount` DOUBLE NOT NULL,
    CHANGE `max_discount_total` `max_discount_total` DOUBLE NOT NULL;

ALTER TABLE `#__sellacious_order_items`
    CHANGE `cost_price` `cost_price` DOUBLE NOT NULL,
    CHANGE `price_margin` `price_margin` DOUBLE NOT NULL,
    CHANGE `list_price` `list_price` DOUBLE NOT NULL,
    CHANGE `calculated_price` `calculated_price` DOUBLE NOT NULL,
    CHANGE `override_price` `override_price` DOUBLE NOT NULL,
    CHANGE `product_price` `product_price` DOUBLE NOT NULL,
    CHANGE `sales_price` `sales_price` DOUBLE NOT NULL,
    CHANGE `variant_price` `variant_price` DOUBLE NOT NULL,
    CHANGE `basic_price` `basic_price` DOUBLE NOT NULL,
    CHANGE `discount_amount` `discount_amount` DOUBLE NOT NULL,
    CHANGE `tax_amount` `tax_amount` DOUBLE NOT NULL,
    CHANGE `shipping_amount` `shipping_amount` DOUBLE NOT NULL,
    CHANGE `sub_total` `sub_total` DOUBLE NOT NULL;

ALTER TABLE `#__sellacious_paymentmethods`
    CHANGE `percent_fee` `percent_fee` DOUBLE NOT NULL,
    CHANGE `flat_fee` `flat_fee` DOUBLE NOT NULL COMMENT 'Always in shop currency';
