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
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

jimport('sellacious.loader');

if (class_exists('SellaciousHelper')):

/**
 * Routing class from a component
 *
 * @since   1.5.0
 */
class SellaciousRouter extends JComponentRouterBase
{
	/**
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $component = 'com_sellacious';

	/**
	 * @var   int
	 *
	 * @since   1.5.0
	 */
	protected $componentId;

	/**
	 * @var   \SellaciousHelper
	 *
	 * @since   1.6.0
	 */
	protected $helper;

	/**
	 * @var   \JDatabaseDriver
	 *
	 * @since   1.5.0
	 */
	protected $db;

	/**
	 * @var   array
	 *
	 * @since   1.5.0
	 */
	protected $lookup;

	/**
	 * @var   array
	 *
	 * @since   1.5.0
	 */
	protected $views = array();

	/**
	 * @var   Registry
	 *
	 * @since   1.5.2
	 */
	protected $viewSegments;

	/**
	 * @var   array
	 *
	 * @since   1.6.0
	 */
	protected $viewMap = array();

	/**
	 * Class constructor.
	 *
	 * @param   JApplicationCms  $app   Application-object that the router should use
	 * @param   JMenu            $menu  Menu-object that the router should use
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	public function __construct($app = null, $menu = null)
	{
		parent::__construct($app, $menu);

		$component         = JComponentHelper::getComponent($this->component);
		$this->componentId = $component->id;
		$this->db          = JFactory::getDbo();
		$this->helper      = SellaciousHelper::getInstance();

		$config   = ConfigHelper::getInstance('com_sellacious');
		$segments = $config->get('frontend_sef', array());

		$this->viewSegments = new Registry($segments);

		$this->addView('sellacious');
		$this->addView('addresses');
		$this->addView('coupons');
		$this->addView('shoprules');
		$this->addView('cart', array('aio', 'cancelled', 'complete', 'empty', 'failed'));
		$this->addView('compare', array(), 'c');
		$this->addView('downloads');
		$this->addView('license', array(), 'id');
		$this->addView('messages');
		$this->addView('order', array('invoice', 'password', 'payment', 'print', 'receipt'), 'id');
		$this->addView('orders');
		$this->addView('profile');
		$this->addView('register', array(), 'catid');
		$this->addView('reviews');
		$this->addView('rmarequests');
		$this->addView('search');
		$this->addView('seller', array('complete'), 'catid');
		$this->addView('store', array(), 'id');
		$this->addView('stores');
		$this->addView('transactions');
		$this->addView('transaction');
		$this->addView('favoritestores', array(), 'user_id');
		$this->addView('wishlist', array(), 'user_id');

		// Build viewMap only after all viewSegments have been initialised
		$this->viewMap = array_flip($this->viewSegments->flatten('/'));
	}

	/**
	 * Register a new view to the router
	 *
	 * @param   string    $name     The view name
	 * @param   string[]  $layouts  The layout names other than default
	 * @param   string    $key      The key name for the view items
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 *
	 * @deprecated  2.5
	 */
	protected function addView($name, $layouts = array(), $key = null)
	{
		array_unshift($layouts, 'default');

		$view = new stdClass;

		$view->name    = $name;
		$view->layouts = $layouts;
		$view->key     = $key;

		$this->views[$view->name] = $view;

		$this->viewSegments->def($name . '.default', $name);
	}

	/**
	 * Return an array of registered view objects
	 *
	 * @param   string  $name  The view name
	 *
	 * @return  stdClass  Selected item from registered view objects
	 *
	 * @since   1.5.0
	 *
	 * @deprecated  2.5
	 */
	public function getView($name)
	{
		return isset($this->views[$name]) ? $this->views[$name] : null;
	}

	/**
	 * Return a custom segment for a registered view
	 *
	 * @param   array  $query  The url query
	 *
	 * @return  string  The sef segment
	 *
	 * @since   1.6.0
	 *
	 * @deprecated  2.5
	 */
	public function getViewSegment(&$query)
	{
		$seg = null;

		// If we don't have a view, do not add view segment
		if (!isset($query['view']))
		{
			return null;
		}

		if (isset($query['layout']))
		{
			$key = $query['view'] . '.' . $query['layout'];

			if ($seg = $this->viewSegments->get($key))
			{
				unset($query['layout']);
			}
		}

		if (!$seg)
		{
			$key = $query['view'] . '.default';
			$seg = $this->viewSegments->get($key);
		}

		unset($query['view']);

		return $seg;
	}

	/**
	 * Generic method to preprocess a URL. This will try to obtain the appropriate menu Itemid for the specific query.
	 *
	 * @param   array  $query  An associative array of URL arguments
	 *
	 * @return  array  The URL arguments to use to assemble the subsequent URL.
	 *
	 * @since   1.5.0
	 */
	public function preprocess($query)
	{
		// It's important to not use default view else we'd fail on Itemid only URLs
		$vName = isset($query['view']) ? $query['view'] : null;

		$view = $this->getView($vName);

		// If we don't recognise the view, skip it
		if (!$view)
		{
			return $query;
		}

		$lang   = isset($query['lang']) ? $query['lang'] : '*';
		$layout = isset($query['layout']) ? $query['layout'] : null;
		$key    = isset($view->key, $query[$view->key]) ? $query[$view->key] : null;
		$links  = array();

		if ($view->key)
		{
			if ($layout)
			{
				$links[] = 'index.php?option=' . $this->component . '&view=' . $vName . '&layout=' . $layout . '&' . $view->key . '=' . $key;
			}

			$links[] = 'index.php?option=' . $this->component . '&view=' . $vName . '&' . $view->key . '=' . $key;
		}
		elseif ($layout)
		{
			$links[] = 'index.php?option=' . $this->component . '&view=' . $vName . '&layout=' . $layout;
		}

		$links[] = 'index.php?option=' . $this->component . '&view=' . $vName;
		$links[] = 'index.php?option=' . $this->component . '&view=' . str_replace('com_', '', $this->component);
		$links[] = 'index.php?option=' . $this->component;

		foreach ($links as $link)
		{
			$keys = array('component_id' => $this->componentId, 'link' => $link, 'language' => array($lang, '*'));
			$item = $this->menu->getItems(array_keys($keys), array_values($keys), true);

			if (is_object($item))
			{
				$query['Itemid'] = $item->id;

				return $query;
			}
		}

		// Not anymore: Check if the active menuitem matches the requested language and this component

		// If not found, return language specific home link
		$default = $this->menu->getDefault($lang);

		if (!empty($default->id))
		{
			$query['Itemid'] = $default->id;
		}

		return $query;
	}

	/**
	 * Build method for URLs
	 *
	 * @param   array  &$query  Array of query elements
	 *
	 * @return  array  Array of URL segments
	 *
	 * @since   1.5.0
	 */
	public function build(&$query)
	{
		// If the view name is not known, we cannot perform routing
		if (!isset($query['view']))
		{
			return array();
		}

		$view = $this->getView($query['view']);

		if (!$view)
		{
			// This is an unknown view
			return array();
		}

		$item = $this->menu->getItem($query['Itemid']);

		// Remove parameters that are already in the menu item
		if (isset($item->query['view']) && $item->query['view'] === $query['view'])
		{
			unset($query['view']);

			if (isset($view->key, $item->query[$view->key], $query[$view->key]) && $item->query[$view->key] == $query[$view->key])
			{
				unset($query[$view->key]);
			}

			if (isset($item->query['layout'], $query['layout']) && $item->query['layout'] === $query['layout'])
			{
				unset($query['layout']);
			}
		}

		$segments = array();

		/**
		 * Perform SEF route only if -
		 * - Menu Item is non-sellacious menu
		 * - Menu Item has not view [OR]
		 * - Menu Item has default view that we don't see as a view at all, equivalent to not having a view [OR]
		 * - The query has not view to be made as segment
		 *
		 * This is to prevent segments for view twice - menu item + query.
		 */
		if ($item->component != $this->component ||
		    !isset($item->query['view']) ||
		    !isset($query['view']) ||
		    $item->query['view'] == str_replace('com_', '', $this->component))
		{
			// Now build the segments for the specific view by calling the appropriate method if available
			$method   = 'get' . ucfirst($view->name) . 'Segments';
			$segments = is_callable(array($this, $method)) ? call_user_func_array(array($this, $method), array(&$query)) : array();
		}

		return $segments;
	}

	/**
	 * Parse method for URLs
	 * This method is meant to transform the human-readable URL back into
	 * query parameters. It is only executed when SEF mode is switched on.
	 *
	 * @param   array  &$segments  The segments of the URL to parse.
	 *
	 * @return  array  The URL attributes to be used by the application.
	 *
	 * @since   1.5.0
	 */
	public function parse(&$segments)
	{
		$active = $this->menu->getActive();
		$vars   = $active ? $active->query : array();

		// Remove default view parameter, it is always overrideable
		if (isset($vars['view']) && $vars['view'] == str_replace('com_', '', $this->component))
		{
			unset($vars['view']);
		}

		if (isset($vars['view']))
		{
			// We don't need to find the view, its set by menu already.
		}
		elseif (array_key_exists($segments[0], $this->viewMap))
		{
			// We'll get view (and maybe layout) from the segments.
			$viewLayout = $this->viewMap[$segments[0]];

			@list($viewName, $layoutName) = explode('/', $viewLayout, 2);

			$vars['view'] = $viewName;

			$view = $this->getView($viewName);

			if (!isset($vars['layout']) && isset($layoutName) && in_array($layoutName, $view->layouts))
			{
				$vars['layout'] = $layoutName;
			}

			array_shift($segments);
		}

		// Now build the segments for the specific view by calling the appropriate method if available and needed
		if (count($segments))
		{
			$method = 'parse' . ucfirst($vars['view']) . 'Segments';
			$query  = is_callable(array($this, $method)) ? call_user_func_array(array($this, $method), array(&$segments, $vars)) : array();

			$vars = array_merge($vars, $query);
		}

		return $vars;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getAddressesSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getCartSegments(&$query)
	{
		$segments = (array) $this->getViewSegment($query);

		if (isset($query['layout']))
		{
			$segments[] = $query['layout'];

			unset($query['layout']);
		}

		return $segments;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getCompareSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getDownloadsSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getLicenseSegments(&$query)
	{
		$segments = (array) $this->getViewSegment($query);

		$view = $this->getView('license');

		if (isset($query[$view->key]))
		{
			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('a.alias')
					->from($this->db->qn('#__sellacious_licenses', 'a'))
					->where('a.id = ' . (int) $query[$view->key]);

				$value = $this->db->setQuery($sql)->loadResult();

				if ($value)
				{
					$segments[] = urlencode($value);

					unset($query[$view->key]);
				}
			}
			catch (Exception $e)
			{
				// Ignore, the query parameter remains and no segments are added
			}
		}

		return $segments;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getOrderSegments(&$query)
	{
		$segments = (array) $this->getViewSegment($query);

		$found = false;
		$view  = $this->getView('order');

		if (isset($query[$view->key]))
		{
			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('a.order_number')
					->from($this->db->qn('#__sellacious_orders', 'a'))
					->where('a.id = ' . (int) $query[$view->key]);

				$value = $this->db->setQuery($sql)->loadResult();

				if ($value)
				{
					$found = true;

					$segments[] = urlencode($value);

					unset($query[$view->key]);
				}
			}
			catch (Exception $e)
			{
				// Ignore, the query parameter remains and no segments are added
			}
		}

		// Process layout parameter only if an order number was found
		if ($found && isset($query['layout']))
		{
			$segments[] = $query['layout'];

			unset($query['layout']);
		}

		return $segments;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getOrdersSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getRmarequestsSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getProfileSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getRegisterSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getReviewsSegments(&$query)
	{
		$segments = array();

		/*
		if (isset($query['product_id']))
		{
			$variantId      = isset($query['variant_id']) ? $query['variant_id'] : 0;
			$tQuery         = array();
			$tQuery['view'] = 'categories';
			$tQuery['p']    = $this->helper->product->getCode($query['product_id'], $variantId, 0);
			$tQuery['lang'] = isset($query['lang']) ? $query['lang'] : null;

			$segments = $this->getProductSegments($tQuery);

			if (isset($tQuery['Itemid']))
			{
				$query['Itemid'] = $tQuery['Itemid'];
			}

			if ($segments)
			{
				$segments[] = 'reviews';

				unset($query['view']);
				unset($query['product_id']);
				unset($query['variant_id']);
			}
		}
		elseif (isset($query['seller_uid']))
		{
			$segments = (array) $this->getViewSegment($query);

			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('s.code')->from($this->db->qn('#__sellacious_sellers', 's'))->where('s.user_id = ' . (int) $query['seller_uid']);

				$value = $this->db->setQuery($sql)->loadResult();

				if ($value)
				{
					$segments[] = $this->viewSegments->get('seller.default');
					$segments[] = urlencode($value);

					unset($query['view']);
					unset($query['seller_uid']);
				}
			}
			catch (Exception $e)
			{
				// Ignore, the query parameter remains and no segments are added
			}
		}
		*/

		return $segments;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getSearchSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getSellerSegments(&$query)
	{
		$segments = (array) $this->getViewSegment($query);

		// We currently skip catid mapping to alias segments

		return $segments;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getStoreSegments(&$query)
	{
		$segments = (array) $this->getViewSegment($query);

		$view = $this->getView('store');

		if (isset($query[$view->key]))
		{
			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('s.code')->from($this->db->qn('#__sellacious_sellers', 's'))->where('s.user_id = ' . (int) $query[$view->key]);

				$value = $this->db->setQuery($sql)->loadResult();

				if ($value)
				{
					$segments[] = urlencode($value);

					unset($query[$view->key]);
				}
			}
			catch (Exception $e)
			{
				// Ignore, the query parameter remains and no segments are added
			}
		}

		return $segments;
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getStoresSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function getWishlistSegments(&$query)
	{
		return (array) $this->getViewSegment($query);
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function parseCartSegments(&$segments)
	{
		$vars = array();
		$view = $this->getView('cart');

		if (count($segments) && in_array($segments[0], $view->layouts))
		{
			$vars['layout'] = array_shift($segments);
		}

		return $vars;
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function parseLicenseSegments(&$segments)
	{
		$vars = array();
		$view = $this->getView('license');

		if (count($segments))
		{
			$license = array_shift($segments);

			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('a.id')->from($this->db->qn('#__sellacious_licenses', 'a'))->where('a.alias = ' . $this->db->q($license));

				$lId = $this->db->setQuery($sql)->loadResult();

				if ($lId)
				{
					$vars[$view->key] = $lId;
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		return $vars;
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function parseOrderSegments(&$segments)
	{
		$vars = array();
		$view = $this->getView('order');

		if (count($segments))
		{
			$oNum = array_shift($segments);

			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('a.id')->from($this->db->qn('#__sellacious_orders', 'a'))->where('a.order_number = ' . $this->db->q($oNum));

				$orderId = $this->db->setQuery($sql)->loadResult();

				if ($orderId)
				{
					$vars[$view->key] = $orderId;
				}
			}
			catch (Exception $e)
			{
				// Todo: Throw 404
				// Ignore
			}
		}

		if (count($segments) && in_array($segments[0], $view->layouts))
		{
			$vars['layout'] = array_shift($segments);
		}

		return $vars;
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function parseSellerSegments(&$segments)
	{
		$vars = array();
		$view = $this->getView('seller');

		if (count($segments))
		{
			$seller = array_shift($segments);

			try
			{
				$sql = $this->db->getQuery(true);

				$sql->select('a.user_id')->from($this->db->qn('#__sellacious_sellers', 'a'))->where('a.code = ' . $this->db->q($seller));

				$sId = $this->db->setQuery($sql)->loadResult();

				if ($sId)
				{
					$vars[$view->key] = $sId;
				}
			}
			catch (Exception $e)
			{
				// Todo: Throw 404
				// Ignore
			}
		}

		if (count($segments) && in_array($segments[0], $view->layouts))
		{
			$vars['layout'] = array_shift($segments);
		}

		return $vars;
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 *
	 * @return  array
	 *
	 * @since   1.7.0
	 */
	protected function parseReviewsSegments(&$segments)
	{
		$vars = array();

		if (count($segments))
		{
			$segment  = $this->viewSegments->get('seller.default');
			$fragment = array_shift($segments);
			$seller   = array_shift($segments);

			if ($fragment == $segment && strlen($seller))
			{
				try
				{
					$sql = $this->db->getQuery(true);

					$sql->select('a.user_id')->from($this->db->qn('#__sellacious_sellers', 'a'))->where('a.code = ' . $this->db->q($seller));

					$sId = $this->db->setQuery($sql)->loadResult();

					if ($sId)
					{
						$vars['seller_uid'] = $sId;
					}
				}
				catch (Exception $e)
				{
					// Todo: Throw 404
					// Ignore
				}
			}
		}

		return $vars;
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function parseStoresSegments(&$segments)
	{
		return array();
	}
}

/**
 * Sellacious router functions
 *
 * These functions are proxies for the new router interface for old SEF extensions.
 *
 * @param   array  &$query  An array of URL arguments
 *
 * @return  array  The URL arguments to use to assemble the subsequent URL.
 *
 * @throws  Exception
 *
 * @since   1.5.0
 *
 * @deprecated  4.0  Use Class based routers instead
 */
function sellaciousBuildRoute(&$query)
{
	$app    = JFactory::getApplication();
	$router = new SellaciousRouter($app, $app->getMenu());

	return $router->build($query);
}

/**
 * Parse the segments of a URL.
 *
 * This function is a proxy for the new router interface for old SEF extensions.
 *
 * @param   array  $segments  The segments of the URL to parse.
 *
 * @return  array  The URL attributes to be used by the application.
 *
 * @throws  Exception
 *
 * @since   1.5.0
 *
 * @deprecated  4.0  Use Class based routers instead
 */
function sellaciousParseRoute($segments)
{
	$app    = JFactory::getApplication();
	$router = new SellaciousRouter($app, $app->getMenu());

	return $router->parse($segments);
}


endif;
