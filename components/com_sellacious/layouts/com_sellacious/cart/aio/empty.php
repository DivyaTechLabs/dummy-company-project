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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var stdClass $displayData */
$config = ConfigHelper::getInstance('com_sellacious');

if (!($url = $config->get('shop_more_redirect')))
{
	$url = JRoute::_('index.php?option=com_sellacious&view=products');
}
?>
<fieldset>
	<div class="text-center">
		<h1><?php echo JText::_('COM_SELLACIOUS_CART_EMPTY_CART_NOTICE') ?></h1><br/>
		<a class="ctech-btn ctech-btn-primary ctech-btn-lg strong no-underline strong cart-empty-continue-btn" href="<?php echo $url ?>">
			<?php echo JText::_('COM_SELLACIOUS_CART_CONTINUE_SHOPPING') ?></a>
	</div>
</fieldset>
