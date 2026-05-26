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
use JLog;
use Joomla\Event\AbstractEvent;
use JRoute;
use JText;
use JUri;
use Sellacious\Seller;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;
use Sellacious\Product as ProductObject;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class AbandonedCartNotificationTemplate extends AbstractNotificationTemplate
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
	 * CartItem array
	 *
	 * @var   array
	 *
	 * @since  2.4.0
	 */
	protected $cartItems;

	/**
	 * Customer Id
	 *
	 * @var   int
	 *
	 * @since  2.4.0
	 */
	protected $customerId;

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
		$this->cartItems  = $event->getArgument('cartItems');
		$this->customerId = $event->getArgument('customerId');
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
			if ($this->customerId)
			{
				return array($this->customerId);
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
			$data = array(
				'customer_name'     => JFactory::getUser($this->customerId)->name,
				'site_absolute_url' => JUri::root(),
			);

			$data['grid_begin'] = $this->getCartProductsGrid($this->cartItems);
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
	 * Method to get cart items grid
	 *
	 * @param   array  $items  Cart items
	 *
	 * @return  array
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function getCartProductsGrid($items)
	{
		$me         = JFactory::getUser();
		$base       = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$dispatcher = $this->helper->core->loadPlugins();
		$g_currency = $this->helper->currency->getGlobal('code_3');
		$u_currency = $this->helper->currency->forUser($me->id, 'code_3');
		$products   = array();

		foreach ($items as $item)
		{
			$this->helper->product->parseCode($item->item_uid, $product_id, $variant_id, $seller_id);

			$images     = $this->helper->product->getImages($product_id, $variant_id);
			$product    = $this->helper->product->getItem($product_id);
			$variant    = $this->helper->variant->getItem($variant_id);
			$seller     = new Seller($seller_id);
			$sellerProp = $seller->getAttributes();

			$productObj = new ProductObject($product_id, $variant_id, $seller_id);
			$price      = $productObj->getPrice($seller_id);
			$prPrice    = ($price->product_price + $price->variant_price) * $item->quantity;
			$user       = JFactory::getUser($item->user_id);
			$imageUrl   = reset($images);
			$validUrl   = $this->helper->core->isValidUrl($imageUrl);
			$imageUrl   = $validUrl ? $imageUrl : $base . $imageUrl;

			$product = array(
				'customer_detail'  => $user->name . ' (' . $user->email . ')',
				'product_title'    => $product->title . ($variant->title ? ' - ' . $variant->title : ''),
				'product_quantity' => $item->quantity,
				'product_seller'   => $sellerProp['company'] ?: $sellerProp['username'],
				'product_price'    => $this->helper->currency->display($prPrice, $g_currency, $u_currency),
				'product_image'    => '<img src="' . $imageUrl . '" style="width:42px; height:42px" />',
				'product_url'      => JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $item->item_uid),
				'days_passed'      => $item->days . ' Days',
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
		return 'abandoned_cart_notification';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('customer_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CUSTOMER_NAME'), ''));
		$this->addVariable(new TemplateVariable('site_absolute_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_SITE_ABSOLUTE_URL'), ''));
		$this->addVariable(new ItemsGridVariable('grid_begin', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('customer_detail', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_CUSTOMER_DETAIL'), ''));
		$this->addVariable(new TemplateVariable('product_title', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_TITLE'), ''));
		$this->addVariable(new TemplateVariable('product_image', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_IMAGE'), ''));
		$this->addVariable(new TemplateVariable('product_url', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_URL'), ''));
		$this->addVariable(new TemplateVariable('product_quantity', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_QUANTITY'), ''));
		$this->addVariable(new TemplateVariable('product_price', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_PRICE'), ''));
		$this->addVariable(new TemplateVariable('product_seller', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_SELLER'), ''));
		$this->addVariable(new TemplateVariable('days_passed', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_PRODUCT_DAYS_PASSED'), ''));
		$this->addVariable(new TemplateVariable('grid_end', JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_SHORTCODE_CART_GRID_END'), ''));
	}
}
