ALTER TABLE `#__sellacious_transactions`
ADD `locked_reason` MEDIUMTEXT NOT NULL AFTER `tags`,
ADD `locked_until` TIMESTAMP NOT NULL DEFAULT '0000-00-00 00:00:00' AFTER `locked_reason`;

ALTER TABLE `#__sellacious_transactions`
CHANGE `state` `state` INT(11) NOT NULL COMMENT 'approved=1/disapproved=-1/pending=0/approval pending=2/cancelled=-2/locked=3';
