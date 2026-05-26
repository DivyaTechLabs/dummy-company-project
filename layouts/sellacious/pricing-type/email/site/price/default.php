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
$helper = SellaciousHelper::getInstance();
$config = ConfigHelper::getInstance('com_sellacious');
$me     = JFactory::getUser();

$registry = $displayData;
$reqLogin = $config->get('login_to_see_price');

JHtml::_('script', 'com_sellacious/util.toggle-button-content.js', array('relative' => true, 'version' => S_VERSION_CORE));

if ($reqLogin && $me->guest)
{
	$currentUrl = JUri::getInstance()->toString();
	$loginUrl   = JRoute::_('index.php?option=com_users&view=login&return=' . base64_encode($currentUrl), false);

	?><a class="login-title-text" href="<?php echo $loginUrl ?>"><?php
			echo JText::_('COM_SELLACIOUS_PRODUCT_PRICING_LOGIN_TO_VIEW'); ?></a><?php
}
else
{
	?>
	<div class="email-envelope">
	<a href="#" class="ctech-btn ctech-btn-sm ctech-btn-primary ctech-rounded gtag-price-email toggle-button-content">
		<span class="toggle-title"><i class="fa fa-envelope"></i>
			<?php echo JText::_('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_EMAIL_EMAIL_US'); ?></span>

		<?php
		$security = $config->get('contact_spam_protection');
		$email    = $registry->get('seller_email') ?: JText::_('COM_SELLACIOUS_PRODUCT_PRICING_TYPE_EMAIL_NO_EMAIL');

		if ($security)
		{
			?><span class="toggle-subtitle ctech-d-none"><img src="data:image/png;base64,<?php
				echo $helper->media->writeText($email, 4, true); ?>" alt=""/></span><?php
		}
		else
		{
			?><span class="toggle-subtitle ctech-d-none hasTooltip" title="<?php echo $email; ?>"><?php echo $email; ?></span><?php
		}
		?>
	</a></div>
	<?php
}
