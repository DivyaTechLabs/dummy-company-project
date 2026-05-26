ALTER TABLE `#__sellacious_order_invoices`
    ADD COLUMN `invoice_number` varchar(250) NOT NULL AFTER `item_uid`;

