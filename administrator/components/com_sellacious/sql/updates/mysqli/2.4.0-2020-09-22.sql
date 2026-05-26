ALTER TABLE `#__sellacious_product_sellers`
  ADD COLUMN `cost_price` double NOT NULL DEFAULT 0.0 AFTER `price_display`,
  ADD COLUMN `margin` double NOT NULL DEFAULT 0.0 AFTER `cost_price`,
  ADD COLUMN `margin_type` int(11) NOT NULL DEFAULT 0.0 AFTER `margin`,
  ADD COLUMN `list_price` double NOT NULL DEFAULT 0.0 AFTER `margin_type`,
  ADD COLUMN `calculated_price` double NOT NULL DEFAULT 0.0 AFTER `list_price`,
  ADD COLUMN `ovr_price` double NOT NULL DEFAULT 0.0 AFTER `calculated_price`,
  ADD COLUMN `product_price` double NOT NULL DEFAULT 0.0 AFTER `ovr_price`;

ALTER TABLE `#__sellacious_product_sellers`
  CHANGE COLUMN `price_display` `price_display` int(11) NOT NULL COMMENT '@deprecated: use pricing type instead';

-- Move data around according to new structure

UPDATE `#__sellacious_product_sellers` AS `psx`
INNER JOIN `#__sellacious_product_prices` AS `pp` USING (product_id, seller_uid)
SET
  psx.cost_price = pp.cost_price,
  psx.margin = pp.margin,
  psx.margin_type = pp.margin_type,
  psx.list_price = pp.list_price,
  psx.calculated_price = pp.calculated_price,
  psx.ovr_price = pp.ovr_price,
  psx.product_price = pp.product_price
WHERE (psx.pricing_type = 'flat' OR psx.pricing_type = 'basic');

DELETE pp FROM `#__sellacious_product_prices` AS pp
INNER JOIN `#__sellacious_product_sellers` AS psx
WHERE pp.product_id=psx.product_id
  AND pp.seller_uid=psx.seller_uid
  AND (psx.pricing_type = 'flat' OR psx.pricing_type = 'basic');
