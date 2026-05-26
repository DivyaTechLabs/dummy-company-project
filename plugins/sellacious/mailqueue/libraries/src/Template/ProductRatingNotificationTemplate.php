<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Bhavika Matariya <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JHtml;
use JLog;
use Joomla\Event\AbstractEvent;
use JRoute;
use JText;
use JUri;
use Sellacious\Seller;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class ProductRatingNotificationTemplate extends AbstractNotificationTemplate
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
	 * Rating object
	 *
	 * @var   object
	 *
	 * @since  2.4.0
	 */
	protected $orderItems;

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
		$this->helper     = SellaciousHelper::getInstance();
		$this->orderItems = $event->getArgument('orderItems');
	}

	/**
	 * Get a list of recipients of given type based on the event,
	 * For guest users we can only promise of having email and/or phone
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @since   2.4.0
	 */
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'self')
		{
			if ($this->orderItems->customer_uid)
			{
				return array($this->orderItems->customer_uid);
			}
			else
			{
				// For guest users
				$recipient        = new stdClass();
				$recipient->email = $this->orderItems->customer_email;
				$recipient->name  = $this->orderItems->customer_name;

				return array($recipient);
			}
		}

		if ($type == 'seller')
		{
			if ($this->orderItems->seller_uid)
			{
				return array($this->orderItems->seller_uid);
			}
		}

		return array();
	}

	/**
	 * Load the list data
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
			$customerName = isset($this->orderItems->customer_uid) && $this->orderItems->customer_uid > 0 ? JFactory::getUser($this->orderItems->customer_uid)->name : '';

			$data = array(
				'customer_name'     =>  $customerName ?: (isset($this->orderItems->customer_name) ? $this->orderItems->customer_name : ''),
				'seller_name'       => isset($this->orderItems->seller_uid) ? JFactory::getUser($this->orderItems->seller_uid)->name : '',
				'site_absolute_url' => JUri::root(),
			);

			$data['grid_begin'] = $this->getProductsGrid($this->orderItems->items);
			$data['grid_end']   = '';

			$obj = (object) $data;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Method to get items grid
	 *
	 * @param   array  $items  Order items
	 *
	 * @return  array
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function getProductsGrid($items)
	{
		$base       = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$dispatcher = $this->helper->core->loadPlugins();
		$products   = array();

		foreach ($items as $item)
		{
			$this->helper->product->parseCode($item['item_uid'], $product_id, $variant_id, $seller_id);

			$images     = $this->helper->product->getImages($product_id, $variant_id);
			$product    = $this->helper->product->getItem($product_id);
			$variant    = $this->helper->variant->getItem($variant_id);
			$seller     = new Seller($seller_id);
			$sellerProp = $seller->getAttributes();
			$userDetail = '';

			if (isset($item['customer_details']) && !empty($item['customer_details']))
			{
				$userDetail = implode(", ", $item['customer_details']);
			}

			$imageUrl = reset($images);
			$validUrl = $this->helper->core->isValidUrl($imageUrl);
			$imageUrl = $validUrl ? $imageUrl : $base . $imageUrl;

			$product = array(
				'customer_detail' => $userDetail,
				'product_name'    => $product->title . ($variant->title ? ' - ' . $variant->title : ''),
				'seller_company'  => $sellerProp['company'] ?: $sellerProp['username'],
				'product_image'   => '<img src="' . $imageUrl . '" style="width:42px; height:42px" />',
				'product_url'     => JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $item['item_uid']),
			);

			$dispatcher->trigger('onLoadTemplateValues', array($this, 'com_sellacious.order.item', $item, &$product));

			$products[] = $product;
		}

		return $products;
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
		return 'product_rating_notification';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('customer_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_CUSTOMER_NAME'), ''));
		$this->addVariable(new TemplateVariable('seller_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_SELLER_NAME'), ''));
		$this->addVariable(new TemplateVariable('site_absolute_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_SITE_ABSOLUTE_URL'), ''));
		$this->addVariable(new ItemsGridVariable('grid_begin', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('customer_detail', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_CUSTOMER_DETAIL'), ''));
		$this->addVariable(new TemplateVariable('product_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_PRODUCT_NAME'), ''));
		$this->addVariable(new TemplateVariable('product_image', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_PRODUCT_IMAGE'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('seller_company', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_SELLER_COMPANY'), ''));
		$this->addVariable(new TemplateVariable('grid_end', JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SHORTCODE_GRID_END'), ''));
	}
}
