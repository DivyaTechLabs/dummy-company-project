ALTER TABLE `#__sellacious_orders`
    ADD `test_mode` INT(11) NOT NULL AFTER `shipping_shoprules`;

ALTER TABLE `#__sellacious_transactions`
    ADD `test_mode` INT(11) NOT NULL AFTER `state`;

ALTER TABLE `#__sellacious_mailqueue`
    ADD `test_mode` INT(11) NOT NULL AFTER `state`;

ALTER TABLE `#__sellacious_profiles`
    ADD `params` TEXT NOT NULL AFTER `modified_by`;
