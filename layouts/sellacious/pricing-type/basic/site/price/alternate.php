<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/** @var  Registry $displayData */
$registry = $displayData;
$helper   = SellaciousHelper::getInstance();
$config   = ConfigHelper::getInstance('com_sellacious');
$me       = JFactory::getUser();

$reqLogin         = $config->get('login_to_see_price');
$showPrice        = $config->inList('product', 'product_price_display_pages');
$displayType      = $config->get('dynamic_prices_display_type', 1);
$minQtyFirst      = $config->get('dynamic_prices_sort_qty_min', false);
$hideFallback     = $config->get('dynamic_prices_hide_fallback', false);
$showLoginMsg     = $config->get('dynamic_prices_show_login_alert', true);
$bulkPricingLabel = $config->get('dynamic_prices_bulk_pricing_label', JText::_('COM_SELLACIOUS_PRODUCT_PRICE_OFFER'));
$hidePublicPrice  = $config->get('hide_public_price_from_user', true);
$cCurrency        = $helper->currency->current('code_3');
$sCurrency        = $helper->currency->forSeller($registry->get('seller_uid'), 'code_3');

if (!($reqLogin && $me->guest) && $showPrice)
{
	$prices = $registry->get('prices');

	if (is_array($prices) && count($prices) > 1)
	{
		if ($minQtyFirst)
		{
			$prices = ArrayHelper::sortObjects($prices, 'qty_min');
		}
		?>
		<div class="ctech-clearfix"></div>
		<table class="w100p price-list ctech-table-striped">
			<tr>
				<th class="nowrap" colspan="2"><?php echo $bulkPricingLabel; ?></th>
			</tr>
			<?php
			foreach ($prices as $price)
			{
				/*
				 * Hide price if,
				 * 1. Fallback price should be hidden, OR
				 * 2. Public price should be hidden for logged-in user
				 */
				$isFallback = $price->is_fallback;
				$hide       = ($hideFallback && $isFallback) || (!$isFallback && !$me->guest && $hidePublicPrice && !$price->client_category);

				if ($hide)
				{
					continue;
				}

				if ($price->qty_min && $price->qty_max)
				{
					if ($displayType == 1)
					{
						$label = JText::sprintf('COM_SELLACIOUS_PRODUCT_PRICE_QUANTITY_MIN_TO_MAX', $price->qty_min, $price->qty_max);
					}
					else
					{
						$label = $displayType == 3 ? JText::sprintf('COM_SELLACIOUS_PRODUCT_PRICE_BELOW_QUANTITY_MAX', $price->qty_max) : JText::sprintf('COM_SELLACIOUS_PRODUCT_PRICE_ABOVE_QUANTITY_MIN', $price->qty_min);
					}
				}
				elseif ($price->qty_min && !$price->qty_max)
				{
					$label = JText::sprintf('COM_SELLACIOUS_PRODUCT_PRICE_ABOVE_QUANTITY_MIN', $price->qty_min);
				}
				elseif (!$price->qty_min && $price->qty_max)
				{
					$label = JText::sprintf('COM_SELLACIOUS_PRODUCT_PRICE_BELOW_QUANTITY_MAX', $price->qty_max);
				}
				elseif ($isFallback == 0)
				{
					$label = JText::_('COM_SELLACIOUS_PRODUCT_PRICE_OFFER_PRICE');
				}
				elseif ($isFallback)
				{
					$label = JText::_('COM_SELLACIOUS_PRODUCT_PRICE_DEFAULT_PRICE');
				}
				else
				{
					$label = JText::_('COM_SELLACIOUS_PRODUCT_PRICE_STANDARD_PRICE');
				}

				if ($price->client_category)
				{
					$label .= sprintf('<br/><small style="color: #666;">%s<span class="red">*</span></small>', $price->client_category);
				}
				?>
				<tr>
					<td style="line-height: 1.1;" class="productQuantity"><strong><?php echo $label; ?></strong></td>
					<td class="nowrap priceForQuantity">
						<?php
						if ($price->sales_price >= CURRENCY_PRECISION)
						{
							try
							{
								echo $helper->currency->display($price->sales_price, $sCurrency, $cCurrency);
							}
							catch (Exception $e)
							{
							}
						}
						else
						{
							echo JText::_('COM_SELLACIOUS_PRODUCT_PRICE_FREE');
						}
						?>
					</td>
				</tr>
				<?php
			}
			?>
		</table>
		<?php if ($me->guest && $showLoginMsg) { ?>
			<div class="alert alert-warning my-2">
				<span><?php echo JText::sprintf('COM_SELLACIOUS_PRODUCT_PRICE_LOGIN_ALERT', JRoute::link('site', 'index.php?option=com_users&view=login', JRoute::TLS_IGNORE, true)); ?></span>
			</div>
		<?php }
	}
}
