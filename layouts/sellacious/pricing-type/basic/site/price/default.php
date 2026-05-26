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

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/** @var  Registry $displayData */
$registry   = $displayData;
$helper     = SellaciousHelper::getInstance();
$config     = ConfigHelper::getInstance('com_sellacious');
$me         = JFactory::getUser();

$reqLogin   = $config->get('login_to_see_price');
$showPrice  = $config->inList('product', 'product_price_display_pages');
$c_currency = $helper->currency->current('code_3');
$s_currency = $helper->currency->forSeller($registry->get('seller_uid'), 'code_3');

if ($showPrice)
{
	if ($reqLogin && $me->guest)
	{
		$currentUrl = JUri::getInstance()->toString();
		$loginUrl   = JRoute::_('index.php?option=com_users&view=login&return=' . base64_encode($currentUrl), false);

		?><a class="login-title-text" href="<?php echo $loginUrl ?>"><?php
		echo JText::_('COM_SELLACIOUS_PRODUCT_PRICING_LOGIN_TO_VIEW'); ?></a><?php
	}
	else
	{
		$price_display = $config->get('product_price_display');
		?>
		<span class="product-price ctech-text-primary">
			<?php
			if ($registry->get('price.sales_price') >= CURRENCY_PRECISION)
			{
				echo $helper->currency->display($registry->get('price.sales_price'), $s_currency, $c_currency);

				if ($config->get('product_price_display_qty_label_detail') == 1)
				{
					 echo '/' . $registry->get('qty_title');
				}
			}
			else
			{
				echo JText::_('COM_SELLACIOUS_PRODUCT_PRICE_FREE');
			}
			?>
		</span>
		<span class="product-price-sellingPrice">
			<?php if ($price_display == 2 && $registry->get('price.list_price') >= CURRENCY_PRECISION): ?>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SELLING_PRICE_LABEL'); ?>
				<strong><del>
					<?php
					echo $helper->currency->display($registry->get('price.list_price'), $s_currency, $c_currency);

					if ($config->get('product_price_display_qty_label_detail') == 1)
					{
						echo '/' . $registry->get('qty_title');
					}
					?>
				</del></strong>
			<?php endif; ?>
		</span>
		<?php
	}
}
