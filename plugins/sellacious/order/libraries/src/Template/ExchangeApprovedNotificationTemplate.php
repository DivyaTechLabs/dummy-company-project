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
use JFactory;
use JHtml;
use Joomla\Event\AbstractEvent;
use Joomla\Registry\Registry;
use JPluginHelper;
use JRoute;
use JText;
use JUri;
use PhpUnitConversion\UnitType;
use Sellacious\Access\AccessHelper;
use Sellacious\Seller;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\UOM\UnitHelper;
use Sellacious\User\User;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

class ExchangeApprovedNotificationTemplate extends AbstractNotificationTemplate
{
	/**
	 * Sellacious Helper
	 *
	 * @var   SellaciousHelper
	 *
	 * @since  2.4.0
	 */
	protected $helper;

	/**
	 * Order object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $order;

	/**
	 * Seller object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $seller;

	/**
	 * Order sellers
	 *
	 * @var   stdClass[]
	 *
	 * @since  2.4.0
	 */
	protected $sellers;

	/**
	 * Constructor
	 *
	 * Use the passed event object to extract relevant data for notification content
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->order  = $event->getArgument('order');
		$this->seller = $event->getArgument('seller');
		$this->helper = SellaciousHelper::getInstance();

		if (isset($this->order) && $this->order->get('id'))
		{
			$this->sellers = $this->helper->order->getSellers($this->order->get('id'));
		}
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'exchange_approved';
	}

	/**
	 * Get a list of recipients of given type based on the event,
	 * For guest users we can only promise of having email and/or phone
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'seller')
		{
			if ($this->seller)
			{
				return array($this->seller->seller_uid);
			}

			$recipients = array();

			foreach ($this->sellers as $seller)
			{
				$recipients[] = $seller->seller_uid;
			}

			return $recipients;
		}

		if ($type == 'self')
		{
			if ($this->order->get('customer_uid'))
			{
				return array($this->order->get('customer_uid'));
			}

			// For guest users
			$recipient        = new stdClass();
			$recipient->email = $this->order->get('customer_email');
			$recipient->name  = $this->order->get('customer_name');
			$recipient->phone = $this->order->get('customer_phone');

			return array($recipient);
		}

		return array();
	}

	/**
	 * Get a list of Test mode recipients of given type
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTestModeRecipients($type)
	{
		return TestModeHelper::getRecipients($this->order->get('customer_uid'), $type);
	}

	/**
	 * Indicate Test mode in the notification
	 *
	 * @param   string  $recipientType  The recipient type
	 * @param   bool    $html           Whether the indicator should be in html or simple text
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getTestModeIndicator($recipientType, $html = true)
	{
		if ($html)
		{
			return parent::getTestModeIndicator($recipientType, $html);
		}

		return JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_TEST_MODE_SUBJECT') . ' ';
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
		$obj = null;

		try
		{
			$parentOrder = $this->order->get('parent_order');
			$password    = substr($parentOrder->get('cart_hash'), 0, 8);

			$btAddress = $this->helper->order->getOrderAddress($this->order);
			$stAddress = $this->helper->order->getOrderAddress($this->order, 'st');

			$btHtml = $this->helper->addressPreset->getFormatHtml($btAddress, true);
			$stHtml = $this->helper->addressPreset->getFormatHtml($stAddress, true);

			$orderItem = $this->getOrderItemArray();

			$data = array(
				'order_date'                => JHtml::_('date', $this->order->get('created'), 'F d, Y h:i A T'),
				'order_number'              => $this->order->get('order_number'),
				'parent_order_url'          => JUri::root() . 'index.php?option=com_sellacious&view=order&id=' . $parentOrder->get('id') . '&secret=' . $password,
				'parent_order_number'       => $parentOrder->get('order_number'),
				'parent_order_password'     => $password,
				'customer_name'             => $this->order->get('customer_name'),
				'customer_email'            => $this->order->get('customer_email'),
				'bt_full_address'           => $btHtml,
				'billing_name'              => $this->order->get('bt_name'),
				'billing_address'           => $this->order->get('bt_address'),
				'billing_district'          => $this->order->get('bt_district'),
				'billing_landmark'          => $this->order->get('bt_landmark'),
				'billing_state'             => $this->order->get('bt_state'),
				'billing_zip'               => $this->order->get('bt_zip'),
				'billing_country'           => $this->order->get('bt_country'),
				'bt_company'                => $this->order->get('bt_company'),
				'bt_po_number'              => $this->order->get('bt_po_number'),
				'billing_mobile'            => $this->order->get('bt_mobile'),
				'bt_address_type'           => $this->order->get('bt_residential') ? 'Residential' : 'Office',
				'bt_residential'            => $this->order->get('bt_residential') ? 'Yes' : 'No',
				'shipping_name'             => $this->order->get('st_name'),
				'st_full_address'           => $stHtml,
				'shipping_address'          => $this->order->get('st_address'),
				'shipping_district'         => $this->order->get('st_district'),
				'shipping_landmark'         => $this->order->get('st_landmark'),
				'shipping_state'            => $this->order->get('st_state'),
				'shipping_zip'              => $this->order->get('st_zip'),
				'shipping_country'          => $this->order->get('st_country'),
				'st_company'                => $this->order->get('st_company'),
				'st_po_number'              => $this->order->get('st_po_number'),
				'shipping_mobile'           => $this->order->get('st_mobile'),
				'st_address_type'           => $this->order->get('st_residential') ? 'Residential' : 'Office',
				'st_residential'            => $this->order->get('st_residential') ? 'Yes' : 'No',
				'grand_total'               => $this->helper->currency->display($this->order->get('grand_total'), $this->order->get('currency'), null),
				'status_old'                => $this->order->get('status_old'),
				'status_old_notes'          => $this->order->get('status_old_notes'),
				'status_old_customer_notes' => $this->order->get('status_old_customer_notes'),
				'status_new'                => $this->order->get('status_new'),
				'status_new_notes'          => $this->order->get('status_new_notes'),
				'status_new_customer_notes' => $this->order->get('status_new_customer_notes'),
			);

			// Status log
			$data['status_log_begin'] = $this->getStatusLog();
			$data['status_log_end']   = '';

			$data = array_merge($data, $orderItem);

			$obj = (object) $data;
		}
		catch (Exception $e)
		{
			\JLog::add($e->getMessage(), \JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Get Status log array with shortcode replacements
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getStatusLog()
	{
		$orderId   = $this->order->get('id');
		$itemUid   = $this->order->get('item_uid');
		$orderItem = (object) $this->getOrderItemArray();

		$statusTypes = (array) $this->getParam('log_status_types', array());
		$statusLog   = $this->helper->order->getStatusLog($orderId, $itemUid, null, $statusTypes);
		$values      = array();

		foreach ($statusLog as $status)
		{
			$log       = array();
			$user      = JFactory::getUser($status->created_by);
			$name      = $user->get('name', 'N/A');
			$userType  = '';

			if (AccessHelper::allow('app.manage', null, $status->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_ADMIN');
			}
			elseif ($this->helper->manufacturer->getCategory($status->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_MANUFACTURER');
			}
			elseif ($this->helper->staff->getCategory($status->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_STAFF');
			}
			elseif ($this->helper->seller->getCategory($status->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_SELLER');
			}
			elseif ($status->created_by == $this->order->get('customer_uid'))
			{
				if (!$this->order->get('customer_uid'))
				{
					$name = $this->order->get('customer_name');
				}

				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER');
			}
			else
			{
				$userType = JText::sprintf('COM_SELLACIOUS_ORDER_USERTYPE_UNKNOWN', $user->get('name', 'N/A'));
			}

			$log['status_log_date']           = JHtml::_('date', $status->created, 'F d, Y h:i A T');
			$log['status_log_status']         = htmlspecialchars($status->s_title);
			$log['status_log_details']        = $this->buildHtml($status->shipment, 'status_details');
			$log['status_log_customer_notes'] = htmlspecialchars($status->customer_notes);
			$log['status_log_notes']          = htmlspecialchars($status->notes);
			$log['status_log_user']           = $name . '(' . $userType . ')';

			$values[] = $log;
		}

		return $values;
	}

	/**
	 * Method to get order item array with shortcode replacements
	 *
	 * @return  array
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function getOrderItemArray()
	{
		$orderId    = $this->order->get('id');
		$item       = $this->getOrderItem();
		$currency   = $this->order->get('currency');
		$base       = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$dispatcher = $this->helper->core->loadPlugins();

		$images = $this->helper->product->getImages($item->product_id, $item->variant_id);

		$seller     = new Seller($item->seller_uid);
		$sellerProp = $seller->getAttributes();

		if ($item->shipping_amount > 0)
		{
			$shipping = $this->helper->currency->display($item->shipping_amount, $currency, null);
		}
		else
		{
			$shipping = JText::_('COM_SELLACIOUS_ORDER_SHIPPING_COST_FREE');
		}

		$status = $this->helper->order->getStatus($item->order_id, $item->item_uid);

		// If Item status is available
		if ($status->id)
		{
			$log = $this->helper->order->getStatusLog($orderId, $item->item_uid);
		}
		else
		{
			// If seller wise status is available
			$log = $this->helper->order->getStatusLog($orderId, null, $item->seller_uid);
		}

		$status_old                = 'NA';
		$status_new                = 'NA';
		$status_old_notes          = '';
		$status_old_customer_notes = '';

		if (count($log) == 1)
		{
			$status_new                = $log[0]->s_title;
			$status_new_notes          = $log[0]->notes;
			$status_new_customer_notes = $log[0]->customer_notes;
		}
		elseif (count($log) >= 2)
		{
			$status_old                = $log[1]->s_title;
			$status_old_notes          = $log[1]->notes;
			$status_old_customer_notes = $log[1]->customer_notes;
			$status_new                = $log[0]->s_title;
			$status_new_notes          = $log[0]->notes;
			$status_new_customer_notes = $log[0]->customer_notes;
		}

		$record = $log[0];

		if ($record->created_by == $this->order->get('customer_uid'))
		{
			$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER');
			$status_creator      = $this->order->get('customer_name');
		}
		elseif ($record->created_by == $item->seller_uid)
		{
			$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_SELLER');
			$status_creator      = $item->seller_company ?: $item->seller_name;
		}
		else
		{
			$user = User::getInstance($record->created_by);

			if ($user->authorise('app.admin'))
			{
				$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_ADMIN');
			}
			elseif ($user->authorise('app.manage'))
			{
				$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_MANAGER');
			}
			else
			{
				$status_creator_role = JText::sprintf('COM_SELLACIOUS_ORDER_USERTYPE_UNKNOWN', $user->getUser()->get('name', 'N/A'));
			}

			$status_creator = $user->getUser()->get('name', 'N/A');
		}

		$params = new Registry($item->params);

		$productImage = reset($images);
		$validUrl     = $this->helper->core->isValidUrl($productImage);

		$total_weight = null;

		if ($dimension = $item->dimension)
		{
			$wt = UnitHelper::parse($dimension->weight, UnitType::MASS);

			if ($wt)
			{
				$wt->setValue($wt->getValue() * $item->quantity);

				$total_weight = $wt->format();
			}
		}

		$product = array(
			'product_title'                     => $item->product_title . ($item->variant_title ? ' - ' . $item->variant_title : ''),
			'product_sku'                       => $item->local_sku . ($item->variant_sku ? ' - ' . $item->variant_sku : ''),
			'product_quantity'                  => $item->quantity,
			'product_quantity_title'            => $params->get('quantity_title', JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY')),
			'product_seller'                    => $item->seller_company ?: $item->seller_name,
			'product_seller_name'               => $item->seller_name ?: null,
			'product_seller_username'           => $sellerProp['username'] ?: null,
			'product_seller_email'              => $item->seller_email ?: null,
			'product_seller_store'              => $sellerProp['store'] ?: null,
			'product_seller_company'            => $item->seller_company ?: null,
			'product_seller_code'               => $item->seller_code ?: null,
			'product_seller_contact'            => $sellerProp['mobile'] ?: null,
			'product_seller_address'            => $sellerProp['store_address'] ?: null,
			'product_listing_type'              => $item->product_listing_type,
			'product_price'                     => $this->helper->currency->display($item->basic_price, $currency, null),
			'product_price_total'               => $this->helper->currency->display($item->basic_price * $item->quantity, $currency, null),
			'product_tax'                       => $this->helper->currency->display($item->tax_amount, $currency, null),
			'product_discount'                  => $this->helper->currency->display($item->discount_amount, $currency, null),
			'product_sales_price'               => $this->helper->currency->display($item->sales_price, $currency, null),
			'product_subtotal'                  => $this->helper->currency->display($item->sub_total, $currency, null),
			'product_shipping'                  => $shipping,
			'product_sum_weight'                => $total_weight,
			'product_image'                     => $validUrl ? $productImage : $base . $productImage,
			'product_url'                       => JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $item->item_uid),
			'product_seller_uid'                => $item->seller_uid,
			'product_status_old'                => $status_old,
			'product_status_old_notes'          => $status_old_notes,
			'product_status_old_customer_notes' => $status_old_customer_notes,
			'product_status_new'                => $status_new,
			'product_status_new_notes'          => $status_new_notes,
			'product_status_new_customer_notes' => $status_new_customer_notes,
			'product_status_creator'            => $status_creator,
			'product_status_creator_role'       => $status_creator_role,
			'product_status_created_date'       => JHtml::_('date', $record->created, 'F d, Y h:i A T'),
		);

		$specs = (array) $item->specifications;

		foreach ($specs as $alias => $fieldValue)
		{
			$product['f-' . $alias] = $fieldValue;
		}

		$dispatcher->trigger('onLoadTemplateValues', array($this, 'com_sellacious.order.item', $item, &$product));

		return $product;
	}

	/**
	 * Method to get order item to be exchanged
	 *
	 * @return  stdClass
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function getOrderItem()
	{
		$orderId = $this->order->get('id');
		$itemUid = $this->order->get('item_uid');
		$items   = $this->helper->order->getOrderItems($orderId, null, array(), 'item_uid');

		return $items ? ($itemUid ? $items[$itemUid] : reset($items)) : null;
	}

	/**
	 * Build render-able layout from form field data array
	 *
	 * @param   array   $displayData
	 * @param   string  $layout
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function buildHtml($displayData, $layout)
	{
		ob_start();

		/**
		 * Variables available to the layout
		 *
		 * @var  $this
		 * @var  $layoutPath
		 * @var  $displayData
		 */
		include JPluginHelper::getLayoutPath('sellacious', 'order', $layout);

		return ob_get_clean();
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		$this->addVariable(new TemplateVariable('order_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ORDER_DATE'), ''));
		$this->addVariable(new TemplateVariable('order_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ORDER_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('parent_order_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_EXCHANGE_PARENT_ORDER_URL'), ''));
		$this->addVariable(new TemplateVariable('parent_order_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_EXCHANGE_PARENT_ORDER_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('parent_order_password', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_EXCHANGE_ORDER_PASSWORD'), ''));
		$this->addVariable(new TemplateVariable('customer_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CUSTOMER_NAME'), ''));
		$this->addVariable(new TemplateVariable('customer_email', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CUSTOMER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('bt_full_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_FULL_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('billing_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_NAME'), ''));
		$this->addVariable(new TemplateVariable('billing_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('billing_district', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_DISTRICT'), ''));
		$this->addVariable(new TemplateVariable('billing_landmark', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_LANDMARK'), ''));
		$this->addVariable(new TemplateVariable('billing_state', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_STATE'), ''));
		$this->addVariable(new TemplateVariable('billing_zip', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_ZIP'), ''));
		$this->addVariable(new TemplateVariable('billing_country', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_COUNTRY'), ''));
		$this->addVariable(new TemplateVariable('bt_company', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BT_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('bt_po_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BT_PO_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('billing_mobile', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BILLING_MOBILE'), ''));
		$this->addVariable(new TemplateVariable('bt_address_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BT_ADDRESS_TYPE'), ''));
		$this->addVariable(new TemplateVariable('bt_residential', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_BT_RESIDENTIAL'), ''));
		$this->addVariable(new TemplateVariable('st_full_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_FULL_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('shipping_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_NAME'), ''));
		$this->addVariable(new TemplateVariable('shipping_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('shipping_district', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_DISTRICT'), ''));
		$this->addVariable(new TemplateVariable('shipping_landmark', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_LANDMARK'), ''));
		$this->addVariable(new TemplateVariable('shipping_state', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_STATE'), ''));
		$this->addVariable(new TemplateVariable('shipping_zip', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_ZIP'), ''));
		$this->addVariable(new TemplateVariable('shipping_country', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_COUNTRY'), ''));
		$this->addVariable(new TemplateVariable('st_company', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ST_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('st_po_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ST_PO_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('shipping_mobile', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_MOBILE'), ''));
		$this->addVariable(new TemplateVariable('st_address_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ST_ADDRESS_TYPE'), ''));
		$this->addVariable(new TemplateVariable('st_residential', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ST_RESIDENTIAL'), ''));
		$this->addVariable(new TemplateVariable('grand_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_GRAND_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('status_old_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_old_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_new', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_NEW'), ''));
		$this->addVariable(new TemplateVariable('product_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_TITLE'), ''));
		$this->addVariable(new TemplateVariable('product_sku', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SKU'), ''));
		$this->addVariable(new TemplateVariable('product_quantity', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_QUANTITY'), ''));
		$this->addVariable(new TemplateVariable('product_quantity_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_QUANTITY_TITLE'), ''));
		$this->addVariable(new TemplateVariable('product_seller', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER'), ''));
		$this->addVariable(new TemplateVariable('product_seller_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('product_seller_username', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_USERNAME'), ''));
		$this->addVariable(new TemplateVariable('product_seller_email', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('product_seller_store', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_STORE'), ''));
		$this->addVariable(new TemplateVariable('product_seller_company', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('product_seller_code', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_CODE'), ''));
		$this->addVariable(new TemplateVariable('product_seller_contact', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_CONTACT'), ''));
		$this->addVariable(new TemplateVariable('product_seller_address', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SELLER_ADDRESS'), ''));
		$this->addVariable(new TemplateVariable('product_listing_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_LISTING_TYPE'), ''));
		$this->addVariable(new TemplateVariable('product_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_PRICE'), ''));
		$this->addVariable(new TemplateVariable('product_price_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_PRICE_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('product_tax', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_TAX'), ''));
		$this->addVariable(new TemplateVariable('product_discount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_DISCOUNT'), ''));
		$this->addVariable(new TemplateVariable('product_sales_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SALES_PRICE'), ''));
		$this->addVariable(new TemplateVariable('product_subtotal', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SUBTOTAL'), ''));
		$this->addVariable(new TemplateVariable('product_shipping', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SHIPPING'), ''));
		$this->addVariable(new TemplateVariable('product_sum_weight', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SUM_WEIGHT'), ''));
		$this->addVariable(new TemplateVariable('product_image', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_IMAGE'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('product_status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('product_status_old_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_status_old_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_status_new', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_NEW'), ''));
		$this->addVariable(new TemplateVariable('product_status_creator', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_CREATOR'), ''));
		$this->addVariable(new TemplateVariable('product_status_creator_role', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_CREATOR_ROLE'), ''));
		$this->addVariable(new TemplateVariable('product_status_created_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_CREATED_DATE'), ''));

		// Add product attribute fields as shortcodes
		$fields = $this->helper->field->getFields('product', true);

		foreach ($fields as $field)
		{
			$this->addVariable(new TemplateVariable('f-' . $field->alias, $field->title, ''));
		}

		// Status log shortcodes
		$this->addVariable(new StatusLogVariable('status_log_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('status_log_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_DATE'), ''));
		$this->addVariable(new TemplateVariable('status_log_status', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_STATUS'), ''));
		$this->addVariable(new TemplateVariable('status_log_details', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_DETAILS'), ''));
		$this->addVariable(new TemplateVariable('status_log_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_log_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_log_user', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_USER'), ''));
		$this->addVariable(new TemplateVariable('status_log_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_END'), ''));

		parent::loadVariables();
	}
}
