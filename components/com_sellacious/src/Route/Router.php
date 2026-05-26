<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Component\ComSellacious\Route;

use JApplicationCms;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Component\ComponentRecord;
use Joomla\Uri\Uri;
use JRouter;
use Sellacious\Component\ComSellacious\Route\View\CategoriesViewRoute;
use Sellacious\Component\ComSellacious\Route\View\ResetViewRoute;
use Sellacious\Component\ComSellacious\Route\View\StoresViewRoute;
use Sellacious\Component\ComSellacious\Route\View\StoreViewRoute;
use Sellacious\Component\ComSellacious\Route\View\ManufacturersViewRoute;
use Sellacious\Component\ComSellacious\Route\View\ManufacturerViewRoute;
use Sellacious\Component\ComSellacious\Route\View\ProductsViewRoute;
use Sellacious\Component\ComSellacious\Route\View\ProductViewRoute;

defined('_JEXEC') or die;

/**
 * Main router class
 *
 * @since  2.4.1
 */
class Router
{
	/**
	 * The site router instance
	 *
	 * @var  JRouter
	 *
	 * @since   2.4.1
	 */
	protected $router;

	/**
	 * Sef mode flag
	 *
	 * @var   bool
	 *
	 * @since   2.4.1
	 */
	protected $sef;

	/**
	 * The component record instance
	 *
	 * @var   ComponentRecord
	 *
	 * @since   2.4.1
	 */
	protected $component;

	/**
	 * Application instance
	 *
	 * @var   CMSApplication
	 *
	 * @since   2.4.1
	 */
	protected $app;

	/**
	 * Constructor
	 *
	 * @since   2.4.1
	 */
	public function __construct()
	{
		$this->app       = JApplicationCms::getInstance('site');
		$this->component = ComponentHelper::getComponent('com_sellacious');
	}

	/**
	 * Register the router rules
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function register()
	{
		if ($this->app->get('sef', 0))
		{
			$this->router = $this->app->getRouter('site');
			$this->router->attachBuildRule([$this, 'buildSef'], JRouter::PROCESS_BEFORE);
			$this->router->attachParseRule([$this, 'parseSef'], JRouter::PROCESS_AFTER);
		}
	}

	/**
	 * Build the sef route
	 *
	 * @param   JRouter  $router
	 * @param   Uri      $uri
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function buildSef(JRouter $router, Uri $uri)
	{
		$option = (string) $uri->getVar('option');
		$view   = (string) $uri->getVar('view');
		$layout = (string) $uri->getVar('layout');

		if ($option !== (string) $this->component->option)
		{
			return;
		}

		$menu = $this->app->getMenu();

		/*
		Menu renderer may remove all the query parameters except Itemid & options to enforce using menu alias,
		so we fetch the missing query parameters from the menu item itself
		*/
		if ($view === '')
		{
			$menuId = (string) $uri->getVar('Itemid');
			$item   = $menu->getItem($menuId);

			if (!is_object($item))
			{
				return;
			}

			$query = $item->query;
			$view  = isset($query['view']) ? $query['view'] : '';
		}
		elseif ($view)
		{
			$query = $uri->getQuery(true);
		}

		$vRouter = $this->getViewRouter($view, $layout);

		if (!$menu || !$vRouter)
		{
			return;
		}

		$vRouter->setMenu($menu);
		$vRouter->preprocess($query);

		$route = $vRouter->getRouteBase($query);

		if ($route === null)
		{
			return;
		}

		$segments = $vRouter->build($query);

		$path = $uri->getPath() . ($route ? '/' . $route : '') . '/' . implode('/', $segments);

		$uri->setQuery($query);
		$uri->setPath(rtrim($path, '/'));
	}

	/**
	 * Parse the sef route
	 *
	 * @param   JRouter  $router
	 * @param   Uri      $uri
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public function parseSef(JRouter $router, Uri $uri)
	{
		$option = (string) $router->getVar('option');

		if ($option !== (string) $this->component->option)
		{
			return [];
		}

		if ($uri->getPath() === '')
		{
			return [];
		}

		$item = $this->app->getMenu()->getActive();

		if (!isset($item, $item->query, $item->query['view']))
		{
			return [];
		}

		$layout  = isset($item->query['layout']) ? $item->query['layout'] : 'default';
		$vRouter = $this->getViewRouter($item->query['view'], $layout);

		if (!$vRouter)
		{
			return [];
		}

		$vars     = array_merge($router->getVars(), $item->query);
		$segments = explode('/', $uri->getPath());

		$query = $vRouter->parse($segments, $vars);

		return array_merge($router->getVars(), $item->query, $query);
	}

	/**
	 * Get the view router instance
	 *
	 * @param   string  $view
	 * @param   string  $layout
	 *
	 * @return  BaseViewRoute
	 *
	 * @since   2.4.1
	 */
	public function getViewRouter($view, $layout = 'default')
	{
		switch ($view)
		{
			case 'categories':
				return new CategoriesViewRoute;
			case 'manufacturers':
				return new ManufacturersViewRoute;
			case 'manufacturer':
				return new ManufacturerViewRoute;
			case 'products':
				return new ProductsViewRoute;
			case 'product':
				return new ProductViewRoute;
			case 'stores':
				return new StoresViewRoute;
			case 'store':
				return new StoreViewRoute;
			case 'reset':
				return new ResetViewRoute;
			default:
				return null;
		}
	}
}
