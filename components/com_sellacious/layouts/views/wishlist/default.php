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

/** @var  SellaciousViewWishlist $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');

JHtml::_('script', 'com_sellacious/fe.view.sellacious.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.cart.aio.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.wishlist.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/util.rating.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.wishlist.css', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_PRODUCT_WISHLIST_ITEMS');

$config = ConfigHelper::getInstance('com_sellacious');
$url    = $config->get('shop_more_redirect', JRoute::_('index.php?option=com_sellacious&view=products'));
?>
<div class="ctech-wrapper">
	<div class="wishlist-heading">
		<h2><span class="wishlist"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_WISHLIST') ?></span>
			<span class="product-number">(<?php echo $this->get('Total'); ?>&nbsp;<?php
				echo JText::_('COM_SELLACIOUS_PRODUCT_WISHLIST_ITEMS') ?>)</span></h2>
	</div>

	<div class="wishlist-products-container">
		<?php
		$args = array('id' => 'wishlistPage', 'items' => $this->items, 'context' => array('wishlist', 'products'));

		echo JLayoutHelper::render('sellacious.product.grid', $args);
		?>
	</div>
	<fieldset class="hidden" id="empty-wishlist">
		<h1><?php echo JText::_('COM_SELLACIOUS_CART_EMPTY_WISHLIST_NOTICE') ?></h1>
		<h4><?php echo JText::_('COM_SELLACIOUS_CART_EMPTY_WISHLIST_MESSAGE') ?></h4><br/>
		<a class="ctech-btn ctech-btn-primary strong no-underline" href="<?php echo $url ?>">
			<?php echo JText::_('COM_SELLACIOUS_WISHLIST_CONTINUE_SHOPPING') ?></a>
	</fieldset>

	<?php echo JHtml::_('form.token'); ?>
</div>
