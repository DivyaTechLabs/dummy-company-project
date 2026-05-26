<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Order\Invoice;
use Sellacious\Template\InvoiceTemplate;
use Sellacious\UOM\UnitHelper;
use PhpUnitConversion\Unit\Mass;
use PhpUnitConversion\UnitType;

defined('_JEXEC') or die('Restricted access');

// Include dependencies
jimport('sellacious.loader');

/**
 * Sellacious template order plugin
 *
 * @since  1.7.0
 */
class plgSystemSellaciousTemplateOrder extends SellaciousPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  1.7.0
	 */
	protected $autoloadLanguage = true;

	/**
	 * Constructor
	 *
	 * @param   object  &$subject  The object to observe
	 * @param   array   $config    An optional associative array of configuration settings.
	 *                             Recognized key values include 'name', 'group', 'params', 'language'
	 *                             (this list is not meant to be comprehensive).
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function __construct($subject, array $config)
	{
		JTable::addIncludePath(JPATH_SELLACIOUS . '/components/com_sellacioustemplates/tables');

		parent::__construct($subject, $config);
	}

	/**
	 * Register library for template classes
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onAfterInitialise()
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src', false, false, 'psr4');
	}

	/**
	 * Fetch the available context of view template
	 *
	 * @param   string    $context   The calling context
	 * @param   string[]  $contexts  The list of email context the should be populated
	 *
	 * @return  void
	 *
	 * @since   1.7.0
	 */
	public function onFetchTemplateContext($context, array &$contexts = array())
	{
		if ($context == 'com_sellacious.viewtemplate')
		{
			$contexts['view_order.print']                = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_VIEW_ORDER_PRINT');
			$contexts['view_order.pdf']                  = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_VIEW_ORDER_PDF');
			$contexts['view_order.invoice']              = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_VIEW_ORDER_INVOICE');
			$contexts['backoffice_order.invoice']        = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_BACKOFFICE_ORDER_INVOICE');
			$contexts['backoffice_order.seller_invoice'] = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_BACKOFFICE_ORDER_SELLER_INVOICE');
			$contexts['seller_view_order.pdf']           = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_SELLER_VIEW_ORDER_PDF');
			$contexts['admin_view_order.pdf']            = JText::_('PLG_SELLACIOUSTEMPLATEORDER_CONTEXT_ADMIN_VIEW_ORDER_PDF');
		}
	}

	/**
	 * Adds order print view fields
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   array  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @since   1.7.0
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (!$form instanceof JForm)
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		if ($form->getName() != 'com_sellacioustemplates.template')
		{
			return true;
		}

		$contexts = array();

		$this->onFetchTemplateContext('com_sellacious.viewtemplate', $contexts);

		if (!empty($contexts))
		{
			$array = is_object($data) ? ArrayHelper::fromObject($data) : (array) $data;

			if (array_key_exists($array['context'], $contexts))
			{
				$form->loadFile(__DIR__ . '/forms/order.xml', false);

				$config            = ConfigHelper::getInstance('com_sellacious');
				$orderStatusChange = $config->get('order_status_change', '0');

				if ($orderStatusChange)
				{
					$form->setFieldAttribute('log_status_types', 'context', 'order', 'params');
				}

				$parts = explode('.', $array['context']);

				if (!isset($parts[1]) || $parts[1] != 'pdf')
				{
					$form->removeField('invoice_short_codes');
				}
			}
		}
	}

	/**
	 * Method to fetch order page template for print view
	 *
	 * @param   $context  string      The calling context
	 * @param   $order    \JRegistry  The order object
	 * @param   $html     string      The html layout
	 * @param   $options  array       Extra Options
	 *
	 * @since   1.7.0
	 */
	public function onParseViewTemplate($context, $order, &$html, $options = array())
	{
		if ($context == 'com_sellacious.order.print')
		{
			$template = JTable::getInstance('Template', 'SellaciousTable');
			$template->load(array('context' => 'view_order.print'));

			$params = (array) json_decode($template->get('params'));

			if ($template->get('state'))
			{
				$html = empty($html) ? $template->get('body') : $html;

				$this->parseTemplate($order, $html, $context, $options, $params);
			}
		}
		elseif ($context == 'com_sellacious.order.pdf')
		{
			$userType = ArrayHelper::getValue($options, 'user_type');
			$ctx      = in_array($userType, array('admin', 'seller')) ? $userType . '_view_order.pdf' : 'view_order.pdf';
			$template = JTable::getInstance('Template', 'SellaciousTable');

			$template->load(array('context' => $ctx));
			$params = (array) json_decode($template->get('params'));

			if ($template->get('state'))
			{
				$html = empty($html) ? $template->get('body') : $html;

				// If Order is in TEST Mode, then add an indication at the PDF's header
				if ($order->get('test_mode'))
				{
					$header = JLayoutHelper::render('sellacious.testmode.header', array('text' => JText::_('COM_SELLACIOUS_ORDER_TEST_MODE_HEADER')));
					$html   = $header . $html;
				}

				$this->parseTemplate($order, $html, $context, $options, $params);

				// Parse Invoice PDF shortcodes from template class
				// TODO: All shortcodes to be moved to that template later
				$event = new Event('onRenderInvoice');
				$event->setArgument('invoice_data', $order);

				$template = new InvoiceTemplate($event);
				$html     = $template->parse($html);
			}
		}
		elseif ($context == 'com_sellacious.order.invoice')
		{
			$template = JTable::getInstance('Template', 'SellaciousTable');
			$template->load(array('context' => 'view_order.invoice'));

			$params = (array) json_decode($template->get('params'));

			JHtml::_('jquery.framework');

			$document = JFactory::getDocument();
			$script = <<<JS
			jQuery(document).ready(function($){
				var headings = parseInt($('.order-items thead tr th').length);
				$('.ship-title, .overall-billing').attr('colspan', headings);
				$('.total-shipping, .sub-total, .grand-total, .rounded-total, .shipping_taxes_breakdown, .cart_taxes_breakdown').attr('colspan', headings - 2);
			});
JS;

			$document->addScriptDeclaration($script);

			if ($template->get('state'))
			{
				$html = empty($html) ? $template->get('body') : $html;

				$this->parseTemplate($order, $html, $context, $options, $params);
			}
		}
		elseif ($context == 'com_sellacious.order.backoffice.invoice')
		{
			$listAll  = $this->helper->access->check('order.list');
			$listOwn  = $this->helper->access->check('order.list.own');
			$onlyOwn  = !$listAll && $listOwn;
			$context  = $onlyOwn ? 'backoffice_order.seller_invoice' : 'backoffice_order.invoice';
			$template = JTable::getInstance('Template', 'SellaciousTable');

			$template->load(array('context' => $context));

			$params = (array) json_decode($template->get('params'));

			JHtml::_('jquery.framework');

			$document = JFactory::getDocument();
			$script = <<<JS
			jQuery(document).ready(function($){
				var headings = parseInt($('.order-items thead tr th').length);
				$('.ship-title, .overall-billing').attr('colspan', headings);
				$('.total-shipping, .sub-total, .grand-total, .rounded-total, .shipping_taxes_breakdown, .cart_taxes_breakdown').attr('colspan', headings - 2);
			});
JS;

			$document->addScriptDeclaration($script);

			if ($template->get('state'))
			{
				$html = empty($html) ? $template->get('body') : $html;

				$this->parseTemplate($order, $html, $context, $options, $params);
			}
		}
	}

	/**
	 * Method to replace short codes in template preview html
	 *
	 * @param  string  $context          The calling context
	 * @param  string  $templateContext  The template context
	 * @param  string  $body             The html string which needs to be replaced
	 *
	 * @throws  \Exception
	 * @since   1.7.0
	 */
	public function onTemplatePreview($context, $templateContext, &$body)
	{
		if ($context == 'com_sellacious.viewtemplate')
		{
			$base       = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
			$c_currency = $this->helper->currency->current('code_3');

			$shopLogo    = ImageHelper::getImage('config', 1, 'shop_logo');
			$paymentLogo = ImageHelper::getImage('paymentmethod', 3, 'logo');

			if ($templateContext == 'view_order.pdf')
			{
				if ($shopLogo)
				{
					$shopLogoPath = $shopLogo->getPath(true);
				}
				else
				{
					$shopLogoPath = ImageHelper::getBlank('config', 'shop_logo')->getPath(true);
				}

				if ($paymentLogo)
				{
					$paymentLogoPath = $paymentLogo->getPath(true);
				}
				else
				{
					$paymentLogoPath = ImageHelper::getBlank('paymentmethod', 'logo')->getPath(true);
				}
			}
			else
			{
				if ($shopLogo)
				{
					$shopLogoPath = $shopLogo->getUrl();
				}
				else
				{
					$shopLogoPath = ImageHelper::getBlank('config', 'shop_logo')->getUrl();
				}

				if ($paymentLogo)
				{
					$paymentLogoPath = $paymentLogo->getUrl();
				}
				else
				{
					$paymentLogoPath = ImageHelper::getBlank('paymentmethod', 'logo')->getUrl();
				}
			}

			$config = ConfigHelper::getInstance('com_sellacious');

			$country = $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $config->get('shop_country')));
			$phone   = $config->get('shop_phone1') ? '<i class="fa fa-phone"></i> ' . $config->get('shop_phone1') : '';
			$phone2  = $config->get('shop_phone2') ? '<i class="fa fa-mobile-phone"></i> ' . $config->get('shop_phone2') : '';
			$email   = $config->get('shop_email') ? '<i class="fa fa-envelope-o"></i> ' . $config->get('shop_email') : '';
			$website = $config->get('shop_website') ? '<i class="fa fa-globe"></i> ' . $config->get('shop_website') : '';

			$replacements = array(
				'sitename'                                => JFactory::getConfig()->get('sitename'),
				'shop_logo'                               => $shopLogoPath,
				'shop_name'                               => $config->get('shop_name'),
				'shop_address'                            => nl2br($config->get('shop_address')),
				'shop_country'                            => $country,
				'shop_phone1'                             => $phone,
				'shop_phone2'                             => $phone2,
				'shop_email'                              => $email,
				'shop_website'                            => $website,
				'order_date'                              => JHtml::_('date', 'now', 'F d, Y'),
				'invoice_date'                            => JHtml::_('date', 'now', 'F d, Y'),
				'order_id'                                => '5',
				'order_number'                            => '190005',
				'customer_name'                           => 'John Doe',
				'customer_email'                          => 'johndoe@gmail.com',
				'billing_name'                            => 'John Doe',
				'billing_address'                         => '3683 Chardonnay Drive Redmond, WA 98052',
				'billing_company'                         => '<span class="address_company">LMNOP</span><br>',
				'billing_district'                        => '',
				'billing_landmark'                        => '',
				'billing_state'                           => 'Arizona',
				'billing_zip'                             => '98052',
				'billing_country'                         => 'United States',
				'billing_mobile'                          => '3602505420',
				'billing_po_box'                          => '',
				'shipping_name'                           => 'John Doe',
				'shipping_address'                        => '3683 Chardonnay Drive Redmond, WA 98052',
				'shipping_company'                        => 'LMNOP',
				'shipping_district'                       => '',
				'shipping_landmark'                       => '',
				'shipping_state'                          => 'Arizona',
				'shipping_zip'                            => '98052',
				'shipping_country'                        => 'United States',
				'shipping_po_box'                         => '',
				'shipping_mobile'                         => '3602505420',
				'cart_subtotal'                           => $this->helper->currency->display('594.22', $c_currency, $c_currency, null, 2),
				'cart_subtotal_ex_tax'                    => $this->helper->currency->display('606.25', $c_currency, $c_currency, null, 2),
				'cart_subtotal_ex_tax_without_commission' => $this->helper->currency->display('590.25', $c_currency, $c_currency, null, 2),
				'cart_total'                              => $this->helper->currency->display('598.22', $c_currency, $c_currency, null, 2),
				'product_taxes'                           => $this->helper->currency->display('0', $c_currency, $c_currency, null, 2),
				'product_discounts'                       => $this->helper->currency->display('12.03', $c_currency, $c_currency, null, 2),
				'cart_taxes'                              => $this->helper->currency->display('0.89133', $c_currency, $c_currency, null, 2),
				'cart_discounts'                          => $this->helper->currency->display('11.8844', $c_currency, $c_currency, null, 2),
				'order_total'                             => $this->helper->currency->display('587.22693', $c_currency, $c_currency, null, 2),
				'payment_total'                           => $this->helper->currency->display('587.22693', $c_currency, $c_currency, null, 2),
				'cart_shipping'                           => $this->helper->currency->display('4', $c_currency, $c_currency, null, 2),
				'product_shipping_subtotal'               => $this->helper->currency->display('0', $c_currency, $c_currency, null, 2),
				'payment_method'                          => 'Cash On Delivery',
				'coupon_code'                             => JText::_('PLG_SELLACIOUSTEMPLATEORDER_NO_COUPON_APPLIED'),
				'coupon_code_amount'                      => JText::_('PLG_SELLACIOUSTEMPLATEORDER_COUPON_AMOUNT_EMPTY'),
				'payment_status'                          => '<span class="text-success">PAID</span>',
				'payment_logo'                            => $paymentLogoPath,
				'processing_fee'                          => JText::sprintf('COM_SELLACIOUS_ORDER_HEADING_PAYMENT_FEE_METHOD', 'Cash On Delivery'),
				'processing_fee_amount'                   => $this->helper->currency->display('0', $c_currency, $c_currency, null, 2),
				'shipping_rule'                           => 'Same day Delivery',
				'shipping_service'                        => '',
				'status_old'                              => '',
				'status_old_notes'                        => '',
				'status_old_customer_notes'               => '',
				'status_new'                              => '',
				'status_new_notes'                        => '',
				'status_new_customer_notes'               => '',
				'checkout_form'                           => '',
				'shipping_params'                         => '',
				'seller_name'                             => 'James Stuart',
				'seller_address'                          => '3312 August Lane Natchitoches, LA 71457',
				'seller_phone'                            => '3183650548',
				'seller_website'                          => '',
				'seller_email'                            => 'james@yopmail.com',
			);

			$replacements = array_change_key_case($replacements, CASE_UPPER);

			foreach ($replacements as $code => $replacement)
			{
				$body = str_ireplace('%' . $code . '%', $replacement, $body);
			}

			// Check if we have any product rows to process.
			$pattern = '@(%GRID_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%GRID_END%)@s';
			$found   = preg_match($pattern, $body, $match);

			if ($found)
			{
				// 1st Product
				$product = array(
					'product_id'                        => 133,
					'product_title'                     => 'Maxima 31331PPGN Hybrid Analog Watch - For Men',
					'product_sku'                       => '',
					'product_quantity'                  => 5,
					'product_quantity_title'            => JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY'),
					'product_seller'                    => 'Sellacious',
					'product_seller_name'               => 'Sellacious',
					'product_seller_username'           => 'admin',
					'product_seller_email'              => 'admin@sellacious.com',
					'product_seller_store'              => 'Sellacious',
					'product_seller_company'            => 'Sellacious',
					'product_seller_code'               => 'WEBMASTER',
					'product_seller_contact'            => '000011001100',
					'product_listing_type'              => 'NEW',
					'product_price'                     => $this->helper->currency->display('1.00', $c_currency, $c_currency, null, 2),
					'product_price_total'               => $this->helper->currency->display('5.00', $c_currency, $c_currency, null, 2),
					'product_tax'                       => $this->helper->currency->display('0.00', $c_currency, $c_currency, null, 2),
					'product_discount'                  => $this->helper->currency->display('0.00', $c_currency, $c_currency, null, 2),
					'product_sales_price'               => $this->helper->currency->display('1.00', $c_currency, $c_currency, null, 2),
					'product_subtotal'                  => $this->helper->currency->display('5.00', $c_currency, $c_currency, null, 2),
					'product_subtotal_ex_tax'           => $this->helper->currency->display(1.00 * 5, $c_currency, $c_currency, null, 2),
					'product_total_tax_rate'            => sprintf('%s %%', 0),
					'product_shipping'                  => $this->helper->currency->display('0.00', $c_currency, $c_currency, null, 2),
					'product_shipping_rule'             => '',
					'product_image'                     => $base . $this->helper->media->getBlankImage(true),
					'product_status_old'                => 'NA',
					'product_status_old_notes'          => '',
					'product_status_old_internal_notes' => '',
					'product_status_new'                => 'NA',
					'product_status_new_notes'          => '',
					'product_status_new_internal_notes' => '',
					'product_status_creator'            => 'John Doe',
					'product_status_creator_role'       => JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER'),
					'product_status_created_date'       => JHtml::_('date', 'now', 'F d, Y h:i A T'),
					'product_status_log'                => '',
					'product_shoprules'                 => '',
				);

				$products[] = array_change_key_case($product, CASE_UPPER);

				// 2nd Product
				$product = array(
					'product_id'                        => 247,
					'product_title'                     => 'Voltas 1.5 Ton Split AC|5 Star ',
					'product_sku'                       => '',
					'product_quantity'                  => 1,
					'product_quantity_title'            => JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY'),
					'product_seller'                    => 'Sellacious',
					'product_seller_name'               => 'Sellacious',
					'product_seller_username'           => 'admin',
					'product_seller_email'              => 'admin@sellacious.com',
					'product_seller_store'              => 'Sellacious',
					'product_seller_company'            => 'Sellacious',
					'product_seller_code'               => 'WEBMASTER',
					'product_seller_contact'            => '000011001100',
					'product_listing_type'              => 'NEW',
					'product_price'                     => $this->helper->currency->display('601.25', $c_currency, $c_currency, null, 2),
					'product_price_total'               => $this->helper->currency->display('601.25', $c_currency, $c_currency, null, 2),
					'product_tax'                       => $this->helper->currency->display('0.00', $c_currency, $c_currency, null, 2),
					'product_discount'                  => $this->helper->currency->display('12.03', $c_currency, $c_currency, null, 2),
					'product_sales_price'               => $this->helper->currency->display('589.23', $c_currency, $c_currency, null, 2),
					'product_subtotal'                  => $this->helper->currency->display('589.23', $c_currency, $c_currency, null, 2),
					'product_subtotal_ex_tax'           => $this->helper->currency->display(601.25 * 1, $c_currency, $c_currency, null, 2),
					'product_total_tax_rate'            => sprintf('%s %%', 0),
					'product_shipping'                  => $this->helper->currency->display('0.00', $c_currency, $c_currency, null, 2),
					'product_shipping_rule'             => '',
					'product_image'                     => $base . $this->helper->media->getBlankImage(true),
					'product_status_old'                => 'NA',
					'product_status_old_notes'          => '',
					'product_status_old_internal_notes' => '',
					'product_status_new'                => 'NA',
					'product_status_new_notes'          => '',
					'product_status_new_internal_notes' => '',
					'product_status_creator'            => 'John Doe',
					'product_status_creator_role'       => JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER'),
					'product_status_created_date'       => JHtml::_('date', 'now', 'F d, Y h:i A T'),
					'product_status_log'                => '',
					'product_shoprules'                 => '',
				);

				$products[] = array_change_key_case($product, CASE_UPPER);

				while ($found)
				{
					reset($products);
					$rows = array();

					$productRow = $match[2];

					// In each set the groups are => 0:%GRID_BEGIN%, 1:DESIRED_ROW, 2:%GRID_END%
					foreach ($products as $product)
					{
						$row = trim($match[2]);

						foreach ($product as $code => $replacement)
						{
							$row = str_ireplace('%' . $code . '%', $replacement, $row);
						}

						$rows[] = $row;

						if (!empty($product['PRODUCT_SHOPRULES']) && ($context == 'com_sellacious.order.print' || $context == 'com_sellacious.order.pdf'))
						{
							$rows[] = $product['PRODUCT_SHOPRULES'];
						}
					}

					$output = str_ireplace(array($match[1], $productRow, $match[3]), array('', implode("\n", $rows), ''), $match[0]);
					$body   = str_ireplace($match[0], $output, $body);

					// Find next match after processing previous one.
					$found = preg_match($pattern, $body, $match);
				}
			}
		}
	}

	/**
	 * Get the HTML for the print view template body for the given order
	 *
	 * @param    $order   \JRegistry  The order object
	 * @param    $body     string     The html body
	 * @param    $context  string     The calling context
	 * @param    $options  array      Extra options
	 * @param    $params   array      Template parameters
	 *
	 * @since    1.7.0
	 */
	public function parseTemplate($order, &$body, $context, $options = array(), $params = array())
	{
		$helper = SellaciousHelper::getInstance();
		$config = ConfigHelper::getInstance('com_sellacious');

		$invoiceId    = ArrayHelper::getValue($options, 'invoice_id', 0);
		$sellerUid    = ArrayHelper::getValue($options, 'seller_uid', 0);
		$orderId      = $order->get('id');
		$itemUid      = ArrayHelper::getValue($options, 'item_uid', '');
		$invoice      = new Invoice($orderId, $sellerUid, $itemUid, $invoiceId);
		$invoiceData  = $invoice->getInvoiceData();
		$orderInvoice = $invoice->getItem();
		$tmplParams   = new Registry($params);

		// Process order data first.
		$checkoutForms = new Registry($order->get('checkout_forms'));
		$checkoutForms = $checkoutForms->toArray();

		$payment     = $order->get('payment');
		$paymentData = $this->helper->payment->getUserData($payment);

		$items                = $order->get('items');
		$sellers              = $items ? ArrayHelper::getColumn($items, 'seller_company') : array();
		$cartDiscounts        = $order->get('cart_discounts', 0);
		$prodShippingSubTotal = $invoiceData->get('product_shipping_subtotal', $order->get('product_shipping_subtotal', 0));

		// If invoice is seller-specific and payment method is owned by that seller, then only show its payment fee amount
		$paymentFee = (!$sellerUid || $order->get('payment.beneficiary_id') == $sellerUid) ? $order->get('payment.fee_amount') : 0.00;

		$c_currency = $helper->currency->current('code_3');
		$g_currency = $helper->currency->getGlobal('code_3');
		$dateFormat = $config->get('invoice_date_format', 'F d, Y h:i A');

		$shopLogo    = ImageHelper::getImage('config', 1, 'shop_logo');
		$paymentLogo = ImageHelper::getImage('paymentmethod', $order->get('payment.method_id'), 'logo');

		if ($context == 'com_sellacious.order.pdf')
		{
			if ($shopLogo)
			{
				$shopLogoPath = $shopLogo->getPath(true);
			}
			else
			{
				$shopLogoPath = ImageHelper::getBlank('config', 'shop_logo')->getPath(true);
			}

			if ($paymentLogo)
			{
				$paymentLogoPath = $paymentLogo->getPath(true);
			}
			else
			{
				$paymentLogoPath = ImageHelper::getBlank('paymentmethod', 'logo')->getPath(true);
			}
		}
		else
		{
			if ($shopLogo)
			{
				$shopLogoPath = $shopLogo->getUrl(true);
			}
			else
			{
				$shopLogoPath = ImageHelper::getBlank('config', 'shop_logo')->getUrl(true);
			}

			if ($paymentLogo)
			{
				$paymentLogoPath = $paymentLogo->getUrl(true);
			}
			else
			{
				$paymentLogoPath = ImageHelper::getBlank('paymentmethod', 'logo')->getUrl(true);
			}
		}

		$btAddress = $this->helper->order->getOrderAddress($order);
		$stAddress = $this->helper->order->getOrderAddress($order, 'st');

		$btHtml = $this->helper->addressPreset->getFormatHtml($btAddress, true);
		$stHtml = $this->helper->addressPreset->getFormatHtml($stAddress, true);

		$shippingType = $config->get('itemised_shipping', SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT);
		$shippingDesc = JText::_('PLG_SELLACIOUSTEMPLATEORDER_SHIPPING_SELECTION_' . $shippingType);

		$orderParams               = new Registry($order->get('params'));
		$cartWiseShipping          = $order->get('shipping_rule_id') > 0 || $order->get('shipping_rule', '');
		$zero_shipping_text        = '';
		$zero_shipping_method_text = '';
		$ship_notes                = '';
		$ship_description          = '';

		if ($cartWiseShipping)
		{
			$zero_shipping_text        = $orderParams->get('shipping_config.zero_shipping_text', '');
			$zero_shipping_method_text = $orderParams->get('shipping_config.zero_shipping_method_text', '');
			$ship_notes                = $orderParams->get('shipping_config.notes', '');
			$ship_description          = $orderParams->get('shipping_config.description', '');
		}

		$prodShipping          = 0;
		$cartTaxes             = 0;
		$productsTotal         = 0;
		$charge                = false;
		$isShippingProductWise = false;
		$sellerShippingCharges = ArrayHelper::fromObject($order->get('seller_shipping_rules'));
		$hasSellerShipping     = count($sellerShippingCharges) > 0;

		foreach ($items as $item)
		{
			$charge = $this->helper->payment->loadObject(array('list.from' => '#__sellacious_payment_charges', 'payment_id' => $order->get('payment.id', 0), 'context' => 'product', 'context_id' => $item->item_uid));

			if ($charge)
			{
				$prodShipping  += (float) $charge->shipping;
				$cartTaxes     += (float) $charge->tax_amount;
				$productsTotal += (float) $charge->total;
			}
			else
			{
				$productsTotal += (float) $item->subtotal_with_shipping;

				if ($hasSellerShipping)
				{
					$productSelectShip = $orderParams->get('product_select_shipping', 0);

					if ($productSelectShip)
					{
						$sellerItemShipping = $sellerShippingCharges[$item->seller_uid][$item->item_uid]['total'];
						$prodShipping       += $sellerItemShipping;
					}
				}
				elseif (!$cartWiseShipping)
				{
					$isShippingProductWise = true;
					$prodShipping          += (float) $item->shipping_subtotal;
				}
			}
		}

		if (!$charge)
		{
			$cartTaxes = $order->get('cart_taxes');

			if (!$isShippingProductWise && !$hasSellerShipping)
			{
				$prodShipping = $order->get('product_shipping_subtotal') ?: $order->get('product_shipping');
			}

			if ($isShippingProductWise)
			{
				$productsTotal += $cartTaxes - $cartDiscounts;
			}
			else
			{
				$productsTotal += $prodShipping - $cartDiscounts;

				if (is_numeric($cartTaxes))
				{
					$productsTotal += $cartTaxes + $prodShipping - $cartDiscounts;
				}

				$prodShipping   = $prodShipping + $order->get('product_shipping_taxes') - $order->get('product_shipping_discounts');
			}
		}

		$cartShipping = $helper->currency->display($prodShipping, $order->get('currency'), $c_currency);
		$cartShipping = $prodShipping < CURRENCY_PRECISION ? ($zero_shipping_text ?: JText::_('PLG_SELLACIOUSTEMPLATEORDER_CART_SHIPPING_EMPTY')) : $cartShipping;
		$cartShipping .= $ship_notes ? '<span style="color:red;">*</span>' : '';
		$orderItems   = $this->getItems($order, $sellerUid);
		$commission   = $this->helper->order->getGlobalCommission($orderItems);
		$productTaxes = $invoiceData->get('product_taxes', $order->get('product_taxes'));

		if (is_numeric($productTaxes))
		{
			$productTaxes = $helper->currency->display($productTaxes, $order->get('currency'), $c_currency, null, 2);
		}

		$replacements = array(
			'sitename'                                => JFactory::getConfig()->get('sitename'),
			'shop_logo'                               => $shopLogoPath,
			'shop_name'                               => $config->get('shop_name'),
			'shop_address'                            => nl2br($config->get('shop_address')),
			'shop_country'                            => $helper->location->loadResult(['list.select' => 'a.title', 'id' => $config->get('shop_country')]),
			'shop_phone1'                             => $config->get('shop_phone1') ? '<i class="fa fa-phone"></i> ' . $config->get('shop_phone1') : '',
			'shop_phone2'                             => $config->get('shop_phone2') ? '<i class="fa fa-mobile-phone"></i> ' . $config->get('shop_phone2') : '',
			'shop_email'                              => $config->get('shop_email') ? '<i class="fa fa-envelope-o"></i> ' . $config->get('shop_email') : '',
			'shop_website'                            => $config->get('shop_website') ? '<i class="fa fa-globe"></i> ' . $config->get('shop_website') : '',
			'order_date'                              => JHtml::_('date', $order->get('created'), $dateFormat),
			'invoice_date'                            => $orderInvoice->get('id') > 0 ? JHtml::_('date', $orderInvoice->get('created'), $dateFormat) : '',
			'order_id'                                => $orderId,
			'order_number'                            => $order->get('order_number'),
			'customer_name'                           => $order->get('customer_name'),
			'customer_email'                          => $order->get('customer_email'),
			'billing_name'                            => $order->get('bt_name'),
			'bt_full_address'                         => $btHtml,
			'billing_address'                         => $order->get('bt_address'),
			'billing_company'                         => $order->get('bt_company') ? '<span class="address_company">' . $order->get('bt_company') . '</span><br>' : '',
			'billing_district'                        => $order->get('bt_district'),
			'billing_landmark'                        => $order->get('bt_landmark'),
			'billing_state'                           => $order->get('bt_state'),
			'billing_zip'                             => $order->get('bt_zip'),
			'billing_country'                         => $order->get('bt_country'),
			'billing_mobile'                          => $order->get('bt_mobile'),
			'billing_po_box'                          => $order->get('bt_po_box') ? 'P. O. Box #<span class="address_po_box">' . JText::_('COM_SELLACIOUS_ORDER_PO_BOX') . $order->get('bt_po_box') . '</span><br>' : '',
			'st_full_address'                         => $stHtml,
			'shipping_name'                           => $order->get('st_name'),
			'shipping_address'                        => $order->get('st_address'),
			'shipping_company'                        => $order->get('st_company') ? '<span class="address_company">' . $order->get('st_company') . '</span><br>' : '',
			'shipping_district'                       => $order->get('st_district'),
			'shipping_landmark'                       => $order->get('st_landmark'),
			'shipping_state'                          => $order->get('st_state'),
			'shipping_zip'                            => $order->get('st_zip'),
			'shipping_country'                        => $order->get('st_country'),
			'shipping_po_box'                         => $order->get('st_po_box') ? 'P. O. Box #<span class="address_po_box">' . JText::_('COM_SELLACIOUS_ORDER_PO_BOX') . $order->get('st_po_box') . '</span><br>' : '',
			'shipping_mobile'                         => $order->get('st_mobile'),
			'cart_subtotal'                           => $helper->currency->display($invoiceData->get('product_subtotal', $order->get('product_subtotal')), $order->get('currency'), $c_currency, null, 2),
			'cart_subtotal_ex_tax'                    => $helper->currency->display($invoiceData->get('product_total', $order->get('product_total')), $order->get('currency'), $c_currency, null, 2),
			'cart_subtotal_ex_tax_without_commission' => $helper->currency->display($invoiceData->get('product_total', $order->get('product_total')) - $commission, $order->get('currency'), $c_currency, null, 2),
			'cart_total'                              => $helper->currency->display($productsTotal, $order->get('currency'), $c_currency, null, 2),
			'product_taxes'                           => $productTaxes,
			'product_discounts'                       => $helper->currency->display($invoiceData->get('product_discounts', $order->get('product_discounts')), $order->get('currency'), $c_currency, null, 2),
			'cart_taxes'                              => is_numeric($cartTaxes) ? $cartTaxes >= CURRENCY_PRECISION ? $helper->currency->display($cartTaxes, $order->get('currency'), $c_currency, null, 2) : JText::_('PLG_SELLACIOUSTEMPLATEORDER_CART_TAXES_EMPTY') : $cartTaxes,
			'cart_discounts'                          => $cartDiscounts >= CURRENCY_PRECISION ? $helper->currency->display($cartDiscounts, $order->get('currency'), $c_currency, null, 2) : JText::_('PLG_SELLACIOUSTEMPLATEORDER_CART_DISCOUNTS_EMPTY'),
			'commission'                              => $helper->currency->display($commission, $order->get('currency'), $c_currency, null, 2),
			'order_total'                             => $helper->currency->display($order->get('grand_total'), $order->get('currency'), $c_currency, null, 2),
			'order_total_without_commission'          => $helper->currency->display($order->get('grand_total') - $commission, $order->get('currency'), $c_currency, null, 2),
			'payment_total'                           => $helper->currency->display($order->get('payment.id') ? $order->get('payment.amount_payable') : $order->get('grand_total'), $order->get('currency'), $c_currency, null, 2),
			'cart_shipping'                           => $cartShipping,
			'cart_shipping_notes'                     => $ship_notes,
			'cart_shipping_description'               => $ship_description,
			'product_shipping_subtotal'               => $helper->currency->display($prodShippingSubTotal, $order->get('currency'), $c_currency, null, 2),
			'payment_method'                          => $order->get('payment.method_name'),
			'coupon_code'                             => ($coupon = $order->get('coupon')) ? $coupon->code : JText::_('PLG_SELLACIOUSTEMPLATEORDER_NO_COUPON_APPLIED'),
			'coupon_code_amount'                      => $coupon ? $helper->currency->display($coupon->amount, $order->get('currency'), $c_currency, null, 2) : JText::_('PLG_SELLACIOUSTEMPLATEORDER_COUPON_AMOUNT_EMPTY'),
			'payment_status'                          => $order->get('payment.id') ? '<span class="text-success">PAID</span>' : '<span class="text-danger">UNPAID</span>',
			'payment_logo'                            => $paymentLogoPath,
			'processing_fee'                          => JText::sprintf('COM_SELLACIOUS_ORDER_HEADING_PAYMENT_FEE_METHOD', $order->get('payment.method_name')),
			'processing_fee_amount'                   => $helper->currency->display($paymentFee, $order->get('currency'), $c_currency, null, 2),
			'shipping_rule'                           => $prodShipping > 0 ? $order->get('shipping_rule') : $zero_shipping_method_text,
			'shipping_service'                        => $order->get('shipping_service'),
			'shipping_description'                    => $shippingDesc,
			'status_old'                              => $order->get('status_old'),
			'status_new'                              => $order->get('status_new'),
			'checkout_form'                           => $this->buildHtml($checkoutForms, 'checkout_form'),
			'payment_form'                            => $this->buildHtml($paymentData, 'payment_form'),
		);

		$this->processShippingData($order, $body, $replacements, $sellerUid);
		$this->processSellerTotals($order, $body, $replacements, $sellerUid);
		$this->processSellerwiseWeight($order, $body, $replacements, $sellerUid);
		$this->processShipmentDetails($order, $replacements, $sellerUid);

		// Status log shortcodes processing
		$statusLog = $this->getStatusLog($order, $tmplParams, $sellerUid);
		$pattern   = '@(%STATUS_LOG_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%STATUS_LOG_END%)@s';
		$this->parseLoop($pattern, $body, $statusLog);

		if ($sellerUid > 0)
		{
			$seller     = new Sellacious\Seller($sellerUid);
			$sellerProp = $seller->getAttributes();

			$replacements['seller_name']    = $sellerProp['company'];
			$replacements['seller_address'] = $sellerProp['store_address'];
			$replacements['seller_phone']   = $sellerProp['mobile'];
			$replacements['seller_website'] = $sellerProp['website'];
			$replacements['seller_email']   = $sellerProp['email'];
		}
		else
		{
			$shopName = $config->get('shop_name');

			$replacements['seller_name']    = $shopName ?: implode('<br>', array_unique($sellers));
			$replacements['seller_address'] = $config->get('shop_address');
			$replacements['seller_phone']   = $config->get('shop_phone1');
			$replacements['seller_website'] = $config->get('shop_website');
			$replacements['seller_email']   = $config->get('shop_email');
		}

		// Check if we have any product rows to process.
		$pattern = '@(%GRID_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%GRID_END%)@s';
		$found   = preg_match($pattern, $body, $match);

		$taxTitlePattern     = '@(%GRID_BEGIN%).*?(<th>%PRODUCT_TAXES_TITLES%</th>).*?(%GRID_END%)@s';
		$foundTitle          = preg_match($taxTitlePattern, $body, $matchTaxTitles);
		$taxTotalsPattern    = '@(%GRID_BEGIN%).*?(<td>%CART_TAXES_TOTALS%</td>).*?(%GRID_END%)@s';
		$foundTotals         = preg_match($taxTotalsPattern, $body, $matchTaxTotals);
		$taxBreakPattern     = '@(%GRID_BEGIN%).*?(<tr><td>%CART_TAXES_BREAKDOWN%</td></tr>).*?(%GRID_END%)@s';
		$foundBreakdown      = preg_match($taxBreakPattern, $body, $matchTaxBreakdown);
		$shipTaxPattern      = '@(%GRID_BEGIN%).*?(<tr><td>%SHIPPING_TAXES_BREAKDOWN%</td></tr>).*?(%GRID_END%)@s';
		$foundShipTax        = preg_match($shipTaxPattern, $body, $matchShipTax);
		$shipDiscountPattern = '@(%GRID_BEGIN%).*?(<tr><td>%SHIPPING_DISCOUNTS_BREAKDOWN%</td></tr>).*?(%GRID_END%)@s';
		$foundDiscountTax    = preg_match($shipDiscountPattern, $body, $matchShipDiscount);
		$allShopRules        = array();
		$taxTitles           = array();
		$taxRows             = array();
		$ruleTotals          = array();
		$taxTotals           = array();
		$taxBreakdowns       = array();

		foreach ($items as $item)
		{
			foreach ($item->shoprules as $ri => $rule)
			{
				if (abs($rule->change) >= CURRENCY_PRECISION && $rule->type == 'tax')
				{
					if ($rule->parent_id)
					{
						$parent      = $helper->shopRule->getItem($rule->parent_id);
						$rule->title = $parent->title;
					}

					$allShopRules[$rule->id] = $rule;
				}
			}
		}

		if ($found)
		{
			$products = $this->getItems($order, $sellerUid);

			if ($foundTitle)
			{
				foreach ($items as $item)
				{
					if (count($allShopRules))
					{
						foreach ($allShopRules as $ri => $rule)
						{
							$shoprule = array_values(array_filter($item->shoprules, function ($srule) use ($ri) {
								return (int) $srule->id == (int) $ri;
							}));

							if (!empty($shoprule) && isset($shoprule[0]) && abs($shoprule[0]->change) >= CURRENCY_PRECISION && $shoprule[0]->type == 'tax')
							{
								$ruleTotals[$shoprule[0]->id] = (isset($ruleTotals[$shoprule[0]->id]) ? $ruleTotals[$shoprule[0]->id] : 0) + (abs($shoprule[0]->change) * $item->quantity);
								$iChange                      = $helper->currency->display(abs($shoprule[0]->change) * $item->quantity, $g_currency, '');
								$taxRows[$item->product_id][] = '<td class="text-center nowrap v-top">' . $iChange . '</td>';
							}
							else
							{
								$taxRows[$item->product_id][] = '<td class="text-center nowrap v-top">' . $helper->currency->display(0, $g_currency, '') . '</td>';
							}
						}
					}
				}

				foreach ($allShopRules as $ri => $rule)
				{
					$taxTitles[] = '<th class="text-center">' . sprintf('%s Amount', $rule->title) . '</th>';
				}

				$body = str_ireplace($matchTaxTitles[2], implode("\n", $taxTitles), $body);
			}

			if ($foundTotals)
			{
				foreach ($ruleTotals as $ruleTotal)
				{
					$taxTotals[] = '<td class="text-center">' . $helper->currency->display($ruleTotal, $g_currency, $c_currency) . '</td>';
				}

				$body = str_ireplace($matchTaxTotals[2], implode("\n", $taxTotals), $body);
			}

			if ($foundBreakdown)
			{
				foreach ($ruleTotals as $ruleId => $ruleTotal)
				{
					$taxBreakdowns[] = '<tr><td class="text-right cart_taxes_breakdown" colspan="5">' . sprintf('%s Amount : ', $allShopRules[$ruleId]->title) . '</td><td class="text-right" colspan="2">' . $helper->currency->display($ruleTotal, $g_currency, $c_currency) . '</td></tr>';
				}

				$body = str_ireplace($matchTaxBreakdown[2], implode("\n", $taxBreakdowns), $body);
			}

			if ($foundShipTax)
			{
				$allShippingShopRules = array();
				$shipShopRuleTotals   = array();
				$shipTaxBreakdowns    = array();

				foreach ($order->get('shipping_shoprules') as $ri => $rule)
				{
					if (abs($rule->change) >= CURRENCY_PRECISION && $rule->type == 'tax')
					{
						if ($rule->parent_id > 1)
						{
							$parent      = $helper->shopRule->getItem($rule->parent_id);
							$rule->title = $parent->title;
						}

						$allShippingShopRules[$rule->id] = $rule;
						$shipShopRuleTotals[$rule->id]   = (isset($ruleTotals[$rule->id]) ? $ruleTotals[$rule->id] : 0) + abs($rule->change);
					}
				}

				foreach ($shipShopRuleTotals as $ruleId => $ruleTotal)
				{
					$shipTaxBreakdowns[] = '<tr><td class="text-right shipping_taxes_breakdown" colspan="5">' . sprintf('%s Amount on Shipping (@ %s): ', $allShippingShopRules[$ruleId]->title, $allShippingShopRules[$ruleId]->amount . ($allShippingShopRules[$ruleId]->percent ? '%' : '')) . '</td><td class="text-right" colspan="2">' . $helper->currency->display($ruleTotal, $g_currency, $c_currency) . '</td></tr>';
				}

				$body = str_ireplace($matchShipTax[2], implode("\n", $shipTaxBreakdowns), $body);
			}

			if ($foundDiscountTax)
			{
				$allShippingDiscRules = array();
				$shipDiscRuleTotals   = array();
				$shipDiscBreakdowns   = array();

				foreach ($order->get('shipping_shoprules') as $ri => $rule)
				{
					if (abs($rule->change) >= CURRENCY_PRECISION && $rule->type == 'discount')
					{
						if ($rule->parent_id > 1)
						{
							$parent      = $helper->shopRule->getItem($rule->parent_id);
							$rule->title = $parent->title;
						}

						$allShippingDiscRules[$rule->id] = $rule;
						$shipDiscRuleTotals[$rule->id]   = (isset($ruleTotals[$rule->id]) ? $ruleTotals[$rule->id] : 0) + abs($rule->change);
					}
				}

				foreach ($shipDiscRuleTotals as $ruleId => $ruleTotal)
				{
					$shipDiscBreakdowns[] = '<tr><td class="text-right shipping_discounts_breakdown" colspan="5">' . sprintf('%s Amount on Shipping (@ %s): ', $allShippingDiscRules[$ruleId]->title, $allShippingDiscRules[$ruleId]->amount . ($allShippingDiscRules[$ruleId]->percent ? '%' : '')) . '</td><td class="text-right" colspan="2">' . $helper->currency->display($ruleTotal, $g_currency, $c_currency) . '</td></tr>';
				}

				$body = str_ireplace($matchShipDiscount[2], implode("\n", $shipDiscBreakdowns), $body);
			}
		}

		$replacements = array_change_key_case($replacements, CASE_UPPER);

		foreach ($replacements as $code => $replacement)
		{
			$labelPattern = '@(%' . $code . '_LABEL_BEGIN%).*?<span>(.*?)</span>.*?(%' . $code . '_LABEL_END%)@s';
			$foundLabel   = preg_match($labelPattern, $body, $matchLabel);

			if ($foundLabel)
			{
				$search      = array($matchLabel[1], $matchLabel[2], $matchLabel[3]);
				$replace     = $replacement ? array('', $matchLabel[2], '') : array('', '', '');
				$labelOutput = str_ireplace($search, $replace, $matchLabel[0]);
				$body        = str_ireplace($matchLabel[0], $labelOutput, $body);
			}

			$body = str_ireplace('%' . $code . '%', $replacement, $body);
		}

		while ($found)
		{
			reset($products);
			$rows = array();

			$productRow    = $match[2];
			$taxRowPattern = '/(<td>%PRODUCT_TAXES_ROWS%<\/td>)/s';
			$foundTax      = preg_match($taxRowPattern, $productRow, $matchTaxRow);

			// In each set the groups are => 0:%GRID_BEGIN%, 1:DESIRED_ROW, 2:%GRID_END%
			foreach ($products as $product)
			{
				$row = trim($match[2]);

				foreach ($product as $code => $replacement)
				{
					$row = str_ireplace('%' . $code . '%', $replacement, $row);
				}

				if ($foundTax)
				{
					$row = str_ireplace($matchTaxRow[0], implode("\n", $taxRows[$product['PRODUCT_ID']]), $row);
				}

				$rows[] = $row;

				if (!empty($product['PRODUCT_SHOPRULES']) && ($context == 'com_sellacious.order.print' || $context == 'com_sellacious.order.pdf'))
				{
					$rows[] = $product['PRODUCT_SHOPRULES'];
				}
			}

			$output = str_ireplace(array($match[1], $productRow, $match[3]), array('', implode("\n", $rows), ''), $match[0]);
			$body   = str_ireplace($match[0], $output, $body);

			// Find next match after processing previous one.
			$found = preg_match($pattern, $body, $match);
		}
	}

	/**
	 * Get Status log array with shortcode replacements
	 *
	 * @param   Registry  $order
	 * @param   Registry  $params
	 * @param   int       $sellerUid
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getStatusLog($order, $params, $sellerUid = 0)
	{
		$orderId     = $order->get('id');
		$orderItems  = $this->getItems($order, $sellerUid);
		$sellerUid   = $sellerUid > 0 ? $sellerUid : null;
		$itemUids    = array_keys($orderItems);
		$statusIds   = (array) $params->get('log_status_types', array());
		$status      = $this->helper->order->getStatus($orderId, $itemUids);
		$rmaStatuses = $this->helper->rmaRequest->getRmaStatusTypes(false);
		$values      = array();

		$filter            = array(
			'list.select' => 'seller_uid',
			'list.from'   => '#__sellacious_order_status',
			'order_id'    => $orderId,
			'list.order'  => 'id ASC'
		);
		$isOrderSellerWise = (int) $this->helper->order->loadResult($filter) != 0;

		if (!$isOrderSellerWise)
		{
			$statusLog = $this->helper->order->getStatusLog($orderId, $itemUids, null, $statusIds);
		}
		else
		{
			if (in_array($status->s_type, $rmaStatuses))
			{
				$statusLog = $this->getStatusWithRma($orderId, $itemUids, $sellerUid, $statusIds, $rmaStatuses);
			}
			else
			{
				$statusLog = $this->helper->order->getStatusLog($orderId, null, $sellerUid, $statusIds);
			}
		}

		foreach ($statusLog as $status)
		{
			$log       = array();
			$user      = JFactory::getUser($status->created_by);
			$name      = $user->get('name', 'N/A');
			$orderItem = '';
			$userType  = '';

			if (isset($status->item_uid) && $status->item_uid !== '')
			{
				$orderItem = (object) $orderItems[$status->item_uid];
			}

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
			elseif ($status->created_by == $order->get('customer_uid'))
			{
				if (!$order->get('customer_uid'))
				{
					$name = $order->get('customer_name');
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
			$log['status_log_item']           = $orderItem !== '' ? $orderItem->PRODUCT_TITLE : '';
			$log['status_log_seller']         = JFactory::getUser($status->seller_uid)->get('name', '');

			$values[] = $log;
		}

		return $values;
	}

	/**
	 * Get order status log with RMA status
	 *
	 * @param   int              $orderId
	 * @param   string|string[]  $itemUids
	 * @param   int              $sellerUid
	 * @param   int|int[]        $statusIds
	 * @param   string[]         $rmaStatuses
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getStatusWithRma($orderId, $itemUids, $sellerUid, $statusIds, $rmaStatuses)
	{
		$statusIds    = is_array($statusIds) ? $statusIds : array($statusIds);
		$rmaStatusLog = array();

		if (count($statusIds))
		{
			$filter                 = array(
				'list.select' => 'type',
				'list.from'   => '#__sellacious_statuses',
				'id'          => $statusIds,
				'type'        => $rmaStatuses,
			);
			$filteredRmaStatusTypes = $this->helper->order->loadColumn($filter);
			$itemWiseRmaStatusIds   = $this->helper->order->getStatusIds($filteredRmaStatusTypes, null, 'product', false);
			$statusIds              = array_merge($statusIds, $itemWiseRmaStatusIds);
		}

		if (!is_null($sellerUid))
		{
			$rmaStatusLog = $this->helper->order->getStatusLog($orderId, $itemUids, null, $statusIds);
		}

		$orderBy = array('a.item_uid DESC', 'a.created DESC', 'a.id DESC');

		return array_merge($rmaStatusLog, $this->helper->order->getStatusLog($orderId, null, $sellerUid, $statusIds, $orderBy));
	}

	/**
	 * Method to parse text for matches found in the pattern
	 *
	 * @param   string  $pattern
	 * @param   string  $text
	 * @param   array   $value
	 *
	 * @since   2.4.0
	 */
	protected function parseLoop($pattern, &$text, $value)
	{
		$found = preg_match($pattern, $text, $match);

		while ($found)
		{
			reset($value);
			$rows = array();

			foreach ($value as $items)
			{
				$row = trim($match[2]);

				foreach ($items as $key => $item)
				{
					$row = str_replace('%' . strtoupper($key) . '%', $items[$key], $row);
				}

				$rows[] = $row;
			}

			$output = str_ireplace(array($match[1], $match[2], $match[3]), array('', implode("\n", $rows), ''), $match[0]);
			$text   = str_ireplace($match[0], $output, $text);

			// Find next match after processing previous one.
			$found = preg_match($pattern, $text, $match);
		}
	}

	/**
	 * Method to add replacement for sellerwise total weight
	 *
	 * @param   Registry  $order
	 * @param   string    $body
	 * @param   array     $data
	 * @param   int       $sellerUid
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processSellerwiseWeight($order, &$body, &$data, $sellerUid = null)
	{
		$weights = array();
		$units   = array();
		$sellers = $this->helper->order->getSellers($order->get('id'));

		foreach ($order->get('items') as $item)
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

					$array[] = array_change_key_case($item, CASE_UPPER);
				}
			}

			$pattern = '@(%SELLER_TOTAL_WEIGHT_GRID_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%SELLER_TOTAL_WEIGHT_GRID_END%)@s';

			$this->parseLoop($pattern, $body, $array);
		}
	}

	/**
	 * Method to add replacement for seller total
	 *
	 * @param   Registry  $order
	 * @param   string    $body
	 * @param   array     $data
	 * @param   int       $sellerUid
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processSellerTotals($order, &$body, &$data, $sellerUid = null)
	{
		$sellerTotals = array();
		$orderId      = $order->get('id');
		$sellers      = $this->helper->order->getSellers($order->get('id'));
		$c_currency   = $this->helper->currency->current('code_3');

		foreach ($order->get('items') as $item)
		{
			if (!isset($sellerTotals[$item->seller_uid]))
			{
				$sellerTotals[$item->seller_uid] = 0.0;
			}

			$sellerTotals[$item->seller_uid] += (float) $item->basic_price * $item->quantity;
			$sellerTotals[$item->seller_uid] += (float) $item->tax_amount * $item->quantity;
			$sellerTotals[$item->seller_uid] -= (float) $item->discount_amount * $item->quantity;
		}

		foreach ($sellerTotals as $sUid => $sellerTotal)
		{
			// Add shipping to totals
			$sellerTotals[$sUid] += $this->helper->order->getSellerShippingRate($orderId, $sUid);

			// Include coupon discount in total if seller owned
			if ($coupon = $order->get('coupon'))
			{
				$sellerTotals[$sUid] = $sellerTotals[$sUid] - $coupon->amount;
			}
		}

		if ($sellerUid)
		{
			$orderItems = $this->getItems($order, $sellerUid);
			$commission = $this->helper->order->getGlobalCommission($orderItems);
			$total      = isset($sellerTotals[$sellerUid]) ? $this->helper->cart->getRoundedTotal($sellerTotals[$sellerUid]) : '';

			$data['seller_commission']               = $total ? $this->helper->currency->display($commission, $order->get('currency'), $c_currency, null, 2) : '';
			$data['seller_total']                    = $total ? $this->helper->currency->display($total, $order->get('currency'), $c_currency, null, 2) : '';
			$data['seller_total_without_commission'] = $total ? $this->helper->currency->display($total - $commission, $order->get('currency'), $c_currency, null, 2) : '';
		}
		elseif ($sellerTotals)
		{
			$displayData = array();

			foreach ($sellers as $seller)
			{
				if (isset($sellerTotals[$seller->seller_uid]))
				{
					$orderItems    = $this->getItems($order, $seller->seller_uid);
					$commission    = $this->helper->order->getGlobalCommission($orderItems);
					$sellerName    = isset($seller->company_name) ? $seller->company_name : $seller->seller_name;
					$total         = $this->helper->cart->getRoundedTotal($sellerTotals[$seller->seller_uid]);
					$item          = array(
						'st_seller_name'                     => $sellerName,
						'st_seller_commission'               => $this->helper->currency->display($commission, $order->get('currency'), $c_currency, null, 2),
						'st_total_amount'                    => $this->helper->currency->display($total, $order->get('currency'), $c_currency, null, 2),
						'st_total_amount_without_commission' => $this->helper->currency->display($total - $commission, $order->get('currency'), $c_currency, null, 2)
					);
					$displayData[] = array_change_key_case($item, CASE_UPPER);
				}
			}

			$pattern = '@(%SELLER_TOTAL_GRID_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%SELLER_TOTAL_GRID_END%)@s';
			$this->parseLoop($pattern, $body, $displayData);
		}
	}

	/**
	 * Method to add replacements for shipping related data
	 *
	 * @param   Registry  $order
	 * @param   string    $body
	 * @param   array     $data
	 * @param   int       $sellerUid
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processShippingData($order, &$body, &$data, $sellerUid = null)
	{
		$c_currency  = $this->helper->currency->current('code_3');
		$orderParams = new Registry($order->get('params'));
		$orderItems  = $this->getItems($order, $sellerUid);

		$sellerwiseShipping = array();

		if ($sellerShippingRules = $order->get('seller_shipping_rules'))
		{
			$sellerShippingRules = new Registry($sellerShippingRules);
			$productSelectShip   = $orderParams->get('product_select_shipping', 0);

			if ($productSelectShip)
			{
				if ($sellerUid)
				{
					$seller_shipping_total = 0.00;
					$sItems                = (array) $sellerShippingRules->get($sellerUid);

					foreach ($sItems as $itemUid => $sItem)
					{
						$sellerShipTotal         = $sItem->total;
						$sellerCfg               = new Registry($sItem->config);
						$sellerNotes             = $sellerCfg->get('notes', '');
						$sellerDesc              = $sellerCfg->get('description', '');
						$sellerZeroShippingTitle = $sellerCfg->get('zero_shipping_method_text', '');

						$seller_shipping_total += $sellerShipTotal;
						$sellerwiseShipping[]  = array(
							'sellerwise_shipping_seller_name'      => $sItem->sellerName,
							'sellerwise_shipping_product_title'    => isset($orderItems[$itemUid]['PRODUCT_TITLE']) ? $orderItems[$itemUid]['PRODUCT_TITLE'] : '',
							'sellerwise_shipping_rule_title'       => $sellerShipTotal ? $sItem->ruleTitle : $sellerZeroShippingTitle,
							'sellerwise_shipping_rule_total'       => $this->getSellerWiseShipping($order, $sellerCfg, $sellerShipTotal),
							'sellerwise_shipping_rule_notes'       => $sellerNotes,
							'sellerwise_shipping_rule_description' => $sellerDesc
						);
					}

					$data['seller_shipping_total'] = $this->helper->currency->display($seller_shipping_total, $order->get('currency'), $c_currency, null, 2);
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
								'sellerwise_shipping_product_title'    => isset($orderItems[$itemUid]['PRODUCT_TITLE']) ? $orderItems[$itemUid]['PRODUCT_TITLE'] : '',
								'sellerwise_shipping_rule_title'       => $sellerShipTotal ? $sItem->ruleTitle : $sellerZeroShippingTitle,
								'sellerwise_shipping_rule_total'       => $this->getSellerWiseShipping($order, $sellerCfg, $sellerShipTotal),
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
					$data['seller_shipping_total']       = $this->getSellerWiseShipping($order, $sellerCfg, $sellerShipTotal);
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
							'sellerwise_shipping_rule_total'       => $this->getSellerWiseShipping($order, $sellerCfg, $sellerShipTotal),
							'sellerwise_shipping_rule_notes'       => $sellerNotes,
							'sellerwise_shipping_rule_description' => $sellerDesc
						);
					}
				}
			}
		}

		$pattern = '@(%SELLERWISE_SHIPPING_GRID_BEGIN%).*?<tbody>(.*?)</tbody>.*?(%SELLERWISE_SHIPPING_GRID_END%)@s';
		$this->parseLoop($pattern, $body, $sellerwiseShipping);

		$shippingParams         = new Registry($order->get('shipping_params'));
		$shippingParams         = $shippingParams->toArray();
		$customerShippingParams = [];

		foreach ($shippingParams as $param)
		{
			$param = new Registry($param);

			if (($param->get('filled_by', 'customer'))  == 'customer')
			{
				$customerShippingParams[] = $param;
			}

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
		}

		$data['shipping_params'] = $this->buildHtml($customerShippingParams, 'shipping_params');
	}

	/**
	 * Method to add replacements for order status shipment related data
	 *
	 * @param   Registry  $order
	 * @param   array     $data
	 * @param   int       $sellerUid
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processShipmentDetails($order, &$data, $sellerUid = null)
	{
		$orderId    = $order->get('id');
		$password   = substr($order->get('cart_hash'), 0, 8);
		$orderUrl   = JUri::root() . 'index.php?option=com_sellacious&view=order&id=' . $order->get('id') . '&secret=' . $password;
		$orderItems = $this->getItems($order, $sellerUid);
		$sellerUid  = $sellerUid > 0 ? $sellerUid : null;
		$itemUids   = array_keys($orderItems);
		$status     = $this->helper->order->getStatus($orderId, $itemUids);

		// If Item status is available
		if ($status->id)
		{
			$log = $this->helper->order->getStatusLog($orderId, $itemUids);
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
				if ($fieldValue->field_type === 'color')
				{
					$value = sprintf('<span style="color: %1$s; font-weight: bold;">%1$s</span>', $fieldValue->value);
				}
				elseif ($fieldValue->html === '')
				{
					$value = $fieldValue->value;
				}
				else
				{
					$value = $fieldValue->html;
				}

				if (is_string($value) && (trim($value) !== '' && trim($value) !== '–'))
				{
					$key        = 'shipment_' . str_replace('-', '_', $field);
					$data[$key] = $value;
				}
			}
		}
		else
		{
			// Order URL will be Shipment tracking URL if its is not available
			$data['shipment_tracking_url'] = $orderUrl;
		}
	}

	/**
	 * Method to get seller wise shipping with notes (if applicable)
	 *
	 * @param   Registry  $order            Order object
	 * @param   Registry  $sellerCfg        Seller-wise shipping config
	 * @param   float     $sellerShipTotal  Total shipping amount
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getSellerWiseShipping($order, $sellerCfg, $sellerShipTotal)
	{
		$c_currency     = $this->helper->currency->current('code_3');
		$sellerZeroText = $sellerCfg->get('zero_shipping_text');
		$sellerNotes    = $sellerCfg->get('notes');
		$indicator      = $sellerNotes ? '<span style="color: red;">*</span>' : '';
		$sellerShipAmnt = $this->helper->currency->display($sellerShipTotal, $order->get('currency'), $c_currency, null, 2);
		$sellerShipAmnt = $sellerShipTotal < CURRENCY_PRECISION && $sellerZeroText ? $sellerZeroText : $sellerShipAmnt;

		return $sellerShipAmnt . $indicator;
	}

	/**
	 * Get all data from the given order for template replacements.
	 *
	 * @param   Registry  $order
	 * @param   int       $sellerUid
	 *
	 * @return  array
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	protected function getItems($order, $sellerUid = null)
	{
		static $cache = null;

		$items    = $order->get('items');
		$itemUids = ArrayHelper::getColumn($items, 'item_uid');
		$key      = md5(implode(',', $itemUids)) . ($sellerUid ? '_' . $sellerUid : '');

		if (isset($cache[$key]))
		{
			return $cache[$key];
		}

		$orderId = $order->get('id');

		$products   = array();
		$helper     = SellaciousHelper::getInstance();
		$config     = ConfigHelper::getInstance('com_sellacious');
		$dispatcher = $helper->core->loadPlugins();

		$currency   = $order->get('currency');
		$c_currency = $helper->currency->current('code_3');
		$base       = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$dateFormat = $config->get('invoice_date_format', 'F d, Y h:i A');

		if ($sellerUid)
		{
			$items = array_filter($items, function ($item) use ($sellerUid) {
				return $item->seller_uid == $sellerUid;
			});
		}

		$lineNumber = 1;

		foreach ($items as $item)
		{
			$images = $helper->product->getImages($item->product_id, $item->variant_id);

			foreach ($images as &$image)
			{
				$validUrl = $this->helper->core->isValidUrl($image);

				if (!@getimagesize($validUrl ? $image : $base . $image))
				{
					$image = $this->helper->media->getBlankImage(true);
				}
			}

			$seller     = new Sellacious\Seller($item->seller_uid);
			$sellerProp = new Registry($seller->getAttributes());

			$item_uid = $item->item_uid;

			$item_params                    = new Registry($item->params);
			$item_zero_shipping_text        = $item_params->get('shipping_config.zero_shipping_text', '');
			$item_zero_shipping_method_text = $item_params->get('shipping_config.zero_shipping_method_text', '');
			$item_ship_notes                = $item_params->get('shipping_config.notes', '');
			$item_ship_description          = $item_params->get('shipping_config.description', '');
			$indicator                      = $item_ship_notes ? '<span style="color: red;">*</span>' : '';
			$shipping                       = '';
			$shipping_rule                  = '';

			if ($item->shipping_amount > 0)
			{
				$shipping      = $helper->currency->display($item->shipping_amount, $currency, $c_currency);
				$shipping_rule = JText::sprintf('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SHIPPING_RULE', $item->shipping_rule);
			}
			elseif ($item->shipping_rule)
			{
				$shipping      = $item_zero_shipping_text ?: JText::_('COM_SELLACIOUS_ORDER_SHIPPING_COST_FREE');
				$shipping_rule = $item_zero_shipping_method_text;
			}

			$log = $helper->order->getStatusLog($orderId, $item_uid);

			if (empty($log))
			{
				$log = $helper->order->getStatusLog($orderId, null, $item->seller_uid);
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

			if ($record->created_by == $order->get('customer_uid'))
			{
				$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER');
				$status_creator      = $order->get('customer_name');
			}
			elseif ($record->created_by == $item->seller_uid)
			{
				$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_SELLER');
				$status_creator      = $item->seller_company ?: $item->seller_name;
			}
			else
			{
				$user = JFactory::getUser($record->created_by);

				if (AccessHelper::allow('app.manage'))
				{
					$status_creator_role = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_ADMIN');
				}
				else
				{
					$status_creator_role = JText::sprintf('COM_SELLACIOUS_ORDER_USERTYPE_UNKNOWN', $user->get('name', 'N/A'));
				}

				$status_creator = $user->get('name', 'N/A');
			}

			// Total Tax Percentages
			$totalTaxRates = array();
			$statuses      = $this->helper->order->getStatusLog($item->order_id, $item_uid);

			foreach ($item->shoprules as $ri => $rule)
			{
				if (abs($rule->change) >= CURRENCY_PRECISION && $rule->type == 'tax' && isset($rule->rule_class) && $rule->percent)
				{
					$totalTaxRates[$rule->rule_class->alias] = (isset($totalTaxRates[$rule->rule_class->alias]) ? $totalTaxRates[$rule->rule_class->alias] : 0) + $rule->amount;
				}
			}

			$totalTaxRate = array_sum($totalTaxRates);

			$params = new Registry($item->params);

			$productImage = reset($images);
			$validUrl     = $this->helper->core->isValidUrl($productImage);

			$total_weight = 0;

			if (isset($item->dimension, $item->dimension->weight))
			{
				$wt = UnitHelper::parse($item->dimension->weight, UnitType::MASS);

				if ($wt)
				{
					$wt->setValue($wt->getValue() * $item->quantity);

					$total_weight = $wt->format(2);
				}
			}

			$productDetail = $this->getProductDetail($item->product_id);

			$product = array(
				'line_number'                       => $lineNumber,
				'product_id'                        => $item->product_id,
				'product_title'                     => $item->product_title . ($item->variant_title ? ' - ' . $item->variant_title : ''),
				'product_introtext'                 => $productDetail ? $productDetail->introtext : '',
				'product_sku'                       => $item->local_sku . ($item->variant_sku ? ' - ' . $item->variant_sku : ''),
				'product_quantity'                  => $this->helper->product->formatStock($item->quantity),
				'product_quantity_title'            => $params->get('quantity_title', JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY')),
				'product_seller'                    => $sellerProp->get('store', $item->seller_company ?: $item->seller_name),
				'product_seller_name'               => $item->seller_name ?: null,
				'product_seller_username'           => $sellerProp->get('username'),
				'product_seller_email'              => $item->seller_email ?: null,
				'product_seller_store'              => $sellerProp->get('store'),
				'product_seller_company'            => $item->seller_company ?: null,
				'product_seller_code'               => $item->seller_code ?: null,
				'product_seller_contact'            => $sellerProp->get('mobile'),
				'product_manufacturer_title'        => $item->manufacturer_title,
				'product_listing_type'              => $item->product_listing_type,
				'product_price_amount'              => $item->basic_price,
				'product_price'                     => $helper->currency->display($item->basic_price, $currency, $c_currency, null, 2),
				'product_price_total'               => $this->helper->currency->display($item->basic_price * $item->quantity, $currency, null, null, 2),
				'product_tax'                       => is_numeric($item->tax_amount) ? $helper->currency->display($item->tax_amount, $currency, $c_currency, null, 2) : $item->tax_amount,
				'product_discount'                  => $helper->currency->display($item->discount_amount, $currency, $c_currency, null, 2),
				'product_sales_price'               => $helper->currency->display($item->sales_price, $currency, $c_currency, null, 2),
				'product_subtotal'                  => $helper->currency->display($item->sub_total + $item->shipping_amount, $currency, $c_currency, null, 2),
				'product_subtotal_ex_tax'           => $helper->currency->display($item->basic_price * $item->quantity, $currency, $c_currency, null, 2),
				'product_total_tax_rate'            => sprintf('%s %%', $totalTaxRate),
				'product_shipping'                  => $shipping . $indicator,
				'product_shipping_notes'            => $item_ship_notes,
				'product_shipping_description'      => $item_ship_description,
				'product_shipping_rule'             => $shipping_rule,
				'product_sum_weight'                => $total_weight,
				'product_image'                     => $validUrl ? $productImage : $base . $productImage,
				'product_seller_uid'                => $item->seller_uid,
				'product_status_old'                => $status_old,
				'product_status_old_notes'          => $status_old_notes,
				'product_status_old_customer_notes' => $status_old_customer_notes,
				'product_status_new'                => $status_new,
				'product_status_new_notes'          => $status_new_notes,
				'product_status_new_customer_notes' => $status_new_customer_notes,
				'product_status_creator'            => $status_creator,
				'product_status_creator_role'       => $status_creator_role,
				'product_status_created_date'       => JHtml::_('date', $record->created, $dateFormat),
				'product_status_log'                => $this->buildHtml($statuses, 'item_statuses'),
			);

			$dispatcher->trigger('onParseProductRow', array('com_sellacious.templates.product', $item, &$product));

			// Product specifications
			$specs  = (object) $item->specifications;
			$fields = $this->helper->field->getFields('product', true);

			foreach ($fields as $field)
			{
				$alias = $field->alias;

				if (isset($specs->$alias))
				{
					$product['f-' . $alias] = $specs->$alias;
				}
				else
				{
					$product['f-' . $alias] = '';
				}
			}

			$products[$item_uid] = array_change_key_case($product, CASE_UPPER);

			$lineNumber++;
		}

		return $cache[$key] = $products;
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

		$product = $this->helper->product->loadObject(array(
			'list.select' => 'a.introtext',
			'id' 	      => $productId
		));

		return $products[$productId] = $product;
	}

	/**
	 * Build render-able layout from form field data array
	 *
	 * @param   array   $displayData
	 * @param   string  $layout
	 *
	 * @return  string
	 *
	 * @since   1.7.0
	 */
	protected function buildHtml($displayData, $layout)
	{
		ob_start();
		include JPluginHelper::getLayoutPath($this->_type, $this->_name, $layout);

		return ob_get_clean();
	}
}
