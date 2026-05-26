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
defined('_JEXEC') or die;

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE, 'relative' => false));
JHtml::_('script', 'com_sellaciousopc/util.opc.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellaciousopc/fe.view.opc.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.sellacious.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.aio.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellaciousopc/fe.view.opc.css', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('script', 'media/com_sellacious/js/plugin/datepicker/dcalendar.picker.js', array('version' => S_VERSION_CORE, 'relative' => false));
JHtml::_('stylesheet', 'media/com_sellacious/js/plugin/datepicker/dcalendar.picker.css', array('version' => S_VERSION_CORE, 'relative' => false));

JText::script('COM_SELLACIOUSOPC_USER_CONFIRM_ADDRESS_REMOVE_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_CONFIRM_LOGOUT_ACTION_MESSAGE');
JText::script('COM_SELLACIOUSOPC_USER_CONFIRM_ADDRESS_REMOVE_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_CONFIRM_CLEAR_CART_ACTION_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_ADDRESSES_EMPTY_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_ADDRESS_BILLING_EMPTY_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_ADDRESS_SHIPPING_EMPTY_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_GRAND_TOTAL_LABEL');

JText::script('COM_SELLACIOUSOPC_CART_AIO_LOGIN_PROGRESS');
JText::script('COM_SELLACIOUSOPC_CART_AIO_REGISTRATION_PROGRESS');
JText::script('COM_SELLACIOUSOPC_CART_AIO_GUEST_CHECKOUT_INIT_PROGRESS');
JText::script('COM_SELLACIOUSOPC_CART_REDIRECT_WAIT_MESSAGE');
JText::script('COM_SELLACIOUSOPC_CART_ORDER_PAYMENT_INIT_FAILURE');

$user = JFactory::getUser();
$columns = $this->sections;
?>
<h1><?php echo JText::_("COM_SELLACIOUSOPC_CART_TITLE");?></h1>

<div class="cart-opc-container w100p" id="cart-opc-container">
	<?php
	$data = array(
		"columns" => $columns,
		"cart" => $this->cart
	);

	echo JLayoutHelper::render('com_sellaciousopc.cartopc.cart', $data, '', array('debug' => 0));?>
</div>
	<!-- We use modal in this same page, so create new instance of opc -->
<?php
$options = array(
	'size'     => 'large',
	'header'   => false,
	'v-centered' => true
);

echo JHtml::_('ctechBootstrap.modal', 'modal-cart', '', '', '', $options);

echo JHtml::_('form.token');
