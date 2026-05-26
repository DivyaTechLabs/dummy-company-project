<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

/** @var  stdClass  $displayData */
$item       = $displayData;
$helper     = SellaciousHelper::getInstance();
$c_currency = $helper->currency->current('code_3');
$show_range = $item->range_min_price < $item->range_max_price;

if ($show_range):
	?>
	<span class="hasTooltip" data-placement="right" title="<?php echo $item->seller_currency ?>">
		<?php echo $helper->currency->display($item->range_min_price, $item->seller_currency, null) . ' - '; ?>
		<?php echo $helper->currency->display($item->range_max_price, $item->seller_currency, null); ?>
	</span>
<?php
else:
	?>
	<span class="hasTooltip" data-placement="right" title="<?php echo $item->seller_currency ?>">
						<?php echo $helper->currency->display($item->sales_price, $item->seller_currency, null); ?></span>
	<br><?php

	if ($item->seller_currency != $c_currency): ?>
	<small class="hasTooltip" data-placement="right" title="<?php echo $c_currency ?>">
		<?php echo $helper->currency->display($item->sales_price, (string) $item->seller_currency, $c_currency); ?></small><?php
	endif;
endif;
