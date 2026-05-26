<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

/** @var  array   $displayData */
/** @var  array   $rules */
/** @var  string  $label */

extract($displayData);

$helper     = SellaciousHelper::getInstance();
$g_currency = $helper->currency->getGlobal('code_3');

foreach ($rules as $rule)
{
	if (is_object($rule) && abs($rule->change) >= CURRENCY_PRECISION)
	{
		?>
		<div class="cart-item-attr clearfix">
			<div class="cart-item-attr-label">
				<label>
					<?php echo $this->escape($rule->title) ?> @ <?php echo $rule->percent ? sprintf('%s%%', number_format($rule->amount, 2)) :
						$helper->currency->display($rule->amount, $g_currency, '');
						echo strlen($label) ? '<br>' . $label : ''; ?>
				</label>
			</div>
			<div class="cart-item-attr-value">
				<span><?php echo $helper->currency->display(abs($rule->change), $g_currency, ''); ?></span>
			</div>
		</div>
		<?php
	}
}
?>
