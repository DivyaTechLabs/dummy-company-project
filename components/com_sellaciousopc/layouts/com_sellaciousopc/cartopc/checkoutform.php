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

$html = $displayData["data"]["html"];

JHtml::_('stylesheet', 'com_sellaciousopc/fe.layout.checkoutform.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellaciousopc/fe.layout.checkoutform.js', array('version' => S_VERSION_CORE, 'relative' => true));

if (!empty($html)): ?>
	<div id="cart-opc-checkoutform" class="cart-opc hide-section">
		<div class="legend"><?php echo JText::_('COM_SELLACIOUSOPC_CART_CHECKOUT_CHECKOUTFORM_LABEL') ?></div>
		<div class="clearfix"></div>
		<div id="checkoutform-editor">
			<form id="checkoutform-container">
				<?php echo $html;?>
			</form>
		</div>
		<div class="clearfix"></div>
		<div class="section-overlay"></div>
	</div>
<?php endif;
