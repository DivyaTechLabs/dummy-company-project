<?php
/**
 * @version     2.6.2
 * @package     Sellacious Cart Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Bhavika Matariya <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die('Restricted access');

JHtml::_('jquery.framework');

JHtml::_('ctech.bootstrap');

JHtml::_('script', 'mod_sellacious_cart/show-cart.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.cart.aio.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'mod_sellacious_cart/style.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.aio.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.css', array('version' => S_VERSION_CORE, 'relative' => true));

$options = array('size' => 'large', 'header' => false, 'v-centered' => true);

JText::script('MOD_SELLACIOUS_CART_PLUS_TAXES');
JText::script('MOD_SELLACIOUS_CART_EMPTY_CART_NOTICE');
JText::script('COM_SELLACIOUS_CART_CONFIRM_CLEAR_CART_ACTION_MESSAGE');

$app    = JFactory::getApplication();
$config = ConfigHelper::getInstance('com_sellacious');

$checkoutType = $config->get('checkout_type', 2);
$option       = $app->input->getString('option');
$view         = $app->input->getString('view');
$isOpc        = ($checkoutType == 2) && ($option == 'com_sellaciousopc' && $view == 'opc');
?>
<div class="ctech-wrapper">
	<div class="mod-sellacious-cart <?php echo $class_sfx; ?>" id="mod-sellacious-cart">

		<div class="mod-cart-container">
			<i class="fa fa-shopping-cart"></i> <span class="mod-total-products">0</span>

			<ul class="dropdown-menu mod-cart-ul ctech-float-right ctech-d-none">
				<li class="mod-products-list">
					<span><?php echo JText::_('MOD_SELLACIOUS_CART_PLEASE_WAIT'); ?></span>
				</li>
				<li class="mod-divider"></li>
				<li class="mod-total">
					<?php echo JText::_('MOD_SELLACIOUS_CART_TOTAL'); ?>
					<span class="mod-grand-total ctech-text-primary"></span>
				</li>
				<?php if ($cart_btn == 'checkout'): ?>
					<li class="mod-cart-show-btn">
						<button
							class="ctech-btn ctech-btn-sm ctech-btn-dark ctech-rounded-0"
							onclick="window.location.href = '<?php echo JRoute::_('index.php?option=com_sellacious&view=cart&layout=aio', false); ?>';">
							<?php echo JText::_('MOD_SELLACIOUS_CART_CHECKOUT'); ?>
						</button>
					</li>
				<?php elseif ($cart_btn == 'modal'): ?>
					<?php if ($config->get('cart_modal')): ?>
						<li class="mod-cart-show-btn">
							<?php if ($isOpc): ?>
								<button class="ctech-btn ctech-btn-sm ctech-btn-dark ctech-rounded-0 btn-cart-modal"
								        data-token="<?php echo JSession::getFormToken(); ?>">
									<?php echo JText::_('MOD_SELLACIOUS_CART_SHOW_CART'); ?>
								</button>
							<?php else: ?>
								<button class="ctech-btn ctech-btn-sm ctech-btn-dark ctech-rounded-0"
								        id="btn-modal-cart"
								        data-token="<?php echo JSession::getFormToken(); ?>">
									<?php echo JText::_('MOD_SELLACIOUS_CART_SHOW_CART'); ?>
								</button>
							<?php endif; ?>
						</li>
					<?php else: ?>
						<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=cart'); ?>">
							<?php echo JText::_('MOD_SELLACIOUS_CART_SHOW_CART'); ?>
						</a>
					<?php endif; ?>
				<?php endif; ?>
			</ul>
		</div>

		<?php echo JHtml::_('form.token'); ?>

		<div class="clearfix"></div>

		<noscript>
			<?php echo JText::_('MOD_SELLACIOUS_CART_JAVASCRIPT') ?>
		</noscript>
	</div>
</div>
