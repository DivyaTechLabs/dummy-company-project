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
$me        = JFactory::getUser();
$config    = ConfigHelper::getInstance('com_sellacious');

$reqLogin  = $config->get('login_to_see_price');
$showPrice = $config->inList('product', 'product_price_display_pages');

if (!$reqLogin || !$me->guest)
{
	?>
	<a href="#" class="ctech-btn ctech-btn-primary ctech-btn-sm ctech-rounded gtag-price-call toggle-button-content">
		<span class="toggle-title"><i class="fa fa-phone"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_CALL_CALL_US'); ?></span>

		<?php
		$security = $config->get('contact_spam_protection');
		$phone    = $registry->get('seller_mobile') ?: JText::_('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_CALL_NO_NUMBER');

		if ($security)
		{
			?><span class="toggle-subtitle ctech-d-none"><img src="data:image/png;base64,<?php
			echo $helper->media->writeText($phone, 4, true); ?>" alt=""/></span><?php
		}
		else
		{
			?>
			<span class="toggle-subtitle ctech-d-none"><?php echo $phone; ?></span>
			<?php
		}
		?>
	</a>
	<?php
}
else
{
	$currentUrl = JUri::getInstance()->toString();
	$loginUrl   = JRoute::_('index.php?option=com_users&view=login&return=' . base64_encode($currentUrl), false);

	?><a class="login-title-text" href="<?php echo $loginUrl ?>"><?php
			echo JText::_('COM_SELLACIOUS_PRODUCT_PRICING_LOGIN_TO_VIEW'); ?></a><?php
}
