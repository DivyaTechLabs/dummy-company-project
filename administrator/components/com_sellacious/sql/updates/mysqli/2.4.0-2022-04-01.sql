UPDATE `#__sellacious_shoprule_slabs` As s LEFT JOIN `#__sellacious_locations` As l ON l.id = s.zip SET s.zip = l.title WHERE s.zip != NULL;
