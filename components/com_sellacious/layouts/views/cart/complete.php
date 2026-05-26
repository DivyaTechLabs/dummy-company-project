<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var SellaciousViewCart $this */
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.css', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<fieldset>
	<div class="text-center">
		<h1><?php echo JText::_('COM_SELLACIOUS_CART_PAYMENT_SUBMITTED_HEADING') ?></h1><br/>
		<h5 class="strong"><?php echo JText::_('COM_SELLACIOUS_CART_PAYMENT_SUBMITTED') ?></h5>
		<br/>
		<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=orders'); ?>">
			<button class="btn btn-primary btn-large"><?php echo JText::_('COM_SELLACIOUS_CART_VIEW_YOUR_ORDERS_BUTTON_LABEL') ?></button></a>
	</div>
</fieldset>
