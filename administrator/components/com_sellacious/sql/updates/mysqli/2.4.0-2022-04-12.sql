UPDATE `#__sellacious_statuses`
SET `allow_change_to` = '[\"45\",\"61\",\"66\"]'
WHERE `type` = 'order_placed' AND `context` = 'order.package';
