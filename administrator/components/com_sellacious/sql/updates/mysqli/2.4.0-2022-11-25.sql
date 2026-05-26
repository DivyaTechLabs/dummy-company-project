-- ----------------------------------------------------------------------------------------
-- Setting previously saved editor and textarea fields as non filterable.
-- ----------------------------------------------------------------------------------------

UPDATE `#__sellacious_fields` SET `filterable` = 0 WHERE `type` = 'editor' OR `type` = 'textarea';

-- ----------------------------------------------------------------------------------------
-- Setting previously saved editor and textarea category fields as non filterable.
-- ----------------------------------------------------------------------------------------

UPDATE `#__sellacious_category_fields` SET `filterable` = NULL WHERE `field_id` in (SELECT `id` FROM `#__sellacious_fields` WHERE `type` = 'editor' OR `type` = 'textarea' );
