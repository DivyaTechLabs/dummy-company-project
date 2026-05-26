ALTER TABLE `#__sellacious_pvs_barcodes`
    ADD `barcode` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL AFTER `variant_id`;
