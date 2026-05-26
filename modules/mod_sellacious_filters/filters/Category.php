<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\ProductsFilter;

use Exception;
use JModuleHelper;
use JObject;
use JRoute;
use JText;
use Sellacious\Config\ConfigHelper;
use stdClass;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class Category extends AbstractFilter
{
	/**
	 * Flag to indicate whether a list is limited due to configured limit and has more items to show
	 *
	 * @var  bool
	 *
	 * @since   2.4.0
	 */
	protected $is_limited = false;

	/**
	 * Method to render the frontend filter vue template
	 *
	 * @param   string  $prefix
	 * @param   string  $name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function renderTemplates($prefix, $name = null)
	{
		parent::renderTemplates($prefix, $name);

		$name = $name ?: $this->getName();
		$path = JModuleHelper::getLayoutPath('mod_sellacious_filters', 'default_' . $name . '_single.vue');

		$this->loadTemplate($prefix . $name . '-single', $path);
	}

	/**
	 * Get the list options for this filter section
	 *
	 * @param   JObject  $state
	 * @param   bool     $showAll
	 * @param   array    $params
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getOptions(JObject $state, $showAll = false, array $params = null)
	{
		$limit   = $showAll ? null : $this->getCfg('categories_limit', 10);
		$catId   = (int) $state->get('filter.category_id', 1);
		$storeId = (int) $state->get('filter.shop_uid');

		$items = $this->getCategories($catId, $storeId, $limit);

		return array(
			'items'   => $items,
			'limited' => $this->is_limited,
		);
	}

	/**
	 * Get All Categories List
	 *
	 * @param   int  $catId    Selected category id
	 * @param   int  $storeId  Selected category id
	 * @param   int  $limit    The no. of records to show in current level
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getCategories($catId, $storeId, $limit = null)
	{
		$level      = (int) $this->getCfg('categories_levels', 2);
		$current    = $this->helper->category->getItem($catId);
		$categories = array();

		try
		{
			$config  = ConfigHelper::getInstance('com_sellacious');
			$allowed = $config->get('allowed_product_type', 'both');
			$package = $config->get('allowed_product_package', 1);
		}
		catch (Exception $e)
		{
			$allowed = 'both';
			$package = 1;
		}

		$allowed = $allowed === 'both' ? array('product/physical', 'product/electronic') : array('product/' . $allowed);

		if ($package)
		{
			$allowed[] = 'product/package';
		}

		$filter = array(
			'list.select' => 'a.id, a.title, a.parent_id, a.type, a.lft, a.rgt',
			'type'        => $allowed,
			'state'       => 1,
			'list.order'  => array('a.lft ASC'),
		);

		// Load parents upto set level
		if ($current && $current->id > 1)
		{
			$where = array(
				'a.lft <= ' . (int) $current->lft . ' AND a.rgt >= ' . (int) $current->rgt,
				'a.level >= ' . max(0, $current->level - $level)
			);

			$filter['list.where'] = $where;

			$categories = (array) $this->helper->category->loadObjectList($filter, 'id');
		}

		if (count($categories) <= $level)
		{
			$rootId = 1;
			$root   = array(1 => (object) array('id' => 1, 'parent_id' => 0));

			$categories = array_replace($root, $categories);
		}
		else
		{
			$first  = reset($categories);
			$rootId = $first->id;
		}

		foreach ($categories as $category)
		{
			$this->prepare($category, $storeId);

			if (isset($categories[$category->parent_id]))
			{
				$categories[$category->parent_id]->children[] = $category;
			}
		}

		// Load immediate children only
		$filter['list.where'] = 'a.parent_id = ' . (int) $catId;

		if ($limit)
		{
			$filter['list.limit'] = $limit + 1;
		}

		$children = (array) $this->helper->category->loadObjectList($filter, 'id');

		if ($limit && count($children) > $limit)
		{
			$this->is_limited = true;

			$children = array_slice($children, 0, -1, true);
		}

		foreach ($children as $child)
		{
			$this->prepare($child, $storeId);
		}

		$categories[$current->id]->active   = true;
		$categories[$current->id]->children = $children;

		return [$rootId => $categories[$rootId]];
	}

	/**
	 * Prepare the category record with required properties for rendering
	 *
	 * @param   stdClass  $category
	 * @param   int       $storeId
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function prepare($category, $storeId)
	{
		$category->id = (int) $category->id;

		$this->helper->translation->translateRecord($category, 'sellacious_categories');

		if ($storeId)
		{
			$category->link = JRoute::_('index.php?option=com_sellacious&view=store&id=' . $storeId . '&category_id=' . $category->id, false);
		}
		else
		{
			$category->link = JRoute::_('index.php?option=com_sellacious&view=products&category_id=' . $category->id, false);
		}

		if ($category->id > 1)
		{
			$category->label = htmlspecialchars($category->title);
		}
		else
		{
			$category->link  = JRoute::_('index.php?option=com_sellacious&view=categories', false);
			$category->label = JText::_('MOD_SELLACIOUS_FILTERS_FIELD_CATEGORY_SHOW_ALL_PRODUCTS');
		}
	}
}
