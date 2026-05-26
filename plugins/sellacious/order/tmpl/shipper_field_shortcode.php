<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

/** @var \Joomla\Registry\Registry  $displayData */

if (strlen($displayData->get('value.shipper_name', ''))): ?>
	<strong><u><?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_NAME'); ?></u></strong>
	<?php echo $displayData->get('value.shipper_name');
endif;
if (strlen($displayData->get('value.shipper_type', ''))): ?>
	<br><strong><u><?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_TYPE'); ?></u></strong>
	<?php echo $displayData->get('value.shipper_type', '');
endif;
