UPDATE `#__sellacious_statuses`
SET `allow_change_to` = '[\"46\",\"47\",\"48\",\"50\",\"85\"]'
WHERE `type` = 'approved' AND `context` = 'order.package';
