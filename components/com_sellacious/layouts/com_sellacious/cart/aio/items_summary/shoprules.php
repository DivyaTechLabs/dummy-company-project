<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  array    $displayData */
/** @var  array    $shoprules */
/** @var  integer  $quantity */

extract($displayData);

$helper     = SellaciousHelper::getInstance();
$g_currency = $helper->currency->getGlobal('code_3');

foreach ($shoprules as $ri => $rule)
{
	if (abs($rule->change) >= CURRENCY_PRECISION)
	{
		// $rule = {level, title, percent, amount, input, change, output};
		?>
		<div class="item-price price-row shop-rules">
			<span class="cart-item-attr-label">
				<?php echo $this->escape($rule->title) ?> @ <?php echo $rule->percent ? sprintf('%s%%', number_format($rule->amount, 2)) :
					$helper->currency->display($rule->amount, $g_currency, ''); ?>
			</span>
			<span class="cart-item-attr-value">
				<?php
				$iChangeU = $helper->currency->display(abs($rule->change), $g_currency, '');
				$iChange  = $helper->currency->display(abs($rule->change) * $quantity, $g_currency, '');

				echo sprintf('%s x %s = <strong>%s</strong>', $iChangeU, $quantity, $iChange);
				?>
			</span>
		</div>
		<?php
	}
}
