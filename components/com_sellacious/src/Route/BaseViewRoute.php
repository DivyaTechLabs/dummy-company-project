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

use JMenuItem;
use JMenuSite;
use Joomla\CMS\Component\ComponentHelper;

defined('_JEXEC') or die;

/**
 * BaseViewRoute
 *
 * @since  2.4.1
 */
abstract class BaseViewRoute
{
	/**
	 * The active component name
	 *
	 * @var  string
	 *
	 * @since   2.4.1
	 */
	protected $component;

	/**
	 * The route view name
	 *
	 * @var  string
	 *
	 * @since   2.4.1
	 */
	protected $name;

	/**
	 * The layouts in this view
	 *
	 * @var  string[]
	 *
	 * @since   2.4.1
	 */
	protected $layouts = [];

	/**
	 * The key parameter name for view (e.g. - id)
	 *
	 * @var  string
	 *
	 * @since   2.4.1
	 */
	protected $key;

	/**
	 * The active menu instance
	 *
	 * @var  JMenuSite
	 *
	 * @since   2.4.1
	 */
	protected $menu;

	/**
	 * The active menu item instance
	 *
	 * @var  JMenuItem
	 *
	 * @since   2.4.2
	 */
	protected $item;

	/**
	 * Constructor
	 *
	 * @param   string    $component
	 * @param   string    $name
	 * @param   string[]  $layouts
	 * @param   string    $key
	 *
	 * @since   2.4.1
	 */
	public function __construct($component, $name, array $layouts = [], $key = '')
	{
		$this->component = ComponentHelper::getComponent($component);
		$this->name      = $name;
		$this->layouts   = $layouts;
		$this->key       = $key;
	}

	/**
	 * Get the route name
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getName()
	{
		return $this->name;
	}

	/**
	 * Set the menu instance
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function setMenu(JMenuSite $menu)
	{
		$this->menu = $menu;
	}

	/**
	 * Set the menu instance
	 *
	 * @return  void
	 *
	 * @since   2.4.2
	 */
	public function setActive(JMenuItem $item)
	{
		$this->item = $item;
	}

	/**
	 * Generic method to preprocess a URL
	 * This will try to obtain the appropriate menu Itemid for the specific query
	 *
	 * @param   array  $query  An associative array of URL arguments
	 *
	 * @return  static
	 *
	 * @since   2.4.1
	 */
	abstract public function preprocess(array &$query);

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array  The generated segments
	 *
	 * @since   2.4.1
	 */
	abstract public function build(array &$query);

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 * @param   array  $vars      The already evaluated variables
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	abstract public function parse(array &$segments, array $vars);

	/**
	 * The route to prepend the sef route from the active menu for component reach
	 *
	 * @param   array  $query
	 *
	 * @return  string
	 *
	 * @since   2.4.2
	 */
	public function getRouteBase(array &$query)
	{
		// IMPORTANT: This check is required here
		// The earlier match is for the router component and here we match for the active menu item component
		if (isset($this->item->component, $query['option']) && $this->item->component === $query['option'])
		{
			$this->cleanup($query);

			return $this->item->home ? '' : $this->item->route;
		}

		return null;
	}

	/**
	 * Remove parameters that are already in the menu item
	 *
	 * @param   array  $query
	 *
	 * @return  static
	 *
	 * @since   2.4.1
	 */
	protected function cleanup(array &$query)
	{
		unset($query['option']);
		unset($query['Itemid']);

		if (isset($this->item->query['view'], $query['view']) && $this->item->query['view'] === $query['view'])
		{
			unset($query['view']);
		}

		if (isset($this->item->query['layout'], $query['layout']) && $this->item->query['layout'] === $query['layout'])
		{
			unset($query['layout']);
		}

		if ($this->key && isset($this->item->query[$this->key], $query[$this->key]) && $this->item->query[$this->key] === $query[$this->key])
		{
			unset($query[$this->key]);
		}

		return $this;
	}

	/**
	 * Get the supported layout names for this view
	 *
	 * @return  string[]
	 *
	 * @since   2.4.2
	 */
	public function getLayouts()
	{
		return $this->layouts;
	}
}
