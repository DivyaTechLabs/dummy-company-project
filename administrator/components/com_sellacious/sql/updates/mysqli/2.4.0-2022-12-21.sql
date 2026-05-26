-- ----------------------------------------------------------------------------------------
-- To Remove Ewallet payment method from guest checkout.
-- ----------------------------------------------------------------------------------------

UPDATE `#__sellacious_paymentmethods` SET `allow_guest` = 0 WHERE `handler` = 'ewallet';
