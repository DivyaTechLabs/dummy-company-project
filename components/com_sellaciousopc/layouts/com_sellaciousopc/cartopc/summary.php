<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

$html = $displayData["data"]["html"]["layout"];

JHtml::_('stylesheet', 'com_sellaciousopc/fe.layout.summary.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellaciousopc/fe.layout.summary.js', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<div id="cart-opc-summary" class="cart-opc hide-section">
	<div class="legend"><i class="fas fa-check"></i><?php echo JText::_('COM_SELLACIOUSOPC_CART_CHECKOUT_ORDER_SUMMARY_LABEL'); ?></div>
	<div id="summary-items">
		<?php echo $html;?>
	</div>
	<div id="summary-modal-items"></div>
	<div id="summary-folded" class="hidden"></div>
	<div class="section-overlay"></div>
</div>

<div id="cart-opc-items" class="cart-opc hidden">
	<div class="legend"><?php echo JText::_('COM_SELLACIOUSOPC_CART_CHECKOUT_CART_ITEMS_LABEL'); ?></div>
	<div id="cart-items"></div>
	<div id="cart-items-folded" class="hidden"></div>
</div>
