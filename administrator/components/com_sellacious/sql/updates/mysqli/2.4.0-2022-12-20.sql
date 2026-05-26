-- ----------------------------------------------------------------------------------------
-- Setting previously saved editor and textarea fields as non filterable.
-- ----------------------------------------------------------------------------------------

UPDATE `#__sellacious_mimes` SET `category` = 'image' WHERE `extension` IN ('.webp', '.svg');
