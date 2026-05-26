<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
namespace Sellacious;

defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Cart\Item\Internal;
use Sellacious\Config\ConfigHelper;
use Sellacious\Shipping\ShippingQuote;

/**
 * Sellacious Cart Object.
 *
 * @since  1.4.5
 */
class Cart
{
	/**
	 * Cart instances container.
	 *
	 * @var    static[]
	 *
	 * @since  1.4.5
	 */
	protected static $instances = array();

	/**
	 * Sellacious application helper object.
	 *
	 * @var    \SellaciousHelper
	 *
	 * @since  1.4.5
	 */
	protected $helper;

	/**
	 * The user to which this cart object is assigned
	 *
	 * @var    \JUser
	 *
	 * @since  1.4.5
	 */
	protected $user;

	/**
	 * The IP address of the user to which this cart is assigned
	 *
	 * @var    string
	 *
	 * @since  1.4.5
	 */
	public $remoteIp;

	/**
	 * The cart storage handler to save and retrieve the cart in the storage locations such as db, session, file etc.
	 *
	 * @var    Cart\Storage
	 *
	 * @since  1.4.5
	 */
	protected $storage;

	/**
	 * Cart configuration options.
	 *
	 * @var    Registry
	 *
	 * @since  1.4.5
	 */
	protected $options;

	/**
	 * The decorated object as value container to this cart.
	 *
	 * @var    Registry
	 *
	 * @since  1.4.5
	 */
	protected $registry;

	/**
	 * Cart items list.
	 *
	 * @var    Cart\Item[]
	 *
	 * @since  1.4.5
	 */
	protected $items = array();

	/**
	 * Cart sellers list.
	 *
	 * @var    Cart\Seller[]
	 *
	 * @since  2.4.0
	 */
	protected $sellers = array();

	/**
	 * Applied shoprules to the cart as a whole
	 *
	 * @var    \stdClass[]
	 *
	 * @since  1.4.5
	 */
	protected $shoprules;

	/**
	 * List of available shipping quotes for this item
	 *
	 * @var    ShippingQuote[]
	 *
	 * @since  1.4.5
	 */
	protected $shipQuotes;

	/**
	 * Selected shipping quote's id
	 *
	 * @var    string
	 *
	 * @since  1.4.5
	 */
	protected $shipQuoteId;

	/**
	 * List of available seller-wise shipping quotes for this item
	 *
	 * @var    ShippingQuote[]
	 *
	 * @since  2.4.0
	 */
	protected $sellerShipQuotes;

	/**
	 * Selected seller-wise shipping quote ids
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $sellerShipQuoteIds = array();

	/**
	 * The shipping cost object
	 *
	 * @var    ShippingQuote
	 *
	 * @since  1.4.5
	 */
	protected $shipping;

	/**
	 * The cart messages
	 *
	 * @var    \stdClass
	 *
	 * @since  1.5.1
	 */
	protected $messages;

	/**
	 * Private Constructor - use getInstance() to create an instance.
	 *
	 * @param   int    $userId   There can be more that one cart active, each object identified by the user id.
	 * @param   array  $options  Configuration options for the cart instance
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	private function __construct($userId, $options)
	{
		$this->helper  = \SellaciousHelper::getInstance();
		$this->user    = \JFactory::getUser($userId);
		$this->options = new Registry($options);

		$config   = ConfigHelper::getInstance('com_sellacious');
		$currency = $this->helper->currency->getGlobal('code_3');

		$this->options->def('token_expiry', 60 * 60 * 24 * 7);
		$this->options->def('currency', $currency);
		$this->options->def('itemised_shipping', $config->get('itemised_shipping', \SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT));
		$this->options->def('product_select_shipping', $config->get('product_select_shipping', 1));
		$this->options->def('frontend_stock_check', (bool) $config->get('frontend_stock_check', true));
		$this->options->def('flat_shipping', $config->get('shipped_by') == 'shop' && $config->get('flat_shipping', 0));
		$this->options->def('storage', 'database');
		$this->options->set('user_id', $this->user->id);

		$this->storage = Cart\Storage::getInstance($this, $this->options->get('storage'));

		if (!$this->options->get('token'))
		{
			$token = $this->testToken();

			/**
			 * If we do not have a cart id here, we'll generate one.
			 * If it exists in the cart then the options should be updated by the storage handler.
			 */
			$this->options->set('token', $token ?: $this->genToken());
		}

		$this->registry = $this->storage->load();

		$this->getItems(true);

		// Handle guest checkout settings
		if ($this->user->guest)
		{
			$email = $this->getParam('guest_checkout_email');

			$this->user->set('name', $email);
			$this->user->set('username', $email);
			$this->user->set('email', $email);
		}
		else
		{
			$this->setParam('guest_checkout', false);
		}

		// Todo: Somehow this should be done in the Cart Storage class itself.
		$this->shipQuotes         = (array) $this->registry->get('ship_quotes');
		$this->shipQuoteId        = (string) $this->registry->get('ship_quote_id');
		$this->sellerShipQuotes   = (array) $this->registry->get('seller_ship_quotes');
		$this->sellerShipQuoteIds = (array) $this->registry->get('seller_ship_quote_ids');
	}

	/**
	 * Get cart object instance for the selected user
	 *
	 * @param   int    $userId   The user for which the cart object will be instantiated. Defaults to current user
	 * @param   array  $options  Configuration options for the cart instance
	 *
	 * @return  static
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public static function getInstance($userId, $options = array())
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('disable_checkout'))
		{
			throw new \Exception(\JText::_('COM_SELLACIOUS_CART_CHECKOUT_DISABLED_MESSAGE'));
		}

		$user = \JFactory::getUser($userId);
		$id   = 'com_sellacious.cart.' . ($user->id ?: 'guest');

		$token = ArrayHelper::getValue($options, 'token');

		// If user is guest and token is available, add it to the id
		if (!$user->id && $token)
		{
			$id = $id . '_' . strtolower(str_replace('-', '_', $token));
		}

		if (empty(self::$instances[$id]))
		{
			self::$instances[$id] = new static($user->id, $options);
		}

		return self::$instances[$id];
	}

	/**
	 * Get the currently defined cart token value.
	 * This is persistent at least for a complete checkout cycle or user session whichever is shorter.
	 *
	 * @since   1.4.5
	 */
	public function getId()
	{
		return $this->options->get('token');
	}

	/**
	 * Checkout this cart as some other user
	 *
	 * @param   int  $userId  The user to which assign this cart
	 *
	 * @throws  \Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function setCheckoutAs($userId)
	{
		$this->registry->set('checkout_as', $userId);

		$this->commit(true);
	}

	/**
	 * Check for cookie stored token and assign the cart to the logged in user
	 *
	 * @return  string
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	protected function testToken()
	{
		$token = $this->cookie();

		if ($this->user->guest)
		{
			// Generate new cookie token for guest if not already present
			$token = $token ?: $this->genToken();
			$token = $this->cookie($token);
		}
		elseif ($token)
		{
			if ($this->storage->assign($token))
			{
				$this->cookie(null);
			}
		}

		return $token;
	}

	/**
	 * Set or retrieve token from cookie.
	 *
	 * @param   bool|string  $token  FALSE = just read current value if any,
	 *                               NULL  = Delete the cookie,
	 *                               STRING (non false'y) = Set the cookie to this value.
	 *
	 * @return  string
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	protected function cookie($token = false)
	{
		$app = \JFactory::getApplication();

		// fixme: This is a workaround for when cart is being called through Cli (which causes issue in JUri call below), need to find a better way later
		if ($app->isClient('cli'))
		{
			return null;
		}

		$path = \JUri::root(true) ?: '/';

		if ($token === null)
		{
			$app->input->cookie->set('sellacious_cart_token', $token, 1, $path);
		}
		elseif ($token)
		{
			$expiry = time() + $this->options->get('token_expiry');

			$app->input->cookie->set('sellacious_cart_token', $token, $expiry, $path);
		}
		else
		{
			$token = $app->input->cookie->getString('sellacious_cart_token');
		}

		return $token;
	}

	/**
	 * Get a fully qualified objects list of items in the cart
	 *
	 * @param   bool  $reset
	 *
	 * @return  Cart\Item[]
	 *
	 * @since   1.4.5
	 */
	public function getItems($reset = false)
	{
		if ($reset || empty($this->items))
		{
			$items = $this->storage->loadItems();

			foreach ($items as $item)
			{
				$item->setCart($this, true);
			}

			$this->items = $items;
		}

		return $this->items;
	}

	/**
	 * Get a list of sellers in the cart
	 *
	 * @return  \Sellacious\Cart\Seller[]
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function getSellers()
	{
		if (empty($this->sellers))
		{
			$items = $this->getItems();

			foreach ($items as $item)
			{
				$sellerUid = $item->getProperty('seller_uid');

				if ($item instanceof \Sellacious\Cart\Item\Internal && $sellerUid && $item->state == 1)
				{
					if (!isset($this->sellers[$sellerUid]))
					{
						$seller     = new Cart\Seller($sellerUid, $this);
						$sellerName = $item->getProperty('seller_name');
						$sellerName = $item->getProperty('seller_store') ?: ($item->getProperty('seller_company') ?: $sellerName);

						$seller->setSellerName($sellerName);
						$seller->setQuantity((int) $item->getQuantity());

						$this->sellers[$sellerUid] = $seller;
					}
					else
					{
						$quantity = $this->sellers[$sellerUid]->getQuantity() + (int) $item->getQuantity();

						$this->sellers[$sellerUid]->setQuantity($quantity);
					}
				}
			}
		}

		return $this->sellers;
	}

	/**
	 * Get a fully qualified object of an item in the cart
	 *
	 * @param   string  $uid  The item UID in the cart
	 *
	 * @return  Cart\Item
	 *
	 * @since   1.4.5
	 */
	public function getItem($uid)
	{
		if (empty($this->items))
		{
			$this->getItems();
		}

		return array_key_exists($uid, $this->items) ? $this->items[$uid] : null;
	}

	/**
	 * Method to get a cart item by PVS code
	 *
	 * @param   string  $code  PVS code of the product
	 *
	 * @return  Cart\Item
	 *
	 * @since   2.4.0
	 */
	public function getItemByCode($code)
	{
		$items = $this->getItems();

		foreach ($items as $item)
		{
			if ($code == $item->getProperty('code'))
			{
				return $item;
			}
		}

		return null;
	}

	/**
	 * Method to get a unique list of seller user ids in the Cart
	 *
	 * @return  int[]
	 *
	 * @since   2.4.0
	 */
	public function getSellerIds()
	{
		$items      = $this->getItems();
		$sellerUids = array();

		if ($items)
		{
			foreach ($items as $item)
			{
				$sellerUids[] = $item->getProperty('seller_uid');
			}
		}

		return array_unique($sellerUids);
	}

	/**
	 * Commit the object instance data to persistent cart storage, viz. session or database
	 *
	 * @param   bool  $infoOnly  Whether to store cart info only (=true) or include items too (=false, default)
	 *
	 * @return  bool
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function commit($infoOnly = false)
	{
		$stored = $this->storage->store($infoOnly);

		if ($stored && $this->count() == 0)
		{
			$this->cookie(null);
		}

		return $stored;
	}

	/**
	 * Return cart owner's JUser instance
	 *
	 * @return  \JUser
	 *
	 * @since   1.4.5
	 */
	public function getUser()
	{
		return $this->user;
	}

	/**
	 * Return cart owner's JUser instance
	 *
	 * @return  \JUser
	 *
	 * @since   2.4.5
	 */
	public function getCheckoutUser()
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('checkout_as', 0) && $this->registry->get('checkout_as'))
		{
			return \JFactory::getUser($this->registry->get('checkout_as'));
		}

		return $this->user;
	}

	/**
	 * Currency of calculation
	 *
	 * @return  string
	 *
	 * @since   1.4.5
	 */
	public function getCurrency()
	{
		return $this->options->get('currency');
	}

	/**
	 * Get the cart configuration settings
	 *
	 * @return  Registry  The copy of the instance will be returned
	 *
	 * @since   1.4.5
	 */
	public function getOptions()
	{
		return $this->options;
	}

	/**
	 * Add an item of the given type from the provided attributes
	 *
	 * @param   string  $handler     The cart item class to call for this item
	 * @param   string  $identifier  The item uid for cart
	 * @param   int     $quantity    Number of units to be added
	 * @param   array   $attributes  Additional product attributes
	 *
	 * @return  string
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function add($handler, $identifier, $quantity = null, $attributes = array())
	{
		$dispatcher = $this->helper->core->loadPlugins('sellacious');
		$item       = Cart\Item::getInstance($this, $handler);
		$qty        = max($quantity, 1);

		$item->load($identifier, $qty, $attributes);

		$uid = $item->getUid();

		if ($uid)
		{
			$already = 0;
			$oldItem = array_key_exists($uid, $this->items) && $this->items[$uid]->state ? clone $this->items[$uid] : null;
			$minQty  = $item->getProperty('quantity_min');
			$maxQty  = $item->getProperty('quantity_max');

			if (array_key_exists($uid, $this->items))
			{
				$item->id = $this->items[$uid]->id;
			}

			if ($oldItem)
			{
				$already  = $this->items[$uid]->getQuantity();

				$item->setQuantity($oldItem->getQuantity() + (int) $qty);
			}
			elseif ($minQty > 0 && !$quantity)
			{
				$item->setQuantity($minQty);
			}

			$dispatcher->trigger('onBeforeAddCartItem', array('com_sellacious.cart', &$item, $this));

			if ($item->getQuantity() == 0)
			{
				$item->setQuantity($minQty ?: 1);
			}
			elseif (!$oldItem)
			{
				if ($minQty > 0 && $item->getQuantity() < $minQty)
				{
					throw new \Exception(\JText::sprintf('COM_SELLACIOUS_CART_ITEM_ORDER_QUANTITY_MIN_REQUIRED', $minQty));
				}
				elseif ($maxQty > 0 && $item->getQuantity() > $maxQty)
				{
					throw new \Exception(\JText::sprintf('COM_SELLACIOUS_CART_ITEM_ORDER_QUANTITY_MAX_REQUIRED', $maxQty));
				}
			}
			elseif ($oldItem && $oldItem->getQuantity() == $item->getQuantity())
			{
				$item->setQuantity($oldItem->getQuantity() + 1);
			}

			// @20180924: Isn't the setQuantity above already doing the checks, or do we need it here too?
			$checkStock = $this->options->get('frontend_stock_check');
			$checkStock = $item->getParam('options.frontend_stock_check', $checkStock);
			$iStock     = $item->getProperty('stock_capacity');
			$config     = ConfigHelper::getInstance('com_sellacious');

			if ($iStock === false || $iStock === 'false')
			{
				$checkStock = false;
			}

			// Check quantity vs stock limit
			$randomStockValidated       = $config->get('enable_random_stock');
			$outofStockValidated        = $iStock > 0 || $config->get('zero_stock_checkout', 0);
			$insufficientStockValidated = $quantity <= $iStock || ($iStock > 0 && $config->get('insufficient_stock_checkout', 0));

			if ($checkStock && !$randomStockValidated && !$outofStockValidated && !$insufficientStockValidated)
			{
				if ($already)
				{
					throw new \Exception(\JText::sprintf('COM_SELLACIOUS_CART_INSUFFICIENT_STOCK_ADD_PRODUCT_ALREADY_HAVE_N', $already));
				}
				else
				{
					throw new \Exception(\JText::_('COM_SELLACIOUS_CART_INSUFFICIENT_STOCK_ADD_PRODUCT'));
				}
			}

			$this->items[$uid] = $item;

			$dispatcher->trigger('onAfterAddCartItem', array('com_sellacious.cart', &$oldItem, &$item, $this));
		}

		return $uid;
	}

	/**
	 * Remove a single item from cart
	 *
	 * @param   string  $uid
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function remove($uid)
	{
		if (array_key_exists($uid, $this->items))
		{
			// Only mark here and do not unset, we need to remove from storage at the time of commit.
			$this->items[$uid]->state = 0;

			if ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_CART)
			{
				$this->shipQuotes = array();
			}
			elseif ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
			{
				$sellerUid = $this->items[$uid]->getProperty('seller_uid');

				// Remove seller if all its items are removed
				$seller = new Cart\Seller($sellerUid, $this);
				$items  = $seller->getItems(true);

				if (!count($items))
				{
					unset($this->sellerShipQuotes['seller___' . $sellerUid]);
					unset($this->sellers[$sellerUid]);
				}
			}
		}
	}

	/**
	 * Updates product quantity in cart. Only products already existing in cart are update-able.
	 *
	 * @param   string  $uid       Item unique identifier in cart
	 * @param   int     $quantity  New quantity to set
	 *
	 * @return  void
	 *
	 * @since   1.4.5
	 */
	public function setQuantity($uid, $quantity = 0)
	{
		if (array_key_exists($uid, $this->items) && $this->items[$uid]->state)
		{
			if ($quantity > 0)
			{
				$this->items[$uid]->setQuantity($quantity);

				if ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_CART)
				{
					$this->shipQuotes = array();
				}
			}
			else
			{
				$this->remove($uid);
			}
		}
	}

	/**
	 * Clear all items from the cart
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function clear()
	{
		$uids = array_keys($this->items);
		array_walk($uids, array($this, 'remove'));

		$this->registry = new Registry;
	}

	/**
	 * Count active items in cart
	 *
	 * @return  int
	 *
	 * @since   1.4.5
	 */
	public function count()
	{
		$count = 0;

		foreach ($this->items as $item)
		{
			if ($item->state)
			{
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Sets product selected shipping rule in cart.
	 * Only products already existing in cart are update-able.
	 *
	 * @param   int     $quoteId    The quote id to select
	 * @param   string  $uid        Item unique identifier in cart
	 * @param   array   $params     Additional parameters
	 * @param   int     $sellerUid  Seller user id
	 *
	 * @return  void
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function setShipment($quoteId, $uid, $params = null, $sellerUid = null)
	{
		if ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_CART)
		{
			$this->shipQuoteId = $quoteId ?: '';
			$this->shipping    = null;
		}
		elseif ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT && $uid && array_key_exists($uid, $this->items))
		{
			$this->items[$uid]->setShipQuoteId($quoteId);
		}
		elseif ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_SELLER && $sellerUid)
		{
			if ($this->options->get('product_select_shipping') && $uid)
			{
				if (!$this->sellerShipQuoteIds)
				{
					$this->sellerShipQuoteIds = array();
				}

				if (!isset($this->sellerShipQuoteIds['seller___' . $sellerUid]) || !is_object($this->sellerShipQuoteIds['seller___' . $sellerUid]))
				{
					$this->sellerShipQuoteIds['seller___' . $sellerUid] = new \stdClass();
				}

				$this->sellerShipQuoteIds['seller___' . $sellerUid]->$uid = $quoteId;
			}
			else
			{
				$this->sellerShipQuoteIds['seller___' . $sellerUid] = $quoteId;
			}

			$this->shipping = null;
		}
	}

	/**
	 * Get full billing address from cart
	 *
	 * @param   bool  $raw  Whether to get the address in raw form, i.e. without expanding the titles from location id
	 *
	 * @return  Registry
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function getBillTo($raw = false)
	{
		$id = $this->registry->get('billing');

		return $this->getAddress($id, $raw);
	}

	/**
	 * Set billing address into cart
	 *
	 * @param   int  $addressId
	 *
	 * @return  void
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function setBillTo($addressId)
	{
		if (!$this->helper->location->isAddressAllowed($addressId, 'BT'))
		{
			throw new \Exception(\JText::_('COM_SELLACIOUS_CART_INVALID_ADDRESS_BT'));
		}

		$this->registry->set('billing', $addressId);
	}

	/**
	 * Get full shipping address from cart
	 *
	 * @param   bool  $raw  Whether to get the address in raw form, i.e. without expanding the titles from location id
	 *
	 * @return  Registry
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function getShipTo($raw = false)
	{
		$id = $this->registry->get('shipping');

		return $this->getAddress($id, $raw);
	}

	/**
	 * Set shipping address into cart
	 *
	 * @param   int  $addressId
	 *
	 * @return  void
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function setShipTo($addressId)
	{
		if (!$this->helper->location->isAddressAllowed($addressId, 'ST'))
		{
			throw new \Exception(\JText::_('COM_SELLACIOUS_CART_INVALID_ADDRESS_ST'));
		}

		// When shipping address changes, the quotes are no longer valid
		if ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT)
		{
			foreach ($this->items as $uid => $item)
			{
				$item->refresh();
			}
		}
		elseif ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_CART)
		{
			$this->shipQuotes = array();
			$this->shipping   = null;
		}

		$this->registry->set('shipping', $addressId);
	}

	/**
	 * Load an address from database
	 *
	 * @param   int   $id   Address Id
	 * @param   bool  $raw  Whether to get the address in raw form,
	 *                      i.e. without expanding the titles from location id
	 *
	 * @return  Registry
	 *
	 * @since   1.4.5
	 */
	protected function getAddress($id, $raw = false)
	{
		$table = \SellaciousTable::getInstance('Address');
		$table->load($id);

		$registry = new Registry($table);

		if (!$raw)
		{
			$filters = array('list.select' => 'a.iso_code, a.title');

			$filters['id'] = (int) $registry->get('country');
			$country       = is_numeric($registry->get('country')) ?  $this->helper->location->loadObject($filters) : $registry->get('country');

			$filters['id'] = (int) $registry->get('state_loc');
			$state         = is_numeric($registry->get('state_loc')) ? $this->helper->location->loadObject($filters) : $registry->get('state_loc');

			$filters['id'] = (int) $registry->get('district');
			$district      = is_numeric($registry->get('district')) ? $this->helper->location->loadObject($filters) : $registry->get('district');

			$registry->set('country_code', isset($country->iso_code) ? $country->iso_code : $country);
			$registry->set('country_title', isset($country->title) ? $country->title : $country);
			$registry->set('state_code', isset($state->iso_code) ? $state->iso_code : $state);
			$registry->set('state_title', isset($state->title) ? $state->title : $state);
			$registry->set('district_title', isset($district->title) ? $district->title : $district);
		}

		return $registry;
	}

	/**
	 * Get the coupon record which is used, if any
	 *
	 * @param   string  $new  A new code to be tested against instead of the existing one
	 *
	 * @return  Registry
	 * @throws  \Exception  As thrown by $coupon->toCart method
	 *
	 * @since   1.4.5
	 */
	public function getCoupon($new = null)
	{
		static $coupons = array();

		$code = (string) (strlen($new) ? $new : $this->registry->get('coupon.code'));

		if (!$code)
		{
			return null;
		}
		elseif (empty($coupons[$code]))
		{
			$coupons[$code] = $this->helper->coupon->apply($this, $code);
		}

		return $coupons[$code];
	}

	/**
	 * Apply the given coupon code to the cart
	 *
	 * @param   string  $coupon  The coupon code to apply
	 *
	 * @return  void
	 * @throws  \Exception  If the coupon code is given but not valid
	 *
	 * @since   1.4.5
	 */
	public function setCoupon($coupon)
	{
		if (trim($coupon) == '')
		{
			$this->registry->set('coupon.code', '');
		}
		elseif ($this->getCoupon($coupon))
		{
			$this->registry->set('coupon.code', $coupon);
		}
	}

	/**
	 * Get totals of bill amount, any discount, taxes, shipping etc.
	 *
	 * @return  Registry
	 *
	 * @since   1.4.5
	 */
	public function getTotals()
	{
		$items  = $this->getItems();
		$iTotal = new \stdClass;
		$cTotal = new \stdClass;
		$sTotal = new \stdClass;

		$iTotal->basic           = 0;
		$iTotal->tax_amount      = 0;
		$iTotal->discount_amount = 0;
		$iTotal->sub_total       = 0;
		$iTotal->shipping        = 0;
		$iTotal->ship_tbd        = false;
		$iTotal->shipping_tax_amount      = 0;
		$iTotal->shipping_discount_amount = 0;
		$iTotal->shipping_sub_total       = 0;

		$dispatcher = $this->helper->core->loadPlugins();

		foreach ($items as $item)
		{
			$quantity = $item->getQuantity();
			$price    = $item->getPrice();

			if (is_object($price))
			{
				$basic          = $quantity * $price->basic_price;
				$taxAmount      = $quantity * $price->tax_amount;
				$discountAmount = $quantity * $price->discount_amount;

				$iTotal->basic           = $iTotal->basic + $basic;
				$iTotal->tax_amount      = $iTotal->tax_amount + $taxAmount;
				$iTotal->discount_amount = $iTotal->discount_amount + $discountAmount;
				$iTotal->sub_total       = $iTotal->sub_total + max(0, $basic + $taxAmount - $discountAmount);
			}

			if ($this->options->get('itemised_shipping'))
			{
				$iTotal->shipping                 += $item->getShipping('total');
				$iTotal->ship_tbd                  = $iTotal->ship_tbd || (bool) $item->getShipping('tbd');
				$iTotal->shipping_tax_amount      += $item->getShipping('tax_amount');
				$iTotal->shipping_discount_amount += $item->getShipping('discount_amount');
				$iTotal->shipping_sub_total       += $item->getShipping('sub_total');
			}
		}

		$cTotal->basic           = $iTotal->sub_total;
		$cTotal->tax_amount      = 0;
		$cTotal->discount_amount = 0;
		$cTotal->sub_total       = $iTotal->sub_total;
		$shippingShoprules       = [];

		if ($this->getShipping())
		{
			$cTotal->shipping = $this->getShipping('total');
			$cTotal->ship_tbd = $this->getShipping('tbd');
			$cTotal->shipping_tax_amount      = $this->getShipping('tax_amount');
			$cTotal->shipping_discount_amount = $this->getShipping('discount_amount');
			$cTotal->shipping_sub_total       = $this->getShipping('sub_total');
			$shippingShoprules                = $this->getShipping('shippingShopRules');
		}
		else
		{
			$cTotal->shipping = 0;
			$cTotal->ship_tbd = false;
			$cTotal->shipping_tax_amount      = 0;
			$cTotal->shipping_discount_amount = 0;
			$cTotal->shipping_sub_total       = 0;
		}

		$sTotal->basic           = 0;
		$sTotal->tax_amount      = 0;
		$sTotal->discount_amount = 0;
		$sTotal->sub_total       = 0;

		if ($this->getSellerShippingTotal())
		{
			$sellerShippingTotal              = $this->getSellerShippingTotal();
			$sTotal->shipping                 = $sellerShippingTotal->total;
			$sTotal->ship_tbd                 = $this->getSellerShipping('tbd');
			$sTotal->shipping_tax_amount      = $sellerShippingTotal->tax_amount;
			$sTotal->shipping_discount_amount = $sellerShippingTotal->discount_amount;
			$sTotal->shipping_sub_total       = $sellerShippingTotal->total + $sellerShippingTotal->tax_amount - $sellerShippingTotal->discount_amount;
			$shippingShoprules                = count($shippingShoprules) === 0 ? $sellerShippingTotal->shoprules : $shippingShoprules;
		}
		else
		{
			$sTotal->shipping                 = 0;
			$sTotal->ship_tbd                 = false;
			$sTotal->shipping_tax_amount      = 0;
			$sTotal->shipping_discount_amount = 0;
			$sTotal->shipping_sub_total       = 0;
		}


		$totals = new Registry;
		$totals->set('items', $iTotal);
		$totals->set('cart', $cTotal);
		$totals->set('seller', $sTotal);

		$this->shoprules = $this->helper->shopRule->toCart($totals, $this);
		$cTotal          = $totals->get('cart');
		$couponDiscount  = 0;

		try
		{
			// If not set - fine for us. If invalid it throws exception. If valid it runs with true.
			if ($coupon = $this->getCoupon())
			{
				$coupon_amount  = $coupon->get('value');
				$g_currency     = $this->helper->currency->getGlobal('code_3');
				$couponDiscount = $this->helper->currency->convert($coupon_amount, $g_currency, $this->getCurrency(), 5);

				$this->registry->set('coupon.title', $coupon->get('title'));
			}
		}
		catch (\Exception $e)
		{
			$this->registry->set('coupon.code', '');
			$this->registry->set('coupon.message', $e->getMessage());
		}

		$taxAmount      = $iTotal->tax_amount + $cTotal->tax_amount + $sTotal->tax_amount;
		$discountAmount = $iTotal->discount_amount + $cTotal->discount_amount + $sTotal->discount_amount;
		$shipAmount     = $iTotal->shipping + $cTotal->shipping + $sTotal->shipping;
		$shipTbd        = $iTotal->ship_tbd || $cTotal->ship_tbd || $sTotal->ship_tbd;
		$shipTaxAmount      = $iTotal->shipping_tax_amount + $cTotal->shipping_tax_amount + $sTotal->shipping_tax_amount;
		$shipDiscountAmount = $iTotal->shipping_discount_amount + $cTotal->shipping_discount_amount + $sTotal->shipping_discount_amount;

		$totals->set('basic', $iTotal->basic);
		$totals->set('tax_amount', $taxAmount);
		$totals->set('discount_amount', $discountAmount);
		$totals->set('shipping', $shipAmount);
		$totals->set('shipping_tax_amount', $shipTaxAmount);
		$totals->set('shipping_discount_amount', $shipDiscountAmount);
		$totals->set('shipping_subtotal', $shipAmount + $shipTaxAmount - $shipDiscountAmount);
		$totals->set('shipping_shoprules', $shippingShoprules);
		$totals->set('ship_tbd', $shipTbd);
		$totals->set('coupon_discount', $couponDiscount);
		$totals->set('cart_total', $iTotal->sub_total + $shipAmount + $shipTaxAmount);

		// Hint: cart->sub_total == [item->basic + item->tax - item->discount] + cart->tax_amount - cart->discount_amount
		$totals->set('grand_total', max(0, $cTotal->sub_total + $shipAmount + $shipTaxAmount - $shipDiscountAmount - $couponDiscount));

		$config        = ConfigHelper::getInstance('com_sellacious');
		$round_enabled = $config->get('round_grand_total', 0);

		if ($round_enabled)
		{
			$c_currency   = $this->helper->currency->getItem(array('code_3' => $this->getCurrency()));
			$roundedTotal = $this->helper->cart->getRoundedTotal($totals->get('grand_total'));
			$diff         = $roundedTotal - $totals->get('grand_total');
			$diff         = round($diff, $c_currency->decimal_places);

			// @202220105@ Removed grand_total_rounded as its not being used
			$totals->set('grand_total_rounding_diff', $diff);
			$totals->set('grand_total', $roundedTotal);
		}

		$dispatcher->trigger('onAfterCartTotal', array('com_sellacious.cart', $this, &$totals));

		$this->registry->set('totals', $totals);

		return $totals;
	}

	/**
	 * Calculate shipment quotes and prices for entire cart
	 * NOTE: Calculates only if NOT itemised
	 *
	 * @param   string  $key  The value to get from the shipping object
	 *
	 * @return  ShippingQuote|mixed
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function getShipping($key = null)
	{
		if ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT)
		{
			$this->shipQuotes  = array();
			$this->shipQuoteId = null;
			$this->shipping    = null;
		}
		elseif ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
		{
			$this->sellerShipQuotes = $this->getSellerShipQuotes();
			$this->shipQuotes       = array();
			$this->shipQuoteId      = null;
			$this->shipping         = null;
		}
		elseif (!$this->shipping)
		{
			$items = $this->getItems();

			if (!$this->hasShippable())
			{
				$this->shipQuotes  = array();
				$this->shipQuoteId = null;
				$this->shipping    = $this->helper->shipping->free();
			}
			elseif ($this->options->get('flat_shipping'))
			{
				$c_currency = $this->getCurrency();
				$g_currency = $this->helper->currency->getGlobal('code_3');
				$config     = ConfigHelper::getInstance('com_sellacious');

				$shipFee   = $config->get('shipping_flat_fee', 0);
				$batch     = $config->get('shipping_calculation_batch', 'cart');
				$shippedBy = $config->get('shipped_by');
				$shipFee   = $this->helper->currency->convert($shipFee, $g_currency, $c_currency, 5);

				/** @var  ShippingQuote  $fQuote */
				$fQuote  = null;
				$collate = array();

				if ($batch == 'none')
				{
					// Use each item individually
					foreach ($items as $item)
					{
						if ($item->isShippable())
						{
							$itemUid   = $item->getUid();
							$qObj      = $this->helper->shipping->flat(1, $shipFee);
							$sellerUid = $item instanceof Cart\Item\Internal ? $item->getProperty('seller_uid') : 0;

							$collate[$sellerUid][$itemUid] = $qObj;

							if (isset($fQuote))
							{
								$fQuote->merge($qObj);
							}
							else
							{
								$fQuote = $qObj;
							}
						}
					}
				}
				elseif ($batch == 'seller' || $shippedBy == 'seller')
				{
					$sellers = array();

					// Group items by seller
					foreach ($items as $item)
					{
						if ($item->isShippable())
						{
							$sellers[] = $item instanceof Cart\Item\Internal ? (int) $item->getProperty('seller_uid') : 0;
						}
					}

					foreach (array_unique($sellers) as $sellerUid)
					{
						$qObj = $this->helper->shipping->flat(1, $shipFee);

						$collate[$sellerUid][0] = $qObj;

						if (isset($fQuote))
						{
							$fQuote->merge($qObj);
						}
						else
						{
							$fQuote = $qObj;
						}
					}
				}
				else
				{
					// As usual, group everything together
					$qObj = $this->helper->shipping->flat(1, $shipFee);

					$collate[0][0] = $qObj;

					$fQuote = $qObj;
				}

				$this->setParam('shipping_quotes.flat_collate', $collate);

				$this->shipQuotes  = array();
				$this->shipQuoteId = null;
				$this->shipping    = $fQuote;
			}
			else
			{
				// Collect all shippable items
				$objects = array();

				foreach ($items as $item)
				{
					if ($item->isShippable())
					{
						$objects[] = $item;
					}
				}

				if (count($objects))
				{
					if (!$this->shipQuotes)
					{
						try
						{
							$shipTo = $this->getShipTo();
							$origin = $this->helper->shipping->getShipOrigin(null);

							$this->shipQuotes = $this->helper->shipping->getItemsQuotes($objects, $origin, $shipTo);
						}
						catch (\Exception $e)
						{
							// Ignored exception
						}
					}

					// If no quote is selected and only one quote is available, then set it as default
					if (!$this->shipQuoteId && count($this->shipQuotes) == 1)
					{
						$quoteId           = array_key_first($this->shipQuotes);
						$this->shipQuoteId = $quoteId;
					}

					$this->shipping = $this->helper->shipping->lookup($this->shipQuotes, $this->shipQuoteId);
				}
				else
				{
					$this->shipping = $this->helper->shipping->free();
				}
			}
		}

		if (!empty($this->shipping))
		{
			$this->shipping = $this->applyShopruleOnShipping($this->shipping, $this->getItems());
		}

		if (!$key)
		{
			return $this->shipping;
		}
		elseif (is_object($this->shipping))
		{
			$parts = explode('.', $key);
			$param = isset($parts[1]) ? $parts[1] : $parts[0];

			if (isset($parts[1]) && $parts[0] == 'config' && isset($this->shipping->config->$param))
			{
				return $this->shipping->config->$param;
			}
			else
			{
				return isset($this->shipping->$key) ? $this->shipping->$key : null;
			}
		}
		else
		{
			return null;
		}
	}

	/**
	 * Get the shipping quotes for the cart
	 *
	 * @return  \stdClass[]
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function getShipQuotes()
	{
		if (empty($this->shipQuotes))
		{
			$this->getShipping();
		}

		// Translate Shipping rule
		if ($this->shipQuotes)
		{
			foreach ($this->shipQuotes as $quoteName => $shipQuote)
			{
				if ($shipQuote->ruleId)
				{
					$this->helper->translation->translateValue($shipQuote->ruleId, 'sellacious_shippingrule', 'title', $shipQuote->ruleTitle);
				}
			}
		}

		return $this->shipQuotes ?: array();
	}

	/**
	 * Get the selected shipping quote for the cart
	 *
	 * @return  string
	 *
	 * @since   1.4.5
	 */
	public function getShipQuoteId()
	{
		return $this->shipQuoteId;
	}

	/**
	 * Get seller-wise shipping quotes for the cart
	 *
	 * @param   int  $sUid  Seller User id
	 *
	 * @return  \stdClass[]
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function getSellerShipQuotes($sUid = null)
	{
		if ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT)
		{
			$this->sellerShipQuotes   = array();
			$this->sellerShipQuoteIds = array();
		}
		elseif ($this->options->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
		{
			/** @var Cart\Seller[] $sellers */
			$sellers = $this->getSellers();

			foreach ($sellers as $sellerUid => $seller)
			{
				if ($sUid > 0 && $sellerUid != $sUid)
				{
					continue;
				}

				$items = $seller->getItems(true);

				if (!count($items))
				{
					// Remove seller quotes if exist by any chance
					unset($this->sellerShipQuotes['seller___' . $sellerUid]);

					continue;
				}

				$shippingQuotes = $seller->getShipQuotes();

				// If no quote is selected and only one quote is available, then set it as default
				if ($this->options->get('product_select_shipping'))
				{
					foreach ($items as $item)
					{
						$itemUid = $item->getUid();
						$quotes  = isset($shippingQuotes[$itemUid]) ? $shippingQuotes[$itemUid] : array();

						if (!isset($this->sellerShipQuoteIds['seller___' . $sellerUid]->$itemUid) && count($quotes) == 1)
						{
							$quoteId = array_key_first($quotes);

							if (!isset($this->sellerShipQuoteIds['seller___' . $sellerUid]) || !is_object($this->sellerShipQuoteIds['seller___' . $sellerUid]))
							{
								$this->sellerShipQuoteIds['seller___' . $sellerUid] = new \stdClass();
							}

							$this->sellerShipQuoteIds['seller___' . $sellerUid]->$itemUid = $quoteId;
						}
					}
				}
				elseif (!isset($this->sellerShipQuoteIds['seller___' . $sellerUid]) && count($shippingQuotes) == 1)
				{
					$quoteId = array_key_first($shippingQuotes);

					$this->sellerShipQuoteIds['seller___' . $sellerUid] = $quoteId;
				}

				$this->sellerShipQuotes['seller___' . $sellerUid] = $shippingQuotes;
			}
		}

		if ($sUid > 0 && isset($this->sellerShipQuotes['seller___' . $sUid]))
		{
			return $this->sellerShipQuotes['seller___' . $sUid];
		}

		return $this->sellerShipQuotes ?: array();
	}

	/**
	 * Get the selected shipping quote for the seller in cart
	 *
	 * @param   int  $sellerUid  The seller user id for which the quote is selected
	 * @param   int  $itemUid    The item code for which the quote is selected
	 *
	 * @return  string|array
	 *
	 * @since   2.4.0
	 */
	public function getSellerShipQuoteId($sellerUid = null, $itemUid = null)
	{
		if ($sellerUid)
		{
			if ($itemUid)
			{
				return isset($this->sellerShipQuoteIds['seller___' . $sellerUid]->$itemUid) ? $this->sellerShipQuoteIds['seller___' . $sellerUid]->$itemUid : null;
			}
			else
			{
				return isset($this->sellerShipQuoteIds['seller___' . $sellerUid]) ? $this->sellerShipQuoteIds['seller___' . $sellerUid] : null;
			}
		}
		else
		{
			return $this->sellerShipQuoteIds;
		}
	}

	/**
	 * Method to get seller-wise shipping totals in cart
	 *
	 * @param   string  $key  Key of the value to get from totals
	 *
	 * @return  \stdClass
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function getSellerShippingTotal($key = null)
	{
		$shipping = new \stdClass();

		$shipping->amount          = 0;
		$shipping->total           = 0;
		$shipping->tax_amount      = 0;
		$shipping->discount_amount = 0;
		$shipping->shoprules       = [];

		$shippingQuotes = $this->getSellerShipping();

		if (!empty($shippingQuotes))
		{
			// If shipping is allowed to select in product for each seller
			if ($this->options->get('product_select_shipping'))
			{
				foreach ($shippingQuotes as $sellerUid => $quotes)
				{
					foreach ($quotes as $itemUid => $selectedQuote)
					{
						$shipping->amount                         += $selectedQuote->amount;
						$shipping->total                          += $selectedQuote->total;
						$sellerUid                                 = str_replace('seller___', '', $sellerUid);
						$shipping->shoprules[$sellerUid][$itemUid] = $selectedQuote->shippingShopRules;
						$shipping->tax_amount                     += isset($selectedQuote->tax_amount) ? $selectedQuote->tax_amount : 0;
						$shipping->discount_amount                += isset($selectedQuote->discount_amount) ? $selectedQuote->discount_amount : 0;
					}
				}
			}
			else
			{
				foreach ($shippingQuotes as $sellerUid => $selectedQuote)
				{
					$shipping->amount               += $selectedQuote->amount;
					$shipping->total                += $selectedQuote->total;
					$sellerUid                       = str_replace('seller___', '', $sellerUid);
					$shipping->shoprules[$sellerUid] = $selectedQuote->shippingShopRules;
					$shipping->tax_amount           += isset($selectedQuote->tax_amount) ? $selectedQuote->tax_amount : 0;
					$shipping->discount_amount      += isset($selectedQuote->discount_amount) ? $selectedQuote->discount_amount : 0;
				}
			}
		}

		if (!$key)
		{
			return $shipping;
		}
		elseif (is_object($shipping) && isset($shipping->$key))
		{
			return $shipping->$key;
		}
		else
		{
			return null;
		}
	}

	/**
	 * Method to return the selected seller shipment quotes based on lookup from the quotes
	 *
	 * @param   array  $quoteIds  List of selected quotes
	 *
	 * @return  array
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function lookupSellerShipping($quoteIds)
	{
		if (!$this->options->get('product_select_shipping'))
		{
			// Only for seller-shipping which is item-wise
			return array();
		}

		$sellerShipQuoteIds = array();
		$sellerShipQuotes   = array();

		foreach ($quoteIds as $sellerUid => $itemQuoteIds)
		{
			$sellerShipQuoteIds['seller___' . $sellerUid] = (object) $itemQuoteIds;
			$sellerShipQuotes['seller___' . $sellerUid]   = $this->getSellerShipQuotes($sellerUid);
		}

		$sQuotes        = $this->helper->shipping->getSelectedSellerShipmentQuotes($sellerShipQuotes, $sellerShipQuoteIds, $this->getSellerIds(), $this->options->get('product_select_shipping'));
		$quotesBySeller = $this->lookupSellerShipQuotesByKey(array('id', 'ruleTitle', 'total', 'config'), $sQuotes);
		$quotes         = array();

		if ($quotesBySeller)
		{
			foreach ($quotesBySeller as $sellerUid => $sellerQuotes)
			{
				$quotes[$sellerUid] = array();

				foreach ($sellerQuotes as $itemUid => $sellerQuote)
				{
					$quote            = new \stdClass();
					$quote->ruleTitle = $sellerQuote->ruleTitle;
					$quote->total     = isset($quotes[$sellerUid][$sellerQuote->id]) ? $quotes[$sellerUid][$sellerQuote->id]->total + $sellerQuote->total : $sellerQuote->total;
					$quote->config    = $sellerQuote->config;

					$quotes[$sellerUid][$sellerQuote->id] = $quote;
				}
			}
		}

		return $quotes;
	}

	/**
	 * Calculate seller-wise shipment quotes and prices for entire cart
	 *
	 * @param   string  $key   The value to get from the shipping object
	 * @param   int     $sUid  The user id of the seller for which shipment quotes has to be calculate
	 *
	 * @return  array|mixed
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function getSellerShipping($key = null, $sUid = 0)
	{
		if ($this->getOptions()->get('itemised_shipping') != \SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
		{
			return null;
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		$shippingInProduct = $this->options->get('product_select_shipping');
		$shippedBy         = $config->get('shipped_by');
		$flatShip          = $shippedBy === 'shop' && $config->get('flat_shipping');

		if ($flatShip)
		{
			$c_currency = $this->getCurrency();
			$g_currency = $this->helper->currency->getGlobal('code_3');

			$shipFee = $config->get('shipping_flat_fee');
			$shipFee = $this->helper->currency->convert($shipFee, $g_currency, $c_currency, 5);

			$sellers        = $this->getSellers();
			$shippingQuotes = array();

			foreach ($sellers as $sellerUid => $seller)
			{
				if ($shippingInProduct)
				{
					if (!isset($shippingQuotes[$sellerUid]))
					{
						$shippingQuotes['seller___' . $sellerUid] = array();

						$items = $seller->getItems();

						/** @var Internal $item */
						foreach ($items as $item)
						{
							if (!$item instanceof Cart\Item\Internal || !$item->isShippable())
							{
								continue;
							}

							$flatShipping = $this->helper->shipping->flat($item->getQuantity(), $shipFee, $sellerUid);
							$uid          = $item->getUid();

							$shippingQuotes['seller___' . $sellerUid][$uid] = $this->applyShopruleOnShipping($flatShipping, [$item]);
						}
					}
				}
				else
				{
					$flatShipping                             = $this->helper->shipping->flat(1, $shipFee, $sellerUid);
					$items                                    = $seller->getItems();
					$shippingQuotes['seller___' . $sellerUid] = $this->applyShopruleOnShipping($flatShipping, $items);
				}
			}
		}
		else
		{
			$shippingQuotes = $this->helper->shipping->getSelectedSellerShipmentQuotes($this->sellerShipQuotes, $this->sellerShipQuoteIds, $this->getSellerIds(), (bool) $shippingInProduct);
			$sellers        = $this->getSellers();

			foreach ($shippingQuotes as $sellerKey => $sellerQuote)
			{
				if ($shippingInProduct)
				{
					foreach ($sellerQuote as $itemUid => $itemQuote)
					{
						$item                                 = $this->getItem($itemUid);
						$shippingQuotes[$sellerKey][$itemUid] = $this->applyShopruleOnShipping($itemQuote, [$item]);
					}
				}
				else
				{
					$sellerUid                  = str_replace('seller___', '', $sellerKey);
					$items                      = $sellers[$sellerUid]->getItems();
					$shippingQuotes[$sellerKey] = $this->applyShopruleOnShipping($sellerQuote, $items);
				}
			}
		}

		if (!$key)
		{
			return $shippingQuotes;
		}
		else
		{
			$quotes = $this->lookupSellerShipQuotesByKey($key, $shippingQuotes);

			if (is_string($key) && $key == 'tbd')
			{
				return $quotes;
			}
			elseif ($sUid)
			{
				return isset($quotes[$sUid]) ? $quotes[$sUid] : null;
			}
			else
			{
				return is_array($quotes) ? array_filter($quotes) : null;
			}
		}
	}

	/**
	 * Get Seller wise item shipping quotes for the cart
	 *
	 * @param   string|string[]  $key      The value to get from the shipping quotes
	 * @param   array            $sQuotes  Shipping Quotes
	 * @param   string           $uid      Product Item code to match (for itemised only)
	 *
	 * @return  array|mixed
	 *
	 * @since   2.4.0
	 */
	public function lookupSellerShipQuotesByKey($key, $sQuotes = null, $uid = null)
	{
		if (!$sQuotes || !$key)
		{
			return null;
		}

		$quotes = array();

		$shippingInProduct = $this->options->get('product_select_shipping');

		if ($shippingInProduct)
		{
			foreach ($sQuotes as $sKey => $itemQuotes)
			{
				foreach ($itemQuotes as $itemUid => $shippingQuote)
				{
					if (is_string($key) && $key == 'tbd')
					{
						$quotes[$key][] = $shippingQuote->$key;
						continue;
					}

					$sellerUid = (int) str_replace('seller___', '', $sKey);

					if ($uid > 0 && $itemUid != $uid)
					{
						continue;
					}

					if (!isset($quotes[$sellerUid]))
					{
						$quotes[$sellerUid] = array();
					}

					if (is_array($key))
					{
						$quote = new \stdClass();

						foreach ($key as $param)
						{
							$parts = explode('.', $param);

							if (isset($parts[1]) && $parts[0] == 'config')
							{
								$quote->config[$parts[1]] = $shippingQuote->getConfigParam($parts[1]);
							}
							else
							{
								$quote->$param = $shippingQuote->$param;

								// If key is 'config', value could be of Registry type
								if ($quote->$param instanceof Registry)
								{
									$quote->$param = $quote->$param->toArray();
								}
							}
						}

						$quotes[$sellerUid][$itemUid] = $quote;
					}
					else
					{
						$parts = explode('.', $key);

						if (isset($parts[1]) && $parts[0] == 'config')
						{
							$quotes[$sellerUid][$itemUid] = $shippingQuote->getConfigParam($parts[1]);
						}
						else
						{
							$quotes[$sellerUid][$itemUid] = $shippingQuote->$key;

							// If key is 'config', value could be of Registry type
							if ($quotes[$sellerUid][$itemUid] instanceof Registry)
							{
								$quotes[$sellerUid][$itemUid] = $quotes[$sellerUid][$itemUid]->toArray();
							}
						}
					}
				}
			}
		}
		else
		{
			foreach ($sQuotes as $sKey => $sQuote)
			{
				if (is_string($key) && $key == 'tbd')
				{
					$quotes[$key][] = $sQuote->$key;
					continue;
				}

				$sellerUid = (int) str_replace('seller___', '', $sKey);

				if (is_array($key))
				{
					$quote = new \stdClass();

					foreach ($key as $param)
					{
						$parts = explode('.', $param);

						if (isset($parts[1]) && $parts[0] == 'config')
						{
							$quote->config[$parts[1]] = $sQuote->getConfigParam($parts[1]);
						}
						else
						{
							$quote->$param = $sQuote->$param;

							// If key is 'config', value could be of Registry type
							if ($quote->$param instanceof Registry)
							{
								$quote->$param = $quote->$param->toArray();
							}
						}
					}

					$quotes[$sellerUid] = $quote;
				}
				else
				{
					$parts = explode('.', $key);

					if (isset($parts[1]) && $parts[0] == 'config')
					{
						$quotes[$sellerUid] = $sQuote->getConfigParam($parts[1]);
					}
					else
					{
						$quotes[$sellerUid] = $sQuote->$key;

						// If key is 'config', value could be of Registry type
						if ($quotes[$sellerUid] instanceof Registry)
						{
							$quotes[$sellerUid] = $quotes[$sellerUid]->toArray();
						}
					}
				}
			}
		}

		// TBD will just return a bool value
		if (is_string($key) && $key == 'tbd')
		{
			return empty($quotes) || in_array(true, $quotes[$key]);
		}

		return $quotes;
	}

	/**
	 * Get the applied shoprules for the cart as a whole, the non-itemised ones
	 *
	 * @return  \stdClass[]
	 *
	 * @since   1.4.5
	 */
	public function getShoprules()
	{
		if (empty($this->shoprules))
		{
			$this->getTotals();
		}

		return $this->shoprules ?: array();
	}

	/**
	 * Validate the cart whether it is ready to be converted into order
	 *
	 * @param   string[]  $cartErrors     List of errors in cart itself
	 * @param   string[]  $itemErrors     List of errors in cart items
	 * @param   bool      $beforeCheckout flag if before checkout or not
	 *
	 * @return  bool
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function validate(&$cartErrors = array(), &$itemErrors = array(), $beforeCheckout = false)
	{
		// Todo: Move cartErrors and itemErrors as messages callable via respective getMessages()
		$minValue   = $this->getMinimumCartValue();
		$g_currency = $this->helper->currency->getGlobal('code_3');

		$totals = $this->getTotals();

		if ($minValue !== false && $minValue >= CURRENCY_PRECISION && $totals->get('grand_total') < $minValue)
		{
			$value = $this->helper->currency->display($minValue, $g_currency, '');

			$cartErrors[] = \JText::sprintf('COM_SELLACIOUS_CART_MINIMUM_CHECKOUT_VALUE_NOT_MET', $value);
		}

		// Min cart value configuration is inherited by each seller in cart
		if ($minValue === false)
		{
			$sellers = $this->getSellers();

			if (count($sellers) === 1)
			{
				$seller = $sellers[array_key_first($sellers)];
				$errors = $seller->validate();

				// Show seller-specific error if there's only seller in cart
				if ($errors)
				{
					$cartErrors[] = $errors[0];
				}
			}
			else
			{
				foreach ($sellers as $seller)
				{
					$sellerTotal    = $seller->getTotal();
					$sellerMinValue = $seller->getParam('min_checkout_value', 0.00);

					if ($sellerMinValue >= CURRENCY_PRECISION && $sellerTotal < $sellerMinValue)
					{
						$cartErrors[] = JText::_('COM_SELLACIOUS_CART_SELLER_MINIMUM_CHECKOUT_VALUE_NOT_MET');

						// This error to be shown only once
						break;
					}
				}
			}
		}

		if (!$this->isBillable() && !$beforeCheckout)
		{
			$cartErrors[] = \JText::_('COM_SELLACIOUS_CART_INVALID_ADDRESS_BT');
		}

		if (!$this->isShippable() && !$beforeCheckout)
		{
			$cartErrors[] = \JText::_('COM_SELLACIOUS_CART_INVALID_ADDRESS_ST');
		}

		// Use $totals->ship_tbd here and not $this->getShipping('tbd') as it will return the cart only value
		if ($totals->get('ship_tbd') && !$beforeCheckout)
		{
			$cartErrors[] = \JText::_('COM_SELLACIOUS_CART_CHECKOUT SHIPPING_TBD');
		}

		$cart      = $this->helper->cart->getCart();
		$sellerIds = $cart->getSellerIds();

		if (count($sellerIds) > 0 && !($cart->checkSellerLimit($sellerIds[0])))
		{
			$cartErrors[] = \JText::_('COM_SELLACIOUS_CHECKOUT_FORM_SINGLE_SELLER_ERROR');
		}

		// Shipment Form Validations
		if ($shipmentErrs = $this->validateShipmentForms())
		{
			foreach ($shipmentErrs as $errMsg)
			{
				$cartErrors[] = $errMsg;
			}
		}

		//Checkout Form Validations
		$checkoutFormData = $this->getParam("checkoutformdata");

		if(!empty($checkoutFormData))
		{
			$checkoutFormData = array(
				"checkoutform" => $this->helper->cart->convertFormData($checkoutFormData)
			);
		}

		$checkOutForm = $this->helper->cart->getCheckoutForm(true);

		if (!empty($checkOutForm) && !$beforeCheckout && !$checkOutForm->validate($checkoutFormData))
		{
			$checkoutErrs = $checkOutForm->getErrors();

			foreach ($checkoutErrs as $ei => $error)
			{
				$cartErrors[] = $error->getMessage();
			}
		}

		$items = $this->getItems();

		foreach ($items as $index => $item)
		{
			if ($e = $item->check())
			{
				$uid = $item->getUid();

				$itemErrors[$uid] = $e;
			}
		}

		if (count($itemErrors))
		{
			$cartErrors[] = \JText::_('COM_SELLACIOUS_CART_CHECKOUT ITEMS_ERROR_SEE_DETAILS');
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onValidateCart', array('com_sellacious.cart', &$this, &$cartErrors, &$itemErrors));

		return count($cartErrors) == 0 && count($itemErrors) == 0;
	}

	/**
	 * Get any success or error or warning type message for this cart
	 *
	 * @param   bool  $reset  Whether to re-evaluate the message or to just return the previously collected
	 *
	 * @return  string[][]  The messages in the same format as used by Joomla Message Queue, viz – {type:[message1, ..., messageN], ...}
	 *
	 * @since   1.5.1
	 */
	public function getMessages($reset = false)
	{
		if ($reset || !isset($this->messages))
		{
			$this->messages = array();

			// Todo, Include the messages from validate above, BUT DO NOT call validate from here.
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onCartMessages', array('com_sellacious.cart', &$this, &$this->messages));
		}

		return $this->messages;
	}

	/**
	 * Check whether this cart has a valid billable address or not
	 *
	 * @return  bool
	 *
	 * @since   1.4.5
	 */
	public function isBillable()
	{
		static $value;

		$bt = $this->get('billing');

		if (!isset($value[$bt]))
		{
			$value[$bt] = $this->helper->location->isAddressAllowed($bt, 'BT');
		}

		return $value[$bt];
	}

	/**
	 * Check whether this cart has a valid shippable address or not
	 *
	 * @return  bool
	 *
	 * @since   1.4.5
	 */
	public function isShippable()
	{
		static $value;

		if (!$this->hasShippable())
		{
			return true;
		}

		$st = $this->get('shipping');

		if (!isset($value[$st]))
		{
			$value[$st] = $this->helper->location->isAddressAllowed($st, 'ST');
		}

		return $value[$st];
	}

	/**
	 * Check whether this cart contains any shippable item or not
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function hasShippable()
	{
		$items = $this->getItems();

		foreach ($items as $item)
		{
			if ($item->isShippable())
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Get a unique hash code for the cart so that we can detect any change in cart across times
	 *
	 * @return  string
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function getHashCode()
	{
		$registry = new Registry;

		// Totals must be called before getItems to evaluate all amounts/shipping etc.
		$registry->set('bill_to', $this->getBillTo());
		$registry->set('ship_to', $this->getShipTo());
		$registry->set('totals', $this->getTotals());
		$registry->set('items', serialize($this->getItems()));

		return sha1($registry);
	}

	/**
	 * Get a intrinsic property value.
	 *
	 * @param   string  $path     Registry path
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   1.4.5
	 */
	public function get($path, $default = null)
	{
		return $this->registry->get($path, $default);
	}

	/**
	 * Get a custom parameter value.
	 *
	 * @param   string  $path     Registry path
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   1.4.5
	 */
	public function getParam($path, $default = null)
	{
		return $this->registry->get('params.' . $path, $default);
	}

	/**
	 * Set a custom parameter value.
	 *
	 * @param   string  $path   Registry path
	 * @param   mixed   $value  The new value to be set
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   1.4.5
	 */
	public function setParam($path, $value)
	{
		return $this->registry->set('params.' . $path, $value);
	}

	/**
	 * Get a custom parameter value.
	 *
	 * @param   string  $uid      The item UID
	 * @param   string  $path     Registry path
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   1.4.5
	 */
	public function getItemParam($uid, $path, $default = null)
	{
		return array_key_exists($uid, $this->items) ? $this->items[$uid]->getParam($path, $default) : null;
	}

	/**
	 * Set a custom parameter value.
	 *
	 * @param   string  $uid    The item UID
	 * @param   string  $path   Registry path
	 * @param   mixed   $value  The new value to be set
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   1.4.5
	 */
	public function setItemParam($uid, $path, $value)
	{
		return array_key_exists($uid, $this->items) ? $this->items[$uid]->setParam($path, $value) : null;
	}

	/**
	 * Generate a random token string
	 *
	 * @return  string
	 *
	 * @since   1.4.5
	 */
	protected function genToken()
	{
		return strtoupper(\JUserHelper::genRandomPassword(5)) . '-' . preg_replace('/[^\d]/', '-', microtime());
	}

	/**
	 * Method to check number of sellers allowed in cart
	 *
	 * @param   int  $seller_uid  The seller user id
	 *
	 * @return  bool
	 *
	 * @since   1.7.0
	 */
	public function checkSellerLimit($seller_uid)
	{
		$config      = ConfigHelper::getInstance('com_sellacious');
		$sellerLimit = $config->getInt('cart_seller_limit');

		if ($sellerLimit === 1)
		{
			foreach ($this->items as $item)
			{
				if ($item->getProperty('seller_uid') != $seller_uid)
				{
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Get Minimum Cart/Order value
	 *
	 * @return  float|false
	 *
	 * @throws  \Exception
	 *
	 * @since   2.6.2
	 */
	public function getMinimumCartValue()
	{
		$config   = ConfigHelper::getInstance('com_sellacious');
		$minValue = (float) $config->get('min_checkout_value', 0.00);

		foreach ($this->getSellers() as $seller)
		{
			$minValueEnabled = $this->helper->seller->getParam($seller->seller_uid, 'seller_min_checkout', 'inherit');

			// If at least one of the sellers inherits from global, then we use global
			if ($minValueEnabled === 'inherit')
			{
				return $minValue;
			}
		}

		// Minimum cart value will be validated seller-wise, so we're returning false
		return false;
	}

	/**
	 * Method to validate shipment forms in cart
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function validateShipmentForms()
	{
		$dispatcher     = $this->helper->core->loadPlugins();
		$shipmentErrors = array();
		$shippingForms  = $this->helper->cart->getShippingForms();

		if ($shippingForms)
		{
			if ($this->getOptions()->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
			{
				$shipmentFormData = new Registry($this->getParam("shippingform"));

				if ($this->getOptions()->get('product_select_shipping'))
				{
					foreach ($shippingForms as $sellerUid => $sellerShippingForms)
					{
						foreach ($sellerShippingForms as $itemUid => $forms)
						{
							$quoteId = array_key_first($forms);

							if ($quoteId != $this->getSellerShipQuoteId($sellerUid, $itemUid))
							{
								continue;
							}

							/** @var \JForm $form */
							$form = reset($forms);
							$data = $shipmentFormData->get($sellerUid . '.' . $itemUid);

							if ($data && !$form->validate($data))
							{
								$shipmentErrs = $form->getErrors();

								foreach ($shipmentErrs as $ei => $error)
								{
									$shipmentErrors[] = $error->getMessage();
								}
							}

							$dispatcher->trigger('onValidateCartShipmentForm', array('com_sellacious.cart', $data, &$shipmentErrors, $sellerUid));
						}
					}
				}
				else
				{
					foreach ($shippingForms as $sellerUid => $forms)
					{
						$quoteId = array_key_first($forms);

						if ($quoteId != $this->getSellerShipQuoteId($sellerUid))
						{
							continue;
						}

						/** @var \JForm $form */
						$form = reset($forms);
						$data = $shipmentFormData->get($sellerUid);

						if ($data && !$form->validate($data))
						{
							$shipmentErrs = $form->getErrors();

							foreach ($shipmentErrs as $ei => $error)
							{
								$shipmentErrors[] = $error->getMessage();
							}
						}

						$dispatcher->trigger('onValidateCartShipmentForm', array('com_sellacious.cart', $data, &$shipmentErrors, $sellerUid));
					}
				}
			}
			elseif ($this->getOptions()->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT)
			{
				$items = $this->getItems();

				foreach ($items as $item)
				{
					$itemUid = $item->getUid();

					if (!isset($shippingForms[$itemUid]))
					{
						continue;
					}

					$forms   = $shippingForms[$itemUid];
					$quoteId = array_key_first($forms);

					if ($quoteId != $item->getShipQuoteId())
					{
						continue;
					}

					/** @var \JForm $form */
					$form  = reset($forms);
					$data  = $item->getParam('shippingform');

					if ($data && !$form->validate($data))
					{
						$shipmentErrs = $form->getErrors();

						foreach ($shipmentErrs as $ei => $error)
						{
							$shipmentErrors[] = $error->getMessage();
						}
					}

					$this->helper->product->parseCode($itemUid, $productId, $variantId, $sellerUid);
					$dispatcher->trigger('onValidateCartShipmentForm', array('com_sellacious.cart', $data, &$shipmentErrors, $sellerUid));
				}
			}
			elseif ($this->getOptions()->get('itemised_shipping') == \SellaciousHelperShipping::SHIPPING_SELECTION_CART)
			{
				$quoteId = array_key_first($shippingForms);

				if ($quoteId == $this->getShipQuoteId())
				{
					/** @var \JForm $form */
					$form = reset($shippingForms);
					$data = $this->getParam("shippingform");

					if ($data && !$form->validate($data))
					{
						$shipmentErrs = $form->getErrors();

						foreach ($shipmentErrs as $ei => $error)
						{
							$shipmentErrors[] = $error->getMessage();
						}
					}

					$dispatcher->trigger('onValidateCartShipmentForm', array('com_sellacious.cart', $data, &$shipmentErrors));
				}
			}
		}

		return $shipmentErrors;
	}

	/**
	 * Method to apply shop rules on shipping
	 *
	 * @param  ShippingQuote  $shipping  The shipping quote
	 * @param  Cart\Item[]    $items     The items in the shipping
	 *
	 * @return  ShippingQuote
	 *
	 * @since   2.4.0
	 */
	public function applyShopruleOnShipping($shipping, $items)
	{
		$quantity      = 0;
		$purchaseValue = 0;

		foreach ($items as $item)
		{
			if ($item->isShippable())
			{
				$itemQuantity = $item->getQuantity();
				$price        = $item->getPrice();
				$quantity    += $itemQuantity;

				if (is_object($price))
				{
					$purchaseValue += $itemQuantity * $price->basic_price;
				}
			}
		}

		$shipping->shippingShopRules = $this->helper->shopRule->toShipping($shipping, $quantity,$purchaseValue);

		return $shipping;
	}
}
