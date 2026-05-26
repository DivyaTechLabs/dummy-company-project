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
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\User\UserHelper;

/**
 * Helper for mod_menu
 *
 * @since   1.2.1
 */
class ModSmartyMenuHelper
{
	/**
	 * Get a list of the available menus items.
	 *
	 * @param   ?int    $parentId  If provided then only the menu items under the said parent will be returned.
	 * @param   string  $location  One of 'main' (default), 'dashboard'
	 *
	 * @return  array  An array of the available menus (from the menu types table).
	 *
	 * @since   1.2.1
	 */
	public static function getMenus(?int $parentId = null, string $location = 'main'): array
	{
		$db     = JFactory::getDbo();
		$config = ConfigHelper::getInstance('com_sellacious');
		$type   = $config->get($location . '_menutype', '*');
		$query  = $db->getQuery(true);
		$items  = [];

		if ($type && $type !== '*')
		{
			$query->select('a.*')
				->from('#__menu AS a')
				->where('a.menutype = ' . $db->q($type))
				->where('a.published = 1')
				->order('a.lft');

			if ($parentId)
			{
				$query->where('parent_id = ' . $parentId);
			}
			else
			{
				$query->where('a.level = 1');
			}

			$db->setQuery($query);

			$items = $db->loadObjectList();
		}

		if (!$items)
		{
			$items    = static::loadPreset($location);
			$parentId = $parentId ?: 1;

			foreach ($items as &$item)
			{
				if ($item->parent_id != $parentId)
				{
					$item = null;
				}
			}

			$items = array_filter($items);
		}

		return static::filterMenus($items);
	}

	/**
	 * Get menu node for defined configuration of menu manager item
	 *
	 * @param   stdClass  $item
	 * @param   string    $defaultIcon
	 *
	 * @return  JSmartyMenuNode
	 *
	 * @since   2.4.0
	 */
	public static function getMenuNode(stdClass $item, string $defaultIcon = ''): JSmartyMenuNode
	{
		$link      = '#';
		$active    = false;
		$target    = null;
		$params    = new Registry($item->params);
		$class     = $params->get('menu-anchor_css', $defaultIcon);
		$activeUri = JUri::getInstance()->toString(['path', 'query', 'fragment']);

		if ($item->link)
		{
			$link   = $item->link;
			$active = $activeUri == JUri::base(true) . '/' . $link;
		}

		$drawerUrl = $item->drawerurl ?? '';

		if (isset($item->browserNav))
		{
			if ($item->browserNav == 2 && !$drawerUrl)
			{
				$drawerUrl = $link;
				$link      = 'javascript:void';
			}
			else
			{
				$target = $item->browserNav == 1 ? '_blank' : $target;
			}
		}

		return new JSmartyMenuNode($item->title, $link, 'class:' . $class, $active, $target, null, $drawerUrl);
	}

	/**
	 * Load menu items list from the xml
	 *
	 * @param   string  $location
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.5.0
	 */
	public static function loadPreset(string $location = 'main'): array
	{
		static $cache = [];

		if (!isset($cache[$location]))
		{
			// Create menu items for back-office
			$items = [];
			$file  = JPATH_SELLACIOUS . '/' . ($location === 'main' ? 'menu.xml' : $location . '-menu.xml');

			if (file_exists($file))
			{
				$menu = simplexml_load_file($file);

				if ($menu instanceof SimpleXMLElement)
				{
					static::createMenu($menu, [], $items);
				}
			}

			$cache[$location] = $items;
		}

		return $cache[$location];
	}

	/**
	 * Create the menu for sellacious Backoffice
	 *
	 * @param   SimpleXMLElement  $menu       The menu node to process
	 * @param   array             $inherited  The inherited attributes
	 * @param   array             $items      List to be populated
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	public static function createMenu(SimpleXMLElement $menu, array $inherited, array &$items)
	{
		// This will be reset on every new manifest that have <id></id> attribute entry in root
		static $id = 1;

		if ((string) $menu['type'] === 'components')
		{
			$event = EventHelper::trigger('onLoadMenu', ['context' => 'sellacious.mainmenu', 'menus' => []]);
			$menus = $event->getArgument('menus');

			foreach ($menus as $cMenu)
			{
				/** @var  SimpleXMLElement $cMenu */
				static::createMenu($cMenu, $inherited, $items);
			}

			return;
		}

		// Merge given attributes from parent menu item into the current
		$menuAttr   = $menu->attributes();
		$properties = $inherited;

		// Merge doesn't work with attributes iterator
		foreach ($menuAttr as $key => $property)
		{
			$properties[$key] = (string) $property;
		}

		$attributes = $menu->xpath('attributes');
		$attributes = array_merge($properties, array_map('strval', (array) $attributes[0]));

		// If we have an id use it, else create the menu with given properties
		if (!empty($attributes['id']))
		{
			$id = $attributes['id'];
		}
		else
		{
			$attributes['id'] = ++$id;

			$items[$id] = (object) $attributes;
		}

		$properties['parent_id'] = $attributes['id'];
		$properties['level']     = ($attributes['level'] ?? '0') + 1;

		// Now create the child menu items for this menu item
		foreach ($menu->xpath('menu') as $child)
		{
			static::createMenu($child, $properties, $items);
		}
	}

	/**
	 * Filter out the menu items which are not allowed to current user
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.1
	 */
	protected static function filterMenus(array $items): array
	{
		$menus = [];

		foreach ($items as $item)
		{
			$item->title  = JText::_($item->title);
			$item->params = new Registry($item->params);

			if (static::hasMenuPermission($item, $item->params) && static::isUserCategoryAllowed($item->params))
			{
				$menus[] = $item;
			}
		}

		return $menus;
	}

	/**
	 * Method to check menu item permission
	 *
	 * @param   stdClass  $item
	 * @param   Registry  $params
	 *
	 * @return  bool
	 *
	 * @since   2.6.1
	 */
	protected static function hasMenuPermission(stdClass $item, Registry $params): bool
	{
		$actions = (array) $params->get('menu-access');

		if (!$actions)
		{
			return true;
		}

		if (isset($item->component))
		{
			$component = $item->component;
		}
		elseif (isset($item->component_id) && $item->component_id > 0)
		{
			$component = static::getExtensionNameById($item->component_id);
		}
		else
		{
			$component = 'com_sellacious';
		}

		foreach ($actions as $action)
		{
			if (AccessHelper::getAllowed('')->get($action) || AccessHelper::getAllowed($component)->get($action))
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Method to match menu item's user category selections
	 *
	 * @param   Registry  $params
	 *
	 * @return  bool
	 *
	 * @since   2.6.1
	 */
	protected static function isUserCategoryAllowed(Registry $params): bool
	{
		$option   = (string) $params->get('user_categories');
		$selected = (array) $params->get('user_categories_choices');

		if ($option === '')
		{
			return true;
		}

		$me         = JFactory::getUser();
		$categories = UserHelper::getGroupsByUser($me->id);
		$admins     = UserHelper::getSuperUsers();
		$matches    = count(array_intersect($selected, $categories));
		$isAdmin    = in_array($me->id, $admins);

		if ($option === 'selected')
		{
			return $isAdmin ? in_array('root', $selected) : $matches > 0;
		}

		if ($option === 'except')
		{
			return $isAdmin ? !in_array('root', $selected) : $matches === 0;
		}

		return true;
	}

	/**
	 * Get Extension name by its id
	 *
	 * @param   int  $id
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function getExtensionNameById(int $id): string
	{
		static $extensions = null;

		if (isset($extensions[$id]))
		{
			return $extensions[$id];
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.element')
			->from($db->qn('#__extensions', 'a'))
			->where('a.extension_id = ' . $id);

		return $extensions[$id] = $db->setQuery($query)->loadResult();
	}
}
