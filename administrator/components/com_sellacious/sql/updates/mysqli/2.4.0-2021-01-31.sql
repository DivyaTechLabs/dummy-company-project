DROP TABLE `#__sellacious_units`;
DROP TABLE `#__sellacious_unitconversions`;

ALTER TABLE `#__sellacious_product_physical` DROP `vol_weight`;
ALTER TABLE `#__sellacious_physical_sellers` DROP `vol_weight`;
ALTER TABLE `#__sellacious_package_sellers` DROP `vol_weight`;

UPDATE `#__sellacious_fields` SET `type` = 'measurement' WHERE `type` = 'unitcombo';
