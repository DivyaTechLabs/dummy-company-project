<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\Registry\Registry;
use Sellacious\Media\File\MediaFileHelper;

/** @var  object  $field */
$registry  = new Registry($field->value);
$tableName = $registry->get('table_name');
$recordId  = $registry->get('record_id');
$context   = $registry->get('context');

if ($tableName && $context && $recordId):
	$files = MediaFileHelper::getFiles($tableName, $recordId, $context); ?>
	<ul class="ctech-list-unstyled list-unstyled">
		<?php foreach ($files as $file): ?>
			<li><a href="<?php echo $file->getUrl(); ?>" target="_blank"><?php echo $file->getName(); ?></a></li>
		<?php endforeach; ?>
	</ul><?php
endif;
