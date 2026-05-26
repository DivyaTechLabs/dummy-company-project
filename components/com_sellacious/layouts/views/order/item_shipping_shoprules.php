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

/** @var  array  $shipping_shoprules */
/** @var  array  $sellers */
/** @var  string $o_currency */

extract($displayData);
?>

<div class="col-sm-12">
	<?php
	if ($shipping_shoprules && count($shipping_shoprules))
	{
		?>
		<div>
			<div style="padding: 0">
				<table class="w100p shoprule-info">
					<?php
					foreach ($shipping_shoprules as $ri => $rule)
					{
						if ($rule->change != 0)
						{
							?>
							<tr>
								<td>
									<?php echo str_repeat('|&mdash;', $rule->level - 1) ?>
									<?php echo $this->escape($rule->title); ?>
								</td>
								<td class="text-right nowrap" style="width:90px;">
									<?php
									$helper     = SellaciousHelper::getInstance();
									$c_currency = $helper->currency->current('code_3');
									$value      = $helper->currency->display(abs($rule->change), $o_currency, $c_currency);
									echo ($rule->change >= CURRENCY_PRECISION) ? '(+) ' . $value : '(-) ' . $value;
									?>
								</td>
							</tr>
							<?php
						}
					}
					?>
				</table>
			</div>
		</div>
		<?php
	}
	?>
</div>
