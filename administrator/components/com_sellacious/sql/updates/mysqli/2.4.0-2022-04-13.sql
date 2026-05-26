CREATE TABLE IF NOT EXISTS `#__sellacious_payment_charges` (
	`payment_id` int(11) NOT NULL,
	`context` varchar(255) NOT NULL,
	`context_id` varchar(255) NOT NULL,
	`shipping` double NOT NULL,
	`tax_amount` double  NOT NULL,
	`discount` double NOT NULL,
	`total` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
