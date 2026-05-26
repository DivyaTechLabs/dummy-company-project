ALTER TABLE `#__sellacious_paymentmethods`
ADD `is_live` TINYINT(1) NOT NULL DEFAULT '-1' AFTER `allow_guest`;

UPDATE `#__sellacious_paymentmethods`
SET `is_live` = '1' WHERE `handler` IN ('custom', 'ewallet', 'cod');

UPDATE `#__sellacious_paymentmethods`
SET `is_live` = '0' WHERE `handler` = 'paypalstandard';
