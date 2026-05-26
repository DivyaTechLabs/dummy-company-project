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
$me      = JFactory::getUser();
$helper  = SellaciousHelper::getInstance();
$message = $displayData['message'];
?>
<div class="message-system">
	<div class="label ctech-btn-secondary label-tag ">
		<?php echo $message->body; ?>
	</div>
</div>
