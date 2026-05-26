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
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

jimport('sellacious.loader');

if (class_exists('SellaciousHelper')):

	/**
	 * Routing class from component
	 *
	 * @since   2.4.0
	 *
	 * @note   IN FUTURE VERSIONS THIS CLASS IS EXPECTED TO ALLOW USER-DEFINED ROUTING ALGORITHM USING ROUTER OVERRIDE CLASSES.
	 */
	class SellaciousopcRouter extends JComponentRouterBase
	{
		/**
		 * @var   string
		 *
		 * @since   2.4.0
		 */
		protected $component = 'com_sellaciousopc';

		/**
		 * @var   int
		 *
		 * @since   2.4.0
		 */
		protected $componentId;

		/**
		 * @var   \SellaciousHelper
		 *
		 * @since   2.4.0
		 */
		protected $helper;

		/**
		 * @var   \JDatabaseDriver
		 *
		 * @since   2.4.0
		 */
		protected $db;

		/**
		 * @var   array
		 *
		 * @since   2.4.0
		 */
		protected $lookup;

		/**
		 * @var   array
		 *
		 * @since   2.4.0
		 */
		protected $views = array();

		/**
		 * @var   Registry
		 *
		 * @since   2.4.0
		 */
		protected $viewSegments;

		/**
		 * @var   array
		 *
		 * @since   2.4.0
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
		 * @since   2.4.0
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

			$this->addView('opc', array('empty'));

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
		 * @since   2.4.0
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
		 * @since   2.4.0
		 */
		public function getView($name)
		{
			return isset($this->views[$name]) ? $this->views[$name] : null;
		}

		/**
		 * Return an custom segment for a registered view
		 *
		 * @param   array  $query  The url query
		 *
		 * @return  string  The sef segment
		 *
		 * @since   2.4.0
		 */
		public function getViewSegment(&$query)
		{
			$seg = null;

			// If we don't have a view, do not add view segment
			if (!isset($query['view']))
			{
				return $seg;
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
		 * @since   2.4.0
		 */
		public function preprocess($query)
		{
			// Its important to not use default view else we'd fail on Itemid only URLs
			$vName = isset($query['view']) ? $query['view'] : null;

			$view = $this->getView($vName);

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
		 * @since   2.4.0
		 */
		public function build(&$query)
		{
			if (!isset($query['view']))
			{
				return array();
			}

			$item = $this->menu->getItem($query['Itemid']);

			// If we do not have a component menu item of our own, we cannot have a custom sef route
			if ($item->component != $this->component)
			{
				// @2018-12-08: v1.6.1 @ We allow routing for non-sellacious menu Itemid which use this router
				// return array();
			}

			$view = $this->getView($query['view']);

			if (!$view)
			{
				// This is an unknown view
				return array();
			}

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
		 * This method is meant to transform the human readable URL back into
		 * query parameters. It is only executed when SEF mode is switched on.
		 *
		 * @param   array  &$segments  The segments of the URL to parse.
		 *
		 * @return  array  The URL attributes to be used by the application.
		 *
		 * @since   2.4.0
		 */
		public function parse(&$segments)
		{
			$active = $this->menu->getActive();
			$vars   = $active ? $active->query : array();

			// Remove default view parameter, its always override'able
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
			else
			{
				return $vars;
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
		 * @since   2.4.0
		 */
		protected function getOpcSegments(&$query)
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
		 * Parse the sef route segments for the given query URL
		 *
		 * @param   array  $segments  The SEF route segments
		 *
		 * @return  array
		 *
		 * @since   2.4.0
		 */
		protected function parseOpcSegments(&$segments)
		{
			$vars = array();
			$view = $this->getView('opc');

			if (count($segments) && in_array($segments[0], $view->layouts))
			{
				$vars['layout'] = array_shift($segments);
			}

			return $vars;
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
	 * @since   2.4.0
	 *
	 * @deprecated  4.0  Use Class based routers instead
	 */
	function sellaciousopcBuildRoute(&$query)
	{
		$app    = JFactory::getApplication();
		$router = new SellaciousopcRouter($app, $app->getMenu());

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
	 * @since   2.4.0
	 *
	 * @deprecated  4.0  Use Class based routers instead
	 */
	function sellaciousopcParseRoute($segments)
	{
		$app    = JFactory::getApplication();
		$router = new SellaciousopcRouter($app, $app->getMenu());

		return $router->parse($segments);
	}

endif;
