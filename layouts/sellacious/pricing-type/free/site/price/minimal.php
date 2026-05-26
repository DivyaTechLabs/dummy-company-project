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
$registry  = $displayData;
$helper    = SellaciousHelper::getInstance();
$config    = ConfigHelper::getInstance('com_sellacious');
$me        = JFactory::getUser();

$reqLogin  = $config->get('login_to_see_price');
$showPrice = $config->inList('product', 'product_price_display_pages');

if ($showPrice)
{
    if (!$reqLogin || !$me->guest)
	{
		?>
		<span class="product-price ctech-text-primary">
			<?php echo JText::_('COM_SELLACIOUS_PRODUCT_PRICE_FREE'); ?>
		</span>
		<?php
	}
	else
	{
		$currentUrl = JUri::getInstance()->toString();
		$loginUrl   = JRoute::_('index.php?option=com_users&view=login&return=' . base64_encode($currentUrl), false);

		?><a class="login-to-view-price" href="<?php echo $loginUrl ?>"><?php
			echo JText::_('COM_SELLACIOUS_PRODUCT_PRICING_LOGIN_TO_VIEW'); ?></a><?php
	}
}
