<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var stdClass $displayData */
$config = ConfigHelper::getInstance('com_sellacious');
$url    = $config->get('shop_more_redirect');

if (!$url)
{
	$url = JRoute::_('index.php?option=com_sellacious&view=products');
}
?>
<fieldset>
	<div class="text-center">
		<h1><?php echo JText::_('COM_SELLACIOUSOPC_CART_EMPTY_CART_NOTICE') ?></h1><br/>
		<a class="btn btn-primary btn-large strong no-underline strong" href="<?php echo $url ?>">
			<?php echo JText::_('COM_SELLACIOUSOPC_CART_CONTINUE_SHOPPING') ?></a>
	</div>
</fieldset>
