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

use Sellacious\Config\ConfigHelper;

/** @var SellaciousViewCart $this */
JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('behavior.calendar');
JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE, 'relative' => false));
JHtml::_('script', 'com_sellacious/util.cart.aio.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.cart.aio.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.aio.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.addresses.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.cart.aio-steps.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.custom-attributes.css',  array('relative' => true, 'version' => S_VERSION_CORE));

JHtml::_('script', 'media/com_sellacious/js/plugin/datepicker/dcalendar.picker.js', array('version' => S_VERSION_CORE, 'relative' => false));
JHtml::_('stylesheet', 'media/com_sellacious/js/plugin/datepicker/dcalendar.picker.css', array('version' => S_VERSION_CORE, 'relative' => false));

JHtml::_('script', 'jui/jquery.minicolors.min.js', array('version' => 'auto', 'relative' => true));
JHtml::_('stylesheet', 'jui/jquery.minicolors.css', array('version' => 'auto', 'relative' => true));

JText::script('COM_SELLACIOUS_CART_CONFIRM_LOGOUT_ACTION_MESSAGE');
JText::script('COM_SELLACIOUS_USER_CONFIRM_ADDRESS_REMOVE_MESSAGE');
JText::script('COM_SELLACIOUS_CART_CONFIRM_CLEAR_CART_ACTION_MESSAGE');
JText::script('COM_SELLACIOUS_CART_ADDRESSES_EMPTY_MESSAGE');
JText::script('COM_SELLACIOUS_CART_ADDRESS_BILLING_EMPTY_MESSAGE');
JText::script('COM_SELLACIOUS_CART_ADDRESS_SHIPPING_EMPTY_MESSAGE');
JText::script('COM_SELLACIOUS_CART_GRAND_TOTAL_LABEL');

JText::script('COM_SELLACIOUS_UI_PROGRESS_WAIT_MESSAGE');
JText::script('COM_SELLACIOUS_CART_AIO_LOGIN_PROGRESS');
JText::script('COM_SELLACIOUS_CART_AIO_REGISTRATION_PROGRESS');
JText::script('COM_SELLACIOUS_CART_AIO_GUEST_CHECKOUT_INIT_PROGRESS');
JText::script('COM_SELLACIOUS_CART_REDIRECT_WAIT_MESSAGE');
JText::script('COM_SELLACIOUS_CART_ORDER_PAYMENT_INIT_FAILURE');
JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_NOTICE');
JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_MESSAGE');
JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_SUCCESS');
JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_WARNING');
JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_INFO');
JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_ERROR');

$user        = JFactory::getUser();
$config      = ConfigHelper::getInstance('com_sellacious');
$securityCfg = ConfigHelper::getInstance('com_sellacious', 'security');
$allowReg    = $securityCfg->get('users.allow_user_registration', 1);

$loginFields = $this->helper->cart->getLoginForm()->getFieldset();
$loginEmail  = $loginFields['login_email'];
?>
<div class="ctech-wrapper">
	<div id="cart-aio-container" class="cart-aio-container w100p">

		<div id="cart-aio-steps">
			<div class="widget-body fuelux">
				<div class="wizard">
					<ul class="steps"></ul>
				</div>
			</div>
		</div>

		<form>
			<div id="cart-aio-account" class="cart-aio">
				<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_USER_LABEL') ?></div>
				<div class="fieldset-inner">
					<input type="hidden" id="login_user_id" value="<?php echo $user->id ?>"/>
					<input type="hidden" id="is_guest_checkout" value="<?php echo (int) $this->cart->getParam('guest_checkout') ?>"/>

					<div class="ctech-row" id="login_email-row">
						<div class="form-horizontal ctech-col-8 ctech-col-sm-7">
							<?php echo $loginEmail->label . $loginEmail->input; ?>
						</div>
						<div class="ctech-col-4 ctech-col-sm-5">
							<button type="button" class="ctech-btn ctech-btn-default hidden" id="login_email_submit"><span class="hidden-phone"><?php
									echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_EMAIL_SUBMIT') ?> </span><i class="fa fa-arrow-right"></i>
							</button>
							<button type="button" class="ctech-btn ctech-btn-default ctech-btn-sm hidden" id="login_email_change"><span class="hidden-phone"><?php
									echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_EMAIL_CHANGE') ?> </span><i class="fa fa-undo"></i></button>
							<button type="button" class="ctech-btn ctech-btn-danger ctech-btn-sm hidden" id="login_logout"><span class="hidden-phone"><?php
									echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_LOGOUT') ?> </span><i class="fa fa-arrow-right"></i></button>
							<button type="button" class="ctech-btn ctech-btn-primary ctech-btn-sm ctech-rounded-circle ctech-float-right btn-cart-modal"
									style="margin-left: 5px;"><i class="fa fa-shopping-cart"></i></button>
						</div>
					</div>

					<div class="ctech-row" id="login_passwd-row">
						<div class="form-horizontal ctech-col-8 ctech-col-sm-7">
							<label for="login_passwd" class="label-inline hidden-phone"><?php
								echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_INPUT_PASSWORD') ?></label>
							<input type="password" id="login_passwd" class="input-inline"/>
						</div>
						<div class="ctech-col-4 ctech-col-sm-5">
							<button type="button" class="ctech-btn ctech-btn-primary ctech-btn-sm gtag-login" id="login_password_submit"><span class="hidden-phone"><?php
									echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_ACCOUNT_LOGIN') ?> </span><i class="fa fa-lock"></i></button>
							<a class="ctech-btn ctech-btn-default ctech-btn-sm" id="login_reset" href="<?php
							echo JText::_('index.php?option=com_users&view=reset'); ?>"><span class="hidden-phone"><?php
									echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_ACCOUNT_LOST_PASSWORD') ?> </span></a>
						</div>
					</div>

					<?php
					$loginFields = $this->helper->cart->getLoginForm()->getFieldset();

					if ($loginFields && isset($loginFields['cart_login_captcha'])): ?>
						<div class="ctech-row" id="login_security-row">
							<div class="ctech-col-md-2">&nbsp;</div>
							<div class="form-horizontal ctech-col-8 ctech-col-sm-7">
								<div class="margin-5"><?php echo $loginFields['cart_login_captcha']->input; ?></div>
							</div>
							<div class="ctech-clearfix"></div>
						</div>
					<?php endif; ?>

					<?php
					$registerFields = $this->helper->cart->getRegisterForm()->getFieldset();

					if ($allowReg && $registerFields && isset($registerFields['cart_register_captcha'])): ?>
						<div class="ctech-row" id="register_security-row">
							<div class="ctech-col-md-2">&nbsp;</div>
							<div class="form-horizontal ctech-col-8 ctech-col-sm-7">
								<div class="margin-5"><?php echo $registerFields['cart_register_captcha']->input; ?></div>
							</div>
							<div class="ctech-clearfix"></div>
						</div>
					<?php endif; ?>

					<div class="account-register">
						<?php if (!$config->get('disable_guest_checkout', 0)): ?>
							<button type="button" class="ctech-btn ctech-btn-info ctech-btn-sm hidden ctech-float-right"
							        id="btn_guest_checkout"><?php
								echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_GUEST_CHECKOUT') ?> <i
									class="fa fa-user-secret"></i></button>
						<?php endif; ?>

						<?php if ($allowReg): ?>
							<button type="button"
							        class="ctech-btn ctech-btn-success ctech-btn-sm hidden ctech-float-right ctech-mr-2"
							        id="login_email_register"><?php
								echo JText::_('COM_SELLACIOUS_CART_AIO_CHECKOUT_BTN_ACCOUNT_REGISTER') ?> <i
									class="fa fa-arrow-right"></i></button>
							<div class="ctech-clearfix"></div>
						<?php endif; ?>
					</div>
					<div class="ctech-clearfix"></div>

					<div id="guest_checkout-info" class="form-horizontal nowrap hidden">
						<label class="pull-left"><?php echo JText::_('COM_SELLACIOUS_CART_AIO_GUEST_CHECKOUT_LABEL'); ?> &nbsp;&nbsp;</label>
						<a class="ctech-btn ctech-btn-sm ctech-btn-default btn-edit ctech-float-right"><i class="fa fa-edit"></i> </a>
					</div>


					<div class="ctech-clearfix"></div>
				</div>
				<div class="ctech-clearfix"></div>
			</div>
		</form>

		<a class="ctech-btn ctech-btn-sm ctech-float-right edit-cart-aio btn-cart-modal margin-5">
			<i class="fa fa-shopping-cart"></i>
			<span class="cart-label"><?php echo JText::_('COM_SELLACIOUS_CART_BTN_SUMMARY_CART_LABEL') ?></span>
		</a>
		<div id="cart-aio-items" class="cart-aio hidden">
			<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_CART_ITEMS_LABEL'); ?></div>
			<div id="cart-items"></div>
			<div id="cart-items-folded" class="hidden"></div>
		</div>

		<div id="cart-aio-address" class="cart-aio hidden ctech-text-center">
			<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_ADDRESS_LABEL') ?></div>
			<input type="hidden" id="address-billing" value="<?php echo $this->cart->get('billing'); ?>"/>
			<input type="hidden" id="address-shipping" value="<?php echo $this->cart->get('shipping'); ?>"/>

			<div id="address-editor">
				<div id="addresses">
					<div class="clearfix"></div>
					<ul id="address-items"></ul>
					<div id="address-modals"></div>
					<?php
					$body    = JLayoutHelper::render('com_sellacious.user.address.form');
					$options = array(
						'backdrop' => 'static',
					);
					$footer  = '<button type="button" class="ctech-btn ctech-btn-primary ctech-btn-sm btn-save-address gtag-checkout-save-address"><i class="fa fa-save"></i> ' . JText::_('COM_SELLACIOUS_PRODUCT_SAVE') . '</button>';

					echo JHtml::_('ctechBootstrap.modal', 'address-form-0', JText::_('COM_SELLACIOUS_CART_USER_ADDRESS_FORM_ADD_TITLE'), $body, $footer, $options);
					?>
					<div class="clearfix"></div>
					<div class="margin-top-10" id="address-toolbar">
						<a href="#address-form-0" role="button" data-toggle="ctech-modal"
						   class="ctech-btn ctech-btn-sm ctech-btn-default ctech-text-primary btn-add-address ctech-float-left">
							<i class="fa fa-plus"></i> <?php echo JText::_('COM_SELLACIOUS_CART_USER_ADDRESS_FORM_ADD_TITLE'); ?></a>
						<a class="ctech-btn ctech-btn-sm ctech-btn-primary ctech-rounded-circle btn-next ctech-text-white ctech-float-right gtag-checkout-address-next">
							<i class="fa fa-arrow-right"></i>
						</a>
					</div>
					<div class="ctech-clearfix"></div>
				</div>
			</div>
			<div class="ctech-clearfix"></div>
			<div id="address-viewer" class="hidden">
				<div id="address-shipping-text">
					<button type="button" class="ctech-btn ctech-btn-sm ctech-float-right ctech-btn-default btn-edit"><i
								class="fa fa-edit"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_CHANGE'); ?></button>
					<div class="address_label"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_SHIPPING_ADDRESS_LABEL'); ?></div>
					<span class="address_name address_block"></span>
					<span class="address_mobile has-mobile address_block"></span>
					<span class="address_company has-comma address_block"></span>
					<span class="address_address address_block"></span>
					<span class="address_landmark has-comma address_block"></span>
					<span class="address_district has-comma"></span>
					<span class="address_state_loc has-comma"></span>
					<span class="address_zip has-hyphen"></span>
					<span class="address_country address_block"></span>
				</div>
				<div id="address-billing-text">
					<button type="button" class="ctech-btn ctech-btn-sm ctech-float-right ctech-btn-default btn-edit"><i
								class="fa fa-edit"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_CHANGE'); ?></button>
					<div class="address_label"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_BILLING_ADDRESS_LABEL'); ?></div>
					<span class="address_name address_block"></span>
					<span class="address_mobile has-mobile address_block"></span>
					<span class="address_company has-comma address_block"></span>
					<span class="address_address address_block"></span>
					<span class="address_landmark has-comma address_block"></span>
					<span class="address_district has-comma"></span>
					<span class="address_state_loc has-comma"></span>
					<span class="address_zip has-hyphen"></span>
					<span class="address_country address_block"></span>
				</div>
			</div>
			<div class="ctech-clearfix"></div>
		</div>

		<div id="cart-aio-shippingform" class="cart-aio hidden">
			<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_SHIPPINGFORM_LABEL') ?></div>
			<div class="ctech-clearfix"></div>
			<div id="shippingform-editor"></div>
			<div id="shippingform-folded" class="hidden">
				<div id="shippingform-response"></div>
				<button type="button" class="ctech-btn ctech-btn-sm ctech-float-right ctech-btn-default btn-edit"><i
							class="fa fa-edit"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_CHANGE'); ?></button>
			</div>
			<div class="ctech-clearfix"></div>
		</div>

		<div id="cart-aio-checkoutform" class="cart-aio hidden">
			<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_CHECKOUTFORM_LABEL') ?></div>
			<div class="clearfix"></div>
			<div id="checkoutform-editor">
				<form id="checkoutform-container"></form>
				<a class="gtag-checkout-questions-next ctech-btn ctech-btn-sm ctech-btn-primary btn-next ctech-text-white ctech-float-right"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_NEXT'); ?>
					<i class="fa fa-arrow-right"></i></a>
			</div>
			<div id="checkoutform-folded" class="hidden">
				<div id="checkoutform-response">
				</div>
				<button type="button" class="ctech-btn ctech-btn-sm ctech-float-right ctech-btn-default btn-edit"><i
							class="fa fa-edit"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_CHANGE'); ?></button>
			</div>
			<div class="ctech-clearfix"></div>
		</div>

		<div id="cart-aio-summary" class="cart-aio hidden">
			<a class="ctech-btn ctech-btn-sm ctech-float-right btn-refresh ctech-btn-default margin-5">
				<i class="fa fa-sync"></i>
				<span class="refresh-btn-label"><?php echo JText::_('COM_SELLACIOUS_CART_BTN_REFRESH_CART_LABEL') ?></span>
			</a>
			<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_ORDER_SUMMARY_LABEL'); ?></div>
			<div id="summary-items"></div>
			<div id="summary-folded" class="hidden"></div>
		</div>

		<div id="cart-aio-payment" class="cart-aio hidden">
			<div class="legend"><?php echo JText::_('COM_SELLACIOUS_CART_CHECKOUT_PAYMENT_LABEL') ?></div>
			<div id="payment-forms"></div>
		</div>

	</div>
	<?php echo JHtml::_('form.token'); ?>

	<!-- We use modal in this same page, so create new instance of AIO -->
	<?php
	$options = array(
		'size'     => 'large',
		'header'   => false,
		'v-centered' => true
	);

	echo JHtml::_('ctechBootstrap.modal', 'modal-cart', '', '', '', $options);
	?>
</div>
