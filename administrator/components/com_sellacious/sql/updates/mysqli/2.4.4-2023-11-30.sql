ALTER TABLE `#__sellacious_clients`
    ADD COLUMN `account_number` varchar(50) DEFAULT NULL AFTER `client_type`;
