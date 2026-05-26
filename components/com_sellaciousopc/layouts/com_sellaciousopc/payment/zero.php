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

/** @var  stdClass  $displayData */
?>
<div id="payment-methods">
	<div class="payment-method">
		<form action="<?php echo JRoute::_('index.php') ?>" method="post" class="form-validate form-horizontal">
			<table class="payment-table">
				<tfoot>
				<tr>
					<td class="center"><h3><?php echo JText::_('COM_SELLACIOUSOPC_CART_PAYMENT_ZERO_AMOUNT_MESSAGE'); ?></h3></td>
				</tr>
				</tfoot>
			</table>
		</form>
	</div>
</div>
