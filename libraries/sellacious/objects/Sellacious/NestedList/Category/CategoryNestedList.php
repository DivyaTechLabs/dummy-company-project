<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\NestedList\Category;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;
use stdClass;

/**
 * Sellacious class for loading hierarchical list of categories
 *
 * @since   2.4.6
 */
class CategoryNestedList
{
	/**
	 * Get a category by its id
	 *
	 * @param   integer  $id  Id of the category
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.6
	 */
	public static function getSingle($id)
	{
		static $cache = [];

		if (!isset($cache[$id]))
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->select('a.*')
				->from($db->qn('#__sellacious_categories', 'a'))
				->where('a.id = ' . (int) $id);

			$db->setQuery($query);

			$category = $db->loadObject();

			if ($category)
			{
				$category->params = json_encode($category->params);
			}

			$cache[$id] = $category;
		}

		return $cache[$id];
	}

	/**
	 * Get hierarchical list of categories under a category
	 *
	 * @param   integer  $parentId  ID of parent category (if <= 1, then all categories will be loaded)
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public static function getSubCategories($parentId = 1)
	{
		static $cache = [];

		if (!isset($cache[$parentId]))
		{
			$db     = Factory::getDbo();
			$query  = $db->getQuery(true);
			$config = ConfigHelper::getInstance('com_sellacious');

			$query->select('a.*')
				->from($db->qn('#__sellacious_categories', 'a'))
				->where('a.level > 0')
				->where('a.state = 1')
				->where('a.type LIKE ' . $db->q('product%', false))
				->select('COUNT(DISTINCT c2.id) AS level')
				->select('COUNT(DISTINCT c3.id) as total_children')
				->join('LEFT OUTER', $db->qn('#__sellacious_categories', 'c2') . ' ON a.lft > c2.lft AND a.rgt < c2.rgt')
				->join('LEFT OUTER', $db->qn('#__sellacious_categories', 'c3') . ' ON a.lft < c3.lft AND a.rgt > c3.rgt');

			$query->group('a.id, a.lft, a.rgt, a.parent_id, a.title');

			if ($parentId > 1)
			{
				$category = static::getSingle($parentId);

				$query->where('a.lft > ' . (int) $category->lft);
				$query->where('a.rgt < ' . (int) $category->rgt);
			}
			elseif ($parentId == 1)
			{
				$allowed = $config ->get('allowed_product_type');

				if ($allowed == 'electronic' || $allowed == 'physical')
				{
					$query->where('a.type = ' . $db->q('product/' . $allowed));
				}
				else
				{
					$query->where('a.type LIKE ' . $db->q('product%', false));
				}
			}
			else
			{
				// Fallacy
				$query->where('0 == 1');
			}

			$query->order('a.lft');

			$hideEmptyCats = $config->get('hide_empty_categories', 0);

			if ($hideEmptyCats)
			{
				$query->where('a.item_count > 0');
			}

			$cache[$parentId] = $db->setQuery($query)->loadObjectList();
		}

		return $cache[$parentId];
	}

	/**
	 * Get total number of manufacturers under a category
	 *
	 * @param   integer  $categoryId  ID of the category
	 *
	 * @return  integer
	 *
	 * @since   2.4.6
	 */
	public static function getManufacturerCount($categoryId)
	{
		static $cache = [];

		if (!isset($cache[$categoryId]))
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->select('COUNT(DISTINCT CASE WHEN p.manufacturer_id > 0 THEN p.manufacturer_id ELSE NULL END) as mfr_count')
				->from($db->qn('#__sellacious_categories', 'a'))
				->join('left', $db->qn('#__sellacious_categories', 'c2') . ' ON c2.lft >= a.lft AND c2.rgt <= a.rgt AND c2.state = 1')
				->join('left', $db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.category_id = c2.id')
				->join('left', $db->qn('#__sellacious_products', 'p') . ' ON p.id = pc.product_id AND p.state = 1');

			$query->where('a.id = ' . (int) $categoryId);

			$cache[$categoryId] = $db->setQuery($query)->loadResult();
		}

		return (int) $cache[$categoryId];
	}
}
