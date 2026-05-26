ALTER TABLE `#__sellacious_paymentmethods`
ADD `seller_uid` INT(11) NOT NULL DEFAULT '0' AFTER `handler`;

ALTER TABLE `#__sellacious_payments`
ADD `beneficiary_id` INT(11) NOT NULL AFTER `method_id`;
