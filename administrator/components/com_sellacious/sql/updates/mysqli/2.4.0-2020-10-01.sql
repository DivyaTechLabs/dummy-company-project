ALTER TABLE `#__sellacious_orders`
ADD `bt_state_id` INT(11) NOT NULL AFTER `bt_state`,
ADD `st_state_id` INT(11) NOT NULL AFTER `st_state`;

