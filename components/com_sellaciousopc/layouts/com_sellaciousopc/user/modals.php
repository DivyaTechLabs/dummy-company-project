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

/** @var stdClass[] $displayData */
foreach ($displayData as $i => $address)
{
	$body    = JLayoutHelper::render('com_sellaciousopc.user.address.form', $address);
	$footer  = '<button type="button" class="ctech-btn ctech-btn-primary btn-save-address"><i class="fa fa-save"></i> ' . JText::_('COM_SELLACIOUSOPC_PRODUCT_UPDATE') . '</button>';
	$options = array(
		'backdrop' => 'static',
		'scrollable' => true
	);

	echo JHtml::_('ctechBootstrap.modal', 'address-form-' . (int) $address->id, JText::_('COM_SELLACIOUSOPC_CART_USER_ADDRESS_FORM_EDIT_TITLE'), $body, $footer, $options);
}
