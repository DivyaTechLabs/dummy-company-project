<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Template;

// No access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JFile;
use JHtml;
use Joomla\Event\AbstractEvent;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JPluginHelper;
use JRoute;
use JText;
use JUri;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Attachment;
use Sellacious\Order\InvoiceHelper;
use Sellacious\Seller;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\UOM\UnitHelper;
use Sellacious\User\User;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;
use PhpUnitConversion\Unit\Mass;
use PhpUnitConversion\UnitType;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class OrderNotificationTemplate extends AbstractNotificationTemplate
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
	 * @var   Registry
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
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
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
			$recipient        = new stdClass;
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
	 * Add Invoice as attachment
	 *
	 * @param   string  $type  The recipient type so that we have the flexibility to
	 *                         support different attachment for different recipient type on same event
	 *
	 * @return  Attachment[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getAttachments($type = null)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		$attachments           = parent::getAttachments($type);
		$sellerSeparateInvoice = $config->get('seller_separate_invoice', 0);
		$sellerUid             = $this->seller ? $this->seller->seller_uid : null;

		if ($this->order)
		{
			if (!$sellerUid && $sellerSeparateInvoice == 1)
			{
				$filters = array(
					'list.select' => 'a.seller_uid, a.seller_name, a.seller_company, a.seller_email',
					'list.from'   => '#__sellacious_order_items',
					'order_id'    => $this->order->get('id'),
					'list.group'  => 'a.seller_uid'
				);

				$itemUids = $this->order->get('item_uid');

				if (!is_null($itemUids))
				{
					$itemUids                = is_array($itemUids) ? $itemUids : array($itemUids);
					$filters['list.where'][] = 'a.item_uid IN ("' . implode('","', $itemUids) . '")';
				}

				if (!is_null($sellerUid))
				{
					$filters['list.where'][] = 'a.seller_uid = ' . $sellerUid;
				}

				$sellers = $this->helper->order->loadObjectList($filters);

				foreach ($sellers as $seller)
				{
					if ($files = $this->getInvoiceAttachments($seller->seller_uid, $type))
					{
						$attachments[] = $files;
					}
				}
			}
			elseif ($files = $this->getInvoiceAttachments($sellerUid, $type))
			{
				$attachments[] = $files;
			}
		}

		return array_reduce($attachments, 'array_merge', array());
	}

	/**
	 * Method to get invoice as attachment
	 *
	 * @param   int     $sellerUid  Seller user id
	 * @param   string  $type       The recipient type
	 *
	 * @return  Attachment[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getInvoiceAttachments($sellerUid = null, $type = null)
	{
		$itemUids    = $this->order->get('item_uid');
		$files       = InvoiceHelper::getFiles($this->order, $sellerUid, $itemUids, $type);
		$attachments = array();

		foreach ($files as $file)
		{
			$path     = InvoiceHelper::INVOICE_PATH_RELATIVE . '/' . $file;
			$filePath = InvoiceHelper::INVOICE_PATH . '/' . $file;

			if (JFile::exists($filePath))
			{
				$attachments[] = new Attachment($path, $file);
			}
		}

		return $attachments;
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
			$password = substr($this->order->get('cart_hash'), 0, 8);

			$orderParams      = new Registry($this->order->get('params'));
			$cartWiseShipping = $this->order->get('shipping_rule_id') > 0 || $this->order->get('shipping_rule', '');
			$checkoutForms    = $this->order->get('checkout_forms');

			$client      = $this->helper->client->getItem(['user_id' => (int) $this->order->get('customer_uid')]);
			$payment     = $this->order->get('payment');
			$paymentData = $this->helper->payment->getUserData($payment);

			$btAddress = $this->helper->order->getOrderAddress($this->order);
			$stAddress = $this->helper->order->getOrderAddress($this->order, 'st');

			$btHtml = $this->helper->addressPreset->getFormatHtml($btAddress, true);
			$stHtml = $this->helper->addressPreset->getFormatHtml($stAddress, true);

			$sellerUid  = $this->seller ? $this->seller->seller_uid : null;
			$orderItems = $this->getOrderItemsArray($sellerUid);

			$zeroShippingText       = '';
			$zeroShippingMethodText = '';
			$shipNotes              = '';
			$shipDescription        = '';

			if ($cartWiseShipping)
			{
				$zeroShippingText       = $orderParams->get('shipping_config.zero_shipping_text', '');
				$zeroShippingMethodText = $orderParams->get('shipping_config.zero_shipping_method_text', '');
				$shipNotes              = $orderParams->get('shipping_config.notes', '');
				$shipDescription        = $orderParams->get('shipping_config.description', '');
			}

			$totalShipping         = 0;
			$productTaxes          = 0;
			$productsTotal         = 0;
			$productsBasicTotal    = 0;
			$isShippingProductWise = false;
			$charge                = false;
			$sellerShippingCharges = ArrayHelper::fromObject($this->order->get('seller_shipping_rules'));
			$hasSellerShipping     = count($sellerShippingCharges) > 0;

			foreach ($orderItems as $item)
			{
				$chargeFilter = array(
					'list.from'  => '#__sellacious_payment_charges',
					'payment_id' => $payment->id,
					'context'    => 'product',
					'context_id' => $item['product_code']
				);
				$charge       = $this->helper->payment->loadObject($chargeFilter);

				if ($charge)
				{
					$totalShipping += (float) $charge->shipping;
					$productTaxes  += (float) $charge->tax_amount;
					$productsTotal += (float) $charge->total;
				}
				else
				{
					$productTaxes  += (float) $item['product_tax_amount'] * (int) $item['product_quantity'];
					$productsTotal += (float) $item['subtotal_with_shipping'];

					if ($hasSellerShipping)
					{
						$productSelectShip = $orderParams->get('product_select_shipping', 0);

						if ($productSelectShip)
						{
							$sellerItemShipping = $sellerShippingCharges[$item['product_seller_uid']][$item['product_code']]['total'];
							$totalShipping      += $sellerItemShipping;
						}
					}
					elseif (!$cartWiseShipping)
					{
						$isShippingProductWise = true;
						$totalShipping         += (float) $item['shipping_subtotal'];
					}
				}

				$productsBasicTotal += (float) $item['product_price_amount'] * (int) $item['product_quantity'];
			}

			if (!$charge)
			{
				if (!$isShippingProductWise && !$hasSellerShipping)
				{
					$totalShipping = $this->order->get('product_shipping_subtotal');
				}

				if ($isShippingProductWise)
				{
					$productsTotal += $this->order->get('cart_taxes') - $this->order->get('cart_discounts');
				}
				else
				{
					$productsTotal += $this->order->get('cart_taxes') + $totalShipping - $this->order->get('cart_discounts');
				}
			}

			$cartShipping = $this->helper->currency->display($totalShipping, $this->order->get('currency'), null, null, 2);
			$cartShipping = $totalShipping < CURRENCY_PRECISION && $zeroShippingText ? $zeroShippingText : $cartShipping;
			$cartShipping .= $shipNotes ? '<span style="color:red;">*</span>' : '';
			$commission   = $this->helper->order->getGlobalCommission($orderItems);
			$orderUrl     = JUri::root() . 'index.php?option=com_sellacious&view=order&id=' . $this->order->get('id') . '&secret=' . $password;

			$data = array(
				'order_url'                               => $orderUrl,
				'order_date'                              => JHtml::_('date', $this->order->get('created'), 'F d, Y h:i A T'),
				'order_number'                            => $this->order->get('order_number'),
				'customer_name'                           => $this->order->get('customer_name'),
				'customer_email'                          => $this->order->get('customer_email'),
				'customer_account_number'                 => $client->account_number,
				'bt_full_address'                         => $btHtml,
				'billing_name'                            => $this->order->get('bt_name'),
				'billing_address'                         => $this->order->get('bt_address'),
				'billing_district'                        => $this->order->get('bt_district'),
				'billing_landmark'                        => $this->order->get('bt_landmark'),
				'billing_state'                           => $this->order->get('bt_state'),
				'billing_zip'                             => $this->order->get('bt_zip'),
				'billing_country'                         => $this->order->get('bt_country'),
				'bt_company'                              => $this->order->get('bt_company'),
				'bt_po_number'                            => $this->order->get('bt_po_number'),
				'billing_mobile'                          => $this->order->get('bt_mobile'),
				'bt_address_type'                         => $this->order->get('bt_residential') ? 'Residential' : 'Office',
				'bt_residential'                          => $this->order->get('bt_residential') ? 'Yes' : 'No',
				'shipping_name'                           => $this->order->get('st_name'),
				'st_full_address'                         => $stHtml,
				'shipping_address'                        => $this->order->get('st_address'),
				'shipping_district'                       => $this->order->get('st_district'),
				'shipping_landmark'                       => $this->order->get('st_landmark'),
				'shipping_state'                          => $this->order->get('st_state'),
				'shipping_zip'                            => $this->order->get('st_zip'),
				'shipping_country'                        => $this->order->get('st_country'),
				'st_company'                              => $this->order->get('st_company'),
				'st_po_number'                            => $this->order->get('st_po_number'),
				'shipping_mobile'                         => $this->order->get('st_mobile'),
				'st_address_type'                         => $this->order->get('st_residential') ? 'Residential' : 'Office',
				'st_residential'                          => $this->order->get('st_residential') ? 'Yes' : 'No',
				'cart_subtotal'                           => $this->helper->currency->display($this->order->get('product_subtotal'), $this->order->get('currency'), null, null, 2),
				'cart_total'                              => $this->helper->currency->display($this->order->get('cart_total'), $this->order->get('currency'), null, null, 2),
				'cart_taxes'                              => $this->helper->currency->display($this->order->get('cart_taxes'), $this->order->get('currency'), null, null, 2),
				'cart_discounts'                          => $this->helper->currency->display($this->order->get('cart_discounts'), $this->order->get('currency'), null, null, 2),
				'commission'                              => $this->helper->currency->display($commission, $this->order->get('currency'), null, null, 2),
				'grand_total'                             => $this->helper->currency->display($this->order->get('grand_total'), $this->order->get('currency'), null, null, 2),
				'grand_total_without_commission'          => $this->helper->currency->display($this->order->get('grand_total') - $commission, $this->order->get('currency'), null, null, 2),
				'cart_shipping'                           => $cartShipping,
				'cart_shipping_notes'                     => $shipNotes,
				'cart_shipping_description'               => $shipDescription,
				'products_subtotal'                       => $this->helper->currency->display($productsTotal, $this->order->get('currency'), null, null, 2),
				'product_taxes'                           => $this->helper->currency->display($productTaxes, $this->order->get('currency'), null, null, 2),
				'product_taxes_amount'                    => $productTaxes,
				'products_basic_total'                    => $this->helper->currency->display($productsBasicTotal, $this->order->get('currency'), null, null, 2),
				'products_basic_total_without_commission' => $this->helper->currency->display($productsBasicTotal - $commission, $this->order->get('currency'), null, null, 2),
				'coupon_title'                            => $this->order->get('coupon.coupon_title'),
				'coupon_code'                             => $this->order->get('coupon.code'),
				'coupon_value'                            => $this->helper->currency->display($this->order->get('coupon.amount'), $this->order->get('currency'), null, null, 2),
				'shipping_rule'                           => $totalShipping > 0 ? $this->order->get('shipping_rule') : $zeroShippingMethodText,
				'shipping_service'                        => $this->order->get('shipping_service'),
				'status_old'                              => $this->order->get('status_old'),
				'status_old_notes'                        => $this->order->get('status_old_notes'),
				'status_old_customer_notes'               => $this->order->get('status_old_customer_notes'),
				'status_new'                              => $this->order->get('status_new'),
				'status_new_notes'                        => $this->order->get('status_new_notes'),
				'status_new_customer_notes'               => $this->order->get('status_new_customer_notes'),
				'order_password'                          => $password,
				'checkout_form'                           => $this->buildHtml($checkoutForms, 'checkout_form'),
				'payment_method'                          => $this->order->get('payment.method_name', 'NA'),
				'payment_sandbox'                         => $this->order->get('payment.test_mode') ? 'TEST MODE' : '',
				'payment_fee'                             => $this->helper->currency->display($this->order->get('payment.fee_amount'), $this->order->get('payment.currency', $this->order->get('currency')), null, null, 2),
				'payment_amount'                          => $this->helper->currency->display($this->order->get('payment.amount_payable'), $this->order->get('payment.currency', $this->order->get('currency')), null, null, 2),
				'payment_response'                        => $this->order->get('payment.response_message'),
				'payment_form_data'                       => $this->buildHtml($paymentData, 'payment_form'),
				'seller_company'                          => $this->seller ? ($this->seller->seller_company ?: $this->seller->seller_name) : null,
			);

			$this->processShippingData($data);

			$data['grid_begin'] = $orderItems;
			$data['grid_end']   = '';

			// Order amount total seller wise
			$this->processSellerTotals($data);

			// Sellerwise Total weight
			$this->processSellerwiseWeight($data);

			// Checkout form data
			$this->processCheckoutData($data, $checkoutForms);

			// Status log
			$data['status_log_begin'] = $this->getStatusLog();
			$data['status_log_end']   = '';

			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onLoadTemplateValues', array($this, 'com_sellacious.order', $this->order->toObject(), &$data));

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
		$orderId     = $this->order->get('id');
		$itemUid     = $this->order->get('item_uid');
		$sellerUid   = $this->seller ? $this->seller->seller_uid : null;
		$statusTypes = (array) $this->getParam('log_status_types', array());
		$status      = $this->helper->order->getStatus($orderId, $itemUid);
		$values      = array();

		// If Item status is available
		if ($status->id)
		{
			$statusLog = $this->helper->order->getStatusLog($orderId, $itemUid, null, $statusTypes);
		}
		else
		{
			// If seller wise status is available
			$statusLog = $this->helper->order->getStatusLog($orderId, null, $sellerUid, $statusTypes);
		}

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
	 * Method to add replacement for checkout form data
	 *
	 * @param   array  $data
	 * @param   array  $checkoutFormData
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processCheckoutData(&$data, $checkoutFormData)
	{
		$displayData = array();

		if (is_array($checkoutFormData))
		{
			foreach ($checkoutFormData as $item)
			{
				if (is_object($item) && isset($item->label) && isset($item->html))
				{
					$displayData[] = array(
						'checkout_form_label' => $item->label,
						'checkout_form_value' => $item->html,
					);
				}
			}
		}

		$data['checkout_form_grid_begin'] = $displayData;
		$data['checkout_form_grid_end']   = '';
	}

	/**
	 * Method to add replacement for sellerwise total weight
	 *
	 * @param   array  $data
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processSellerwiseWeight(&$data)
	{
		$sellerUid  = $this->seller ? $this->seller->seller_uid : null;
		$weights    = array();
		$units      = array();
		$sellers    = $this->sellers;

		foreach ($this->getOrderItems($sellerUid) as $item)
		{
			if ($dimension = $item->dimension)
			{
				$obj   = UnitHelper::parse($dimension->weight, UnitType::MASS);
				$value = $obj->to(Mass::BASE_UNIT)->getValue();

				if ($value)
				{
					if (!isset($weights[$item->seller_uid]))
					{
						$weights[$item->seller_uid] = $value * $item->quantity;
					}
					else
					{
						$weights[$item->seller_uid] += $value * $item->quantity;
					}

					if (!isset($units[$item->seller_uid]))
					{
						$units[$item->seller_uid] = get_class($obj);
					}
				}
			}
		}

		if ($sellerUid)
		{
			if (!empty($weights[$sellerUid]))
			{
				$class = $units[$sellerUid];
				$obj   = new $class($weights[$sellerUid], true);

				$data['seller_total_weight'] = $obj->format();
			}
			else
			{
				$data['seller_total_weight'] = '';
			}
		}
		else
		{
			$array = array();

			foreach ($sellers as $seller)
			{
				if (!empty($weights[$seller->seller_uid]))
				{
					$class = $units[$seller->seller_uid];
					$obj   = new $class($weights[$seller->seller_uid], true);
					$item  = array(
						'stw_seller_name'  => empty($seller->company_name) ? $seller->seller_name : $seller->company_name,
						'stw_total_weight' => $obj->format(),
					);

					$array[] = $item;
				}
			}

			$data['seller_total_weight_grid_begin'] = $array;
			$data['seller_total_weight_grid_end']   = '';
		}
	}

	/**
	 * Method to add replacement for seller total
	 *
	 * @param   array  $data
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processSellerTotals(&$data)
	{
		$sellerTotals = array();
		$orderId      = $this->order->get('id');
		$sellerUid    = $this->seller ? $this->seller->seller_uid : null;

		foreach ($this->getOrderItems($sellerUid) as $item)
		{
			if (!isset($sellerTotals[$item->seller_uid]))
			{
				$sellerTotals[$item->seller_uid] = 0.0;
			}

			$sellerTotals[$item->seller_uid] += (float) $item->basic_price * $item->quantity;
			$sellerTotals[$item->seller_uid] += (float) $item->tax_amount;
			$sellerTotals[$item->seller_uid] -= (float) $item->discount_amount;
		}

		foreach ($sellerTotals as $sUid => $sellerTotal)
		{
			// Add shipping to totals
			$sellerTotals[$sUid] += $this->helper->order->getSellerShippingRate($orderId, $sUid);

			// Include coupon discount in total if seller owned
			if ($this->order->get('coupon.code'))
			{
				$sellerTotals[$sUid] = $sellerTotals[$sUid] - $this->order->get('coupon.amount');
			}
		}

		if ($sellerUid)
		{
			$orderItems = $this->getOrderItemsArray($sellerUid);
			$commission = $this->helper->order->getGlobalCommission($orderItems);
			$total      = isset($sellerTotals[$sellerUid]) ? $this->helper->cart->getRoundedTotal($sellerTotals[$sellerUid]) : '';

			$data['seller_commission']               = $total ? $this->helper->currency->display($commission, $this->order->get('currency'), null, null, 2) : '';
			$data['seller_total']                    = $total ? $this->helper->currency->display($total, $this->order->get('currency'), null, null, 2) : '';
			$data['seller_total_without_commission'] = $total ? $this->helper->currency->display($total - $commission, $this->order->get('currency'), null, null, 2) : '';
		}
		elseif ($sellerTotals)
		{
			$displayData = array();

			foreach ($this->sellers as $seller)
			{
				if (isset($sellerTotals[$seller->seller_uid]))
				{
					$orderItems    = $this->getOrderItemsArray($seller->seller_uid);
					$commission    = $this->helper->order->getGlobalCommission($orderItems);
					$sellerName    = isset($seller->company_name) ? $seller->company_name : $seller->seller_name;
					$total         = $this->helper->cart->getRoundedTotal($sellerTotals[$seller->seller_uid]);
					$displayData[] = array(
						'st_seller_name'                     => $sellerName,
						'st_seller_commission'               => $this->helper->currency->display($commission, $this->order->get('currency'), null, null, 2),
						'st_total_amount'                    => $this->helper->currency->display($total, $this->order->get('currency'), null, null, 2),
						'st_total_amount_without_commission' => $this->helper->currency->display($total - $commission, $this->order->get('currency'), null, null, 2)
					);
				}
			}

			$data['seller_total_grid_begin'] = $displayData;
			$data['seller_total_grid_end']   = '';
		}
	}

	/**
	 * Method to add replacements for shipping related data
	 *
	 * @param   array  $data
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processShippingData(&$data)
	{
		$orderParams = new Registry($this->order->get('params'));
		$sellerUid   = $this->seller ? $this->seller->seller_uid : null;
		$orderItems  = $this->getOrderItemsArray($sellerUid);

		$sellerwiseShipping = array();

		if ($sellerShippingRules = $this->order->get('seller_shipping_rules'))
		{
			$sellerShippingRules = new Registry($sellerShippingRules);
			$productSelectShip   = $orderParams->get('product_select_shipping', 0);

			if ($productSelectShip)
			{
				if ($sellerUid)
				{
					$sItems = (array) $sellerShippingRules->get($sellerUid);

					foreach ($sItems as $itemUid => $sItem)
					{
						$sellerShipTotal         = $sItem->total;
						$sellerCfg               = new Registry($sItem->config);
						$sellerNotes             = $sellerCfg->get('notes', '');
						$sellerDesc              = $sellerCfg->get('description', '');
						$sellerZeroShippingTitle = $sellerCfg->get('zero_shipping_method_text', '');

						$sellerwiseShipping[] = array(
							'sellerwise_shipping_seller_name'      => $sItem->sellerName,
							'sellerwise_shipping_product_title'    => isset($orderItems[$itemUid]['product_title']) ? $orderItems[$itemUid]['product_title'] : '',
							'sellerwise_shipping_rule_title'       => $sellerShipTotal ? $sItem->ruleTitle : $sellerZeroShippingTitle,
							'sellerwise_shipping_rule_total'       => $this->getSellerWiseShipping($sellerCfg, $sellerShipTotal),
							'sellerwise_shipping_rule_notes'       => $sellerNotes,
							'sellerwise_shipping_rule_description' => $sellerDesc
						);
					}
				}
				else
				{
					foreach ($sellerShippingRules as $sUid => &$sItems)
					{
						$sItems = (array) $sItems;

						foreach ($sItems as $itemUid => $sItem)
						{
							$sellerShipTotal         = $sItem->total;
							$sellerCfg               = new Registry($sItem->config);
							$sellerNotes             = $sellerCfg->get('notes', '');
							$sellerDesc              = $sellerCfg->get('description', '');
							$sellerZeroShippingTitle = $sellerCfg->get('zero_shipping_method_text', '');

							$sellerwiseShipping[] = array(
								'sellerwise_shipping_seller_name'      => $sItem->sellerName,
								'sellerwise_shipping_product_title'    => isset($orderItems[$itemUid]['product_title']) ? $orderItems[$itemUid]['product_title'] : '',
								'sellerwise_shipping_rule_title'       => $sellerShipTotal ? $sItem->ruleTitle : $sellerZeroShippingTitle,
								'sellerwise_shipping_rule_total'       => $this->getSellerWiseShipping($sellerCfg, $sellerShipTotal),
								'sellerwise_shipping_rule_notes'       => $sellerNotes,
								'sellerwise_shipping_rule_description' => $sellerDesc
							);
						}
					}
				}
			}
			else
			{
				if ($sellerUid)
				{
					$sellerCfg               = new Registry($sellerShippingRules->get($sellerUid . '.config'));
					$sellerShipTotal         = $sellerShippingRules->get($sellerUid . '.total');
					$sellerNotes             = $sellerCfg->get('notes', '');
					$sellerDesc              = $sellerCfg->get('description', '');
					$sellerZeroShippingTitle = $sellerCfg->get('zero_shipping_method_text', '');

					$data['seller_shipping_rule']        = $sellerShipTotal ? $sellerShippingRules->get($sellerUid . '.ruleTitle') : $sellerZeroShippingTitle;
					$data['seller_shipping_total']       = $this->getSellerWiseShipping($sellerCfg, $sellerShipTotal);
					$data['seller_shipping_notes']       = $sellerNotes;
					$data['seller_shipping_description'] = $sellerDesc;
				}
				else
				{
					foreach ($sellerShippingRules as $sellerShipRule)
					{
						$sellerCfg               = new Registry($sellerShipRule->config);
						$sellerShipTotal         = $sellerShipRule->total;
						$sellerNotes             = $sellerCfg->get('notes', '');
						$sellerDesc              = $sellerCfg->get('description', '');
						$sellerZeroShippingTitle = $sellerCfg->get('zero_shipping_method_text', '');

						$sellerwiseShipping[] = array(
							'sellerwise_shipping_seller_name'      => $sellerShipRule->sellerName,
							'sellerwise_shipping_product_title'    => '',
							'sellerwise_shipping_rule_title'       => $sellerShipTotal ? $sellerShipRule->ruleTitle : $sellerZeroShippingTitle,
							'sellerwise_shipping_rule_total'       => $this->getSellerWiseShipping($sellerCfg, $sellerShipTotal),
							'sellerwise_shipping_rule_notes'       => $sellerNotes,
							'sellerwise_shipping_rule_description' => $sellerDesc
						);
					}
				}
			}
		}

		$shippingParams         = $this->order->get('shipping_params', []);
		$customerShippingParams = [];

		foreach ($shippingParams as $param)
		{
			$param = new Registry($param);

			if ($param->get('alias', ''))
			{
				$code = str_replace('-', '_', $param->get('alias'));

				if ($param->get('field_type', '') == 'shipper')
				{
					$data['shipform_' . $code] = $this->buildHtml($param, 'shipper_field_shortcode');
				}
				else
				{
					$data['shipform_' . $code] = $param->get('html', '');
				}
			}

			if (($param->get('filled_by', 'customer'))  == 'customer')
			{
				$customerShippingParams[] = $param;
			}
		}

		$data['shipment_form'] = $this->buildHtml($customerShippingParams, 'shipping_params_shortcode');

		$data['sellerwise_shipping_grid_begin'] = $sellerwiseShipping;
		$data['sellerwise_shipping_grid_end']   = '';
	}

	/**
	 * Method to get seller wise shipping with notes (if applicable)
	 *
	 * @param   Registry  $sellerCfg        Seller-wise shipping config
	 * @param   float     $sellerShipTotal  Total shipping amount
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getSellerWiseShipping($sellerCfg, $sellerShipTotal)
	{
		$sellerZeroText  = $sellerCfg->get('zero_shipping_text');
		$sellerNotes     = $sellerCfg->get('notes');
		$indicator       = $sellerNotes ? '<span class="red">*</span>' : '';
		$sellerShipAmnt  = $this->helper->currency->display($sellerShipTotal, $this->order->get('currency'), null, null, 2);
		$sellerShipAmnt  = $sellerShipTotal < CURRENCY_PRECISION && $sellerZeroText ? $sellerZeroText : $sellerShipAmnt;

		return $sellerShipAmnt . $indicator;
	}

	/**
	 * Method to get order items array with shortcode replacements
	 *
	 * @param   int  $sellerUid  Seller user id associated to an order item
	 *
	 * @return  array
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function getOrderItemsArray($sellerUid = null)
	{
		static $cache = null;

		if (isset($cache[$sellerUid]))
		{
			return $cache[$sellerUid];
		}

		$orderId  = $this->order->get('id');
		$items    = $this->getOrderItems($sellerUid);
		$currency = $this->order->get('currency');
		$base     = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));

		$dispatcher = $this->helper->core->loadPlugins();
		$products   = array();
		$lineNumber = 1;

		foreach ($items as $item)
		{
			$images = $this->helper->product->getImages($item->product_id, $item->variant_id);

			$seller     = new Seller($item->seller_uid);
			$sellerProp = $seller->getAttributes();

			$item_uid                = $item->item_uid;
			$item_params             = new Registry($item->params);
			$item_zero_shipping_text = $item_params->get('shipping_config.zero_shipping_text');
			$item_ship_notes         = $item_params->get('shipping_config.notes');
			$item_ship_description   = $item_params->get('shipping_config.description');
			$indicator               = $item_ship_notes ? '<span style="color: red;">*</span>' : '';
			$shipping                = '';

			if ($item->shipping_amount > 0)
			{
				$shipping = $this->helper->currency->display($item->shipping_amount, $currency, null, null, 2);
			}
			elseif ($item->shipping_rule)
			{
				$shipping = $item_zero_shipping_text ?: JText::_('COM_SELLACIOUS_ORDER_SHIPPING_COST_FREE');
			}

			$status = $this->helper->order->getStatus($item->order_id, $item_uid);

			// If Item status is available
			if ($status->id)
			{
				$log = $this->helper->order->getStatusLog($orderId, $item_uid);
			}
			else
			{
				// If seller wise status is available
				$log = $this->helper->order->getStatusLog($orderId, null, $item->seller_uid);
			}

			$status_old                = 'NA';
			$status_old_notes          = '';
			$status_old_customer_notes = '';
			$status_new                = 'NA';
			$status_new_notes          = '';
			$status_new_customer_notes = '';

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

			$productDetail = $this->getProductDetail($item->product_id);

			$product = array(
				'product_code'                      => $item_uid,
				'line_number'                       => $lineNumber,
				'product_title'                     => $item->product_title . ($item->variant_title ? ' - ' . $item->variant_title : ''),
				'product_introtext'                 => $productDetail ? $productDetail->introtext : '',
				'product_sku'                       => $item->local_sku . ($item->variant_sku ? ' - ' . $item->variant_sku : ''),
				'product_quantity'                  => $this->helper->product->formatStock($item->quantity),
				'product_quantity_title'            => $params->get('quantity_title', JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY')),
				'product_seller'                    => $sellerProp['store'] ?: $item->seller_company ?: $item->seller_name,
				'product_seller_name'               => $item->seller_name ?: null,
				'product_seller_username'           => $sellerProp['username'] ?: null,
				'product_seller_email'              => $item->seller_email ?: null,
				'product_seller_store'              => $sellerProp['store'] ?: null,
				'product_seller_company'            => $item->seller_company ?: null,
				'product_seller_code'               => $item->seller_code ?: null,
				'product_seller_contact'            => $sellerProp['mobile'] ?: null,
				'product_seller_address'            => $sellerProp['store_address'] ?: null,
				'product_manufacturer_title'        => $item->manufacturer_title,
				'product_listing_type'              => $item->product_listing_type,
				'product_price_amount'              => $item->basic_price,
				'product_price'                     => $this->helper->currency->display($item->basic_price, $currency, null, null, 2),
				'product_price_total'               => $this->helper->currency->display($item->basic_price * $item->quantity, $currency, null, null, 2),
				'product_tax_amount'                => $item->tax_amount,
				'product_tax'                       => $this->helper->currency->display($item->tax_amount, $currency, null, null, 2),
				'product_discount'                  => $this->helper->currency->display($item->discount_amount, $currency, null, null, 2),
				'product_sales_price'               => $this->helper->currency->display($item->sales_price, $currency, null, null, 2),
				'product_subtotal'                  => $this->helper->currency->display($item->subtotal_with_shipping, $currency, null, null, 2),
				'subtotal_with_shipping'            => $item->subtotal_with_shipping,
				'shipping_subtotal'                 => $item->shipping_subtotal,
				'product_shipping'                  => $shipping . $indicator,
				'product_shipping_notes'            => $item_ship_notes,
				'product_shipping_description'      => $item_ship_description,
				'product_sum_weight'                => $total_weight,
				'product_image'                     => $validUrl ? $productImage : $base . $productImage,
				'product_url'                       => JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $item_uid),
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

			$products[$item_uid] = $product;

			$lineNumber++;
		}

		return $cache[$sellerUid] = $products;
	}

	/**
	 * Method to get order items
	 *
	 * @param   int  $sellerUid  Seller user id associated to an order item
	 *
	 * @return  stdClass[]
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function getOrderItems($sellerUid = null)
	{
		static $orderItems = null;

		if (isset($orderItems[$sellerUid]))
		{
			return $orderItems[$sellerUid];
		}

		$db      = JFactory::getDbo();
		$orderId = $this->order->get('id');
		$itemUid = $this->order->get('item_uid');

		if ($sellerUid)
		{
			$filters = array('a.seller_uid = ' . (int) $sellerUid);

			if ($itemUid)
			{
				$filters[] = is_array($itemUid) ? 'a.item_uid IN (' . implode(',', $db->q($itemUid)) . ')' : 'a.item_uid = ' . $db->q($itemUid);
			}

			$items = $this->helper->order->getOrderItems($orderId, null, $filters);
		}
		else
		{
			$items = $this->order->get('items');
		}

		return $orderItems[$sellerUid] = $items;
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
		return 'order_initiated';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		$dispatcher = $this->helper->core->loadPlugins();

		parent::loadVariables();

		$this->addVariable(new TemplateVariable('order_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ORDER_URL'), ''));
		$this->addVariable(new TemplateVariable('order_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ORDER_DATE'), ''));
		$this->addVariable(new TemplateVariable('order_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ORDER_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('customer_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CUSTOMER_NAME'), ''));
		$this->addVariable(new TemplateVariable('customer_email', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CUSTOMER_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('customer_account_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CUSTOMER_ACCOUNT_NUMBER'), ''));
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
		$this->addVariable(new TemplateVariable('cart_subtotal', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_SUBTOTAL'), ''));
		$this->addVariable(new TemplateVariable('cart_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('cart_taxes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_TAXES'), ''));
		$this->addVariable(new TemplateVariable('product_taxes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCT_TAXES'), ''));
		$this->addVariable(new TemplateVariable('product_taxes_amount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCT_TAXES_AMOUNT'), ''));
		$this->addVariable(new TemplateVariable('products_subtotal', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_SUBTOTAL'), ''));
		$this->addVariable(new TemplateVariable('products_basic_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_BASIC_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('products_basic_total_without_commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_BASIC_TOTAL_WITHOUT_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('cart_discounts', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_DISCOUNTS'), ''));
		$this->addVariable(new TemplateVariable('commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('grand_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_GRAND_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('grand_total_without_commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_GRAND_TOTAL_WITHOUT_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('cart_shipping', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_SHIPPING'), ''));
		$this->addVariable(new TemplateVariable('cart_shipping_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_SHIPPING_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cart_shipping_description', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CART_SHIPPING_DESCRIPTION'), ''));
		$this->addVariable(new TemplateVariable('coupon_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_COUPON_TITLE'), ''));
		$this->addVariable(new TemplateVariable('coupon_code', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_COUPON_CODE'), ''));
		$this->addVariable(new TemplateVariable('coupon_value', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_COUPON_VALUE'), ''));
		$this->addVariable(new TemplateVariable('shipping_rule', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_RULE'), ''));
		$this->addVariable(new TemplateVariable('shipping_service', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPPING_SERVICE'), ''));
		$this->addVariable(new TemplateVariable('status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('status_old_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_old_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_new', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_NEW'), ''));
		$this->addVariable(new TemplateVariable('status_new_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_NEW_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_new_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_NEW_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('order_password', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_ORDER_PASSWORD'), ''));
		$this->addVariable(new TemplateVariable('shipment_form', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHIPMENT_FORM'), ''));

		$shippingFields = $this->helper->field->getFields('shippingmethod', true);

		foreach ($shippingFields as $field)
		{
			$this->addVariable(new TemplateVariable('shipform_' . str_replace('-', '_', $field->alias), $field->title, ''));
		}

		$this->addVariable(new TemplateVariable('checkout_form', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CHECKOUT_FORM'), ''));
		$this->addVariable(new CheckoutDataVariable('checkout_form_grid_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CHECKOUT_FORM_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('checkout_form_label', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CHECKOUT_FORM_LABEL'), ''));
		$this->addVariable(new TemplateVariable('checkout_form_value', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CHECKOUT_FORM_VALUE'), ''));
		$this->addVariable(new TemplateVariable('checkout_form_grid_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CHECKOUT_FORM_GRID_END'), ''));
		$this->addVariable(new TemplateVariable('payment_method', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PAYMENT_METHOD'), ''));
		$this->addVariable(new TemplateVariable('payment_sandbox', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PAYMENT_SANDBOX'), ''));
		$this->addVariable(new TemplateVariable('payment_fee', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PAYMENT_FEE'), ''));
		$this->addVariable(new TemplateVariable('payment_amount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PAYMENT_AMOUNT'), ''));
		$this->addVariable(new TemplateVariable('payment_response', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PAYMENT_RESPONSE'), ''));
		$this->addVariable(new TemplateVariable('payment_form_data', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PAYMENT_FORM_DATA'), ''));
		$this->addVariable(new TemplateVariable('seller_company', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('seller_shipping_rule', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_SHIPPING_RULE'), ''));
		$this->addVariable(new TemplateVariable('seller_shipping_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_SHIPPING_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('seller_shipping_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_SHIPPING_NOTES'), ''));
		$this->addVariable(new TemplateVariable('seller_shipping_description', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_SHIPPING_DESCRIPTION'), ''));
		$this->addVariable(new SellerwiseShippingGridVariable('sellerwise_shipping_grid_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_seller_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_product_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_PRODUCT_TITLE'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_rule_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_RULE_TITLE'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_rule_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_RULE_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_rule_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_RULE_NOTES'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_rule_description', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_RULE_DESCRIPTION'), ''));
		$this->addVariable(new TemplateVariable('sellerwise_shipping_grid_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLERWISE_SHIPPING_GRID_END'), ''));
		$this->addVariable(new TemplateVariable('seller_commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('seller_total_without_commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_WITHOUT_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('seller_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL'), ''));
		$this->addVariable(new SellerTotalGridVariable('seller_total_grid_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('st_seller_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('st_seller_commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_SELLER_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('st_total_amount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_AMOUNT'), ''));
		$this->addVariable(new TemplateVariable('st_total_amount_without_commission', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_AMOUNT_WITHOUT_COMMISSION'), ''));
		$this->addVariable(new TemplateVariable('seller_total_grid_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_GRID_END'), ''));
		$this->addVariable(new TemplateVariable('seller_total_weight', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_WEIGHT'), ''));
		$this->addVariable(new SellerTotalWeightGridVariable('seller_total_weight_grid_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_WEIGHT_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('stw_seller_name', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_WEIGHT_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('stw_total_weight', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_WEIGHT_VALUE'), ''));
		$this->addVariable(new TemplateVariable('seller_total_weight_grid_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SELLER_TOTAL_WEIGHT_GRID_END'), ''));
		$this->addVariable(new OrderItemsGridVariable('grid_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('line_number', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_LINE_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('product_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_TITLE'), ''));
		$this->addVariable(new TemplateVariable('product_introtext', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_INTROTEXT'), ''));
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
		$this->addVariable(new TemplateVariable('product_manufacturer_title', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_MANUFACTURER_TITLE'), ''));
		$this->addVariable(new TemplateVariable('product_listing_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_LISTING_TYPE'), ''));
		$this->addVariable(new TemplateVariable('product_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_PRICE'), ''));
		$this->addVariable(new TemplateVariable('product_price_total', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_PRICE_TOTAL'), ''));
		$this->addVariable(new TemplateVariable('product_tax', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_TAX'), ''));
		$this->addVariable(new TemplateVariable('product_discount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_DISCOUNT'), ''));
		$this->addVariable(new TemplateVariable('product_sales_price', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SALES_PRICE'), ''));
		$this->addVariable(new TemplateVariable('product_subtotal', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SUBTOTAL'), ''));
		$this->addVariable(new TemplateVariable('product_shipping', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SHIPPING'), ''));
		$this->addVariable(new TemplateVariable('product_shipping_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SHIPPING_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_shipping_description', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SHIPPING_DESCRIPTION'), ''));
		$this->addVariable(new TemplateVariable('product_sum_weight', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_SUM_WEIGHT'), ''));
		$this->addVariable(new TemplateVariable('product_image', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_IMAGE'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('product_status_old', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD'), ''));
		$this->addVariable(new TemplateVariable('product_status_old_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_status_old_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_OLD_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_status_new', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_NEW'), ''));
		$this->addVariable(new TemplateVariable('product_status_new_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_NEW_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_status_new_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_NEW_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('product_status_creator', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_CREATOR'), ''));
		$this->addVariable(new TemplateVariable('product_status_creator_role', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_CREATOR_ROLE'), ''));
		$this->addVariable(new TemplateVariable('product_status_created_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_PRODUCT_STATUS_CREATED_DATE'), ''));

		$dispatcher->trigger('onLoadTemplateVariables', array($this, 'com_sellacious.template.grid'));

		// Add product attribute fields as shortcodes
		$fields = $this->helper->field->getFields('product', true);

		foreach ($fields as $field)
		{
			$this->addVariable(new TemplateVariable('f-' . $field->alias, $field->title, ''));
		}

		$this->addVariable(new TemplateVariable('grid_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_PRODUCTS_GRID_END'), ''));

		// Status log shortcodes
		$this->addVariable(new StatusLogVariable('status_log_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('status_log_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_DATE'), ''));
		$this->addVariable(new TemplateVariable('status_log_status', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_STATUS'), ''));
		$this->addVariable(new TemplateVariable('status_log_details', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_DETAILS'), ''));
		$this->addVariable(new TemplateVariable('status_log_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_log_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_NOTES'), ''));
		$this->addVariable(new TemplateVariable('status_log_user', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_USER'), ''));
		$this->addVariable(new TemplateVariable('status_log_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_STATUS_LOG_END'), ''));
		$this->addVariable(new TemplateVariable('[shortcode]_label_begin', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHORTCODE_LABEL_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('[shortcode]_label_end', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_SHORTCODE_LABEL_END'), ''));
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
	 * Get product detail
	 *
	 * @param   int  $productId
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getProductDetail($productId)
	{
		static $products = array();

		if (isset($products[$productId]))
		{
			return $products[$productId];
		}

		$product = $this->helper->product->loadObject(array('list.select' => 'a.introtext', 'id' => $productId));

		return $products[$productId] = $product;
	}
}
