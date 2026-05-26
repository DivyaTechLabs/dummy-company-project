<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no access
use JText;
use stdClass;

defined('_JEXEC') or die;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class CancellationRequestNotificationTemplate extends OrderNotificationTemplate
{
	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'cancellation_requested';
	}

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$object     = parent::loadObject();
		$sellerUid  = $this->seller ? $this->seller->seller_uid : null;
		$itemUid    = $this->order->get('item_uid');
		$orderItems = $this->getOrderItemsArray($sellerUid);

		$rmaRequest = $this->helper->rmaRequest->getItem(array(
			'order_id' => $this->order->get('id'),
			'item_uid' => $itemUid,
			'context'  => 'order.item.cancellation',
		));
		$formValues = $this->helper->field->getValue('rma_requests', $rmaRequest->id);
		$formValues = $this->helper->field->buildData($formValues);

		$object->cancellation_form_data = $this->buildHtml($formValues, 'rma_form');

		if ($itemUid && isset($orderItems[$itemUid]))
		{
			$cancellationItem = $orderItems[$itemUid];

			foreach ($cancellationItem as $key => $value)
			{
				$variable          = 'cancellation_' . $key;
				$object->$variable = $value;
			}
		}

		return $object;
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		$this->addVariable(new TemplateVariable('cancellation_form_data', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_FORM_DATA'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_TITLE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_sku', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SKU'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_quantity', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_QUANTITY'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_quantity_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_QUANTITY_TITLE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_username', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_USERNAME'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_email', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_store', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_STORE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_company', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_code', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_CODE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_contact', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_CONTACT'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_seller_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SELLER_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_listing_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_LISTING_TYPE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_PRICE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_tax', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_TAX'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_discount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_DISCOUNT'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_sales_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SALES_PRICE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_subtotal', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SUBTOTAL'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_shipping', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SHIPPING'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_sum_weight', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_SUM_WEIGHT'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_image', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_IMAGE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_old_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_old_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_new', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_NEW'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_new_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_NEW_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_new_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_NEW_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_creator', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_CREATOR'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_creator_role', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_CREATOR_ROLE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_product_status_created_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_PRODUCTS_PRODUCT_STATUS_CREATED_DATE'), ''));

		// Add product attribute fields as shortcodes
		$fields = $this->helper->field->getFields('product', true);

		foreach ($fields as $field)
		{
			$this->addVariable(new TemplateVariable('cancellation_product_f-' . $field->alias, $field->title, ''));
		}

		parent::loadVariables();
	}
}
