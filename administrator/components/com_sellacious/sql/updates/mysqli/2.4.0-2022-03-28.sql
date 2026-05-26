ALTER TABLE `#__sellacious_order_items` ADD `subtotal_with_shipping` double AFTER `sub_total`;
UPDATE `#__sellacious_order_items` SET subtotal_with_shipping=sub_total+shipping_subtotal;
