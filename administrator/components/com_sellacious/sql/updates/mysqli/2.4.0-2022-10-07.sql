ALTER TABLE `#__sellacious_payments`
    ADD COLUMN `notes` TEXT COLLATE utf8mb4_unicode_ci NOT NULL AFTER `amount_payable`,
    ADD COLUMN `customer_notes` TEXT COLLATE utf8mb4_unicode_ci NOT NULL AFTER `notes`;
