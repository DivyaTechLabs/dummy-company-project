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
defined('_JEXEC') or die;

use Exception;
use JText;
use Sellacious\Media\Attachment;
use Sellacious\Order\InvoiceHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class OrderShippedNotificationTemplate extends OrderNotificationTemplate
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
		return 'order_shipped';
	}

	/**
	 * Load the data for template variables
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$object     = parent::loadObject();
		$sellerUid  = $this->seller ? $this->seller->seller_uid : null;
		$itemUid    = $this->order->get('item_uid');
		$orderItems = $this->getOrderItemsArray($sellerUid);
		$firstKey   = array_key_first($orderItems);

		if ($itemUid && isset($orderItems[$firstKey]))
		{
			$shippedItem = $orderItems[$firstKey];

			foreach ($shippedItem as $key => $value)
			{
				$variable          = 'shipped_' . $key;
				$object->$variable = $value;
			}

			// Shipment tracking data
			$orderId = $this->order->get('id');
			$status  = $this->helper->order->getStatus($orderId, $itemUid);

			// If Item status is available
			if ($status->id)
			{
				$log = $this->helper->order->getStatusLog($orderId, $itemUid);
			}
			else
			{
				// If seller wise status is available
				$log = $this->helper->order->getStatusLog($orderId, null, $sellerUid);
			}

			$shippedStatus = reset($log);

			if (isset($shippedStatus) && $shippedStatus->shipment)
			{
				$shipmentData = (array) $shippedStatus->shipment;

				foreach ($shipmentData as $field => $fieldValue)
				{
					$key          = 'shipment_' . str_replace('-', '_', $field);
					$object->$key = $fieldValue->html ?: $fieldValue->value;
				}
			}
			else
			{
				// Order URL will be Shipment tracking URL if its is not available
				$object->shipment_tracking_url = $object->order_url;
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
		$this->addVariable(new TemplateVariable('shipped_product_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_TITLE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_sku', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SKU'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_quantity', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_QUANTITY'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_quantity_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_QUANTITY_TITLE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_username', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_USERNAME'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_email', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_store', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_STORE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_company', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_code', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_CODE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_contact', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_CONTACT'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_seller_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SELLER_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_listing_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_LISTING_TYPE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_PRICE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_tax', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_TAX'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_discount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_DISCOUNT'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_sales_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SALES_PRICE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_subtotal', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SUBTOTAL'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_shipping', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SHIPPING'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_sum_weight', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_SUM_WEIGHT'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_image', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_IMAGE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_old_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_old_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_new', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_NEW'), ''));$this->addVariable(new TemplateVariable('shipped_product_status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_new_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_new_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_creator', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_CREATOR'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_creator_role', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_CREATOR_ROLE'), ''));
		$this->addVariable(new TemplateVariable('shipped_product_status_created_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPED_PRODUCTS_PRODUCT_STATUS_CREATED_DATE'), ''));

		// Shortcodes for Order shipped status form fields
		$shipFields = $this->helper->field->getFields('ordershipped', true);

		foreach ($shipFields as $shipField)
		{
			$name = str_replace('-', '_', $shipField->alias);
			$this->addVariable(new TemplateVariable('shipment_' . $name, $shipField->description ?: $shipField->title, ''));
		}

		// Add product attribute fields as shortcodes
		$fields = $this->helper->field->getFields('product', true);

		foreach ($fields as $field)
		{
			$this->addVariable(new TemplateVariable('shipped_product_f-' . $field->alias, $field->title, ''));
		}

		parent::loadVariables();
	}
}
