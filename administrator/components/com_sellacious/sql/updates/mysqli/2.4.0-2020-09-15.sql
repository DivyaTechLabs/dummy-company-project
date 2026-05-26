ALTER TABLE `#__sellacious_products`
 ADD `marketplace_sku` VARCHAR(250) NOT NULL AFTER `local_sku`;

ALTER TABLE `#__sellacious_order_items`
ADD `marketplace_sku` VARCHAR(250) NOT NULL AFTER `local_sku`;
