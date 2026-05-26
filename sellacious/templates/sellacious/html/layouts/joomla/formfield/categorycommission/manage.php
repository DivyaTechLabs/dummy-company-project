<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var  stdClass $displayData */
$field = (object)$displayData;

if (!$field->category_id):
	?>
	<div class="alert alert-info margin-top-5">
		<?php echo JText::_('COM_SELLACIOUS_COMMISSIONS_SAVE_FIRST'); ?>
	</div><?php
else:
	$url = JRoute::_('index.php?option=com_sellacious&view=commissions&id=' . $field->category_id . '&currency=' . $field->currency . '&filter[context]=' . $field->context . '&filter[form_type]=' . $field->form_type, false);
	?>
	<div>
		<button type="button" class="btn btn-xs btn-success manage-commissions"
		        data-drawer-url="<?php echo htmlspecialchars($url) ?>">
			<i class="fa fa-list-alt"></i> <?php echo JText::_('COM_SELLACIOUS_COMMISSIONS_MANAGE'); ?>
		</button>
	</div><?php
endif;
