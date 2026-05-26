<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  stdClass  $displayData */
$me     = JFactory::getUser();
$thread = $displayData['thread'];

if (is_array($thread) && count($thread)):
	foreach ($thread as $item):
		$layout = $item->context == 'system_message' ? 'com_sellacious.messages.bubbles.system_message' : 'com_sellacious.messages.bubbles.bubble';
		?>
        <li class="clearfix">
			<?php echo JLayoutHelper::render($layout, array('message' => $item)); ?>
        </li>

	<?php endforeach;
endif;
