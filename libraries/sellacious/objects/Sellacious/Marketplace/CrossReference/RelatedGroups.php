<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Marketplace\CrossReference;

// no direct access.
defined('_JEXEC') or die;

use JFactory;
use Sellacious\Access\AccessHelper;
use stdClass;

/**
 * Sellacious related product groups class
 *
 * @since   2.4.0
 */
class RelatedGroups
{
	/**
	 * Method to get list of related product groups assigned for the product
	 *
	 * @param   int  $productId  Id of the product
	 *
	 * @return  RelatedGroup[]
	 *
	 * @since   2.4.0
	 */
	public static function getList($productId)
	{
		static $cache = array();
		$productId    = (int) $productId;

		if (!isset($cache[$productId]))
		{
			$db        = JFactory::getDbo();
			$query     = $db->getQuery(true);

			$query->select('a.*')
				->from($db->qn('#__sellacious_relatedproduct_groups', 'a'))
				->where('a.state = 1');

			// Get Assigned groups only
			$query->join('inner', $db->qn('#__sellacious_relatedproducts_xref', 'b') . ' ON b.group_id = a.id');
			$query->where('(b.parent_product_id = ' . $productId . ' OR b.child_product_id = ' . $productId . ')');

			$query->group('b.group_id');
			$query->order('a.title ASC');

			$db->setQuery($query);

			$cache[$productId] = $db->loadObjectList('id', RelatedGroup::class);
		}

		return $cache[$productId];
	}

	/**
	 * Method to get all related product groups
	 *
	 * @return  RelatedGroup[]
	 *
	 * @since   2.4.0
	 */
	public static function getAll()
	{
		// Active groups only
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('a.*')
			->from($db->qn('#__sellacious_relatedproduct_groups', 'a'))
			->where('a.state = 1');

		return $db->setQuery($query)->loadObjectList('id', RelatedGroup::class);
	}

	/**
	 * Get all groups of "collection" type which have included the product
	 *
	 * @param   int  $productId  Id of the child product which have been listed in the collections
	 *
	 * @return  RelatedGroup[]
	 *
	 * @since   2.4.0
	 */
	public static function getCollections($productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('DISTINCT a.group_id as id, b.*')
			->from($db->qn('#__sellacious_relatedproducts_xref', 'a'))
			->join('inner', $db->qn('#__sellacious_relatedproduct_groups', 'b') . ' ON b.id = a.group_id')
			->where('a.parent_product_id = 0')
			->where('a.child_product_id = ' . (int) $productId)
			->where('b.state = 1');

		return $db->setQuery($query)->loadObjectList('id', RelatedGroup::class);
	}

	/**
	 * Get all groups referring the parent product
	 *
	 * @param   int  $productId  Id of the child product whose groups need to be fetched
	 *
	 * @return  RelatedGroup[]
	 *
	 * @since   2.4.0
	 */
	public static function getByParent($productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('DISTINCT a.group_id as id, b.*')
			->from($db->qn('#__sellacious_relatedproducts_xref', 'a'))
			->join('inner', $db->qn('#__sellacious_relatedproduct_groups', 'b') . ' ON b.id = a.group_id')
			->where('a.parent_product_id = ' . (int) $productId)
			->where('b.state = 1');

		return $db->setQuery($query)->loadObjectList('id', RelatedGroup::class);
	}

	/**
	 * Get all groups referring the child product
	 *
	 * @param   int  $productId  Id of the child product whose groups need to be fetched
	 *
	 * @return  RelatedGroup[]
	 *
	 * @since   2.4.0
	 */
	public static function getByChild($productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('DISTINCT a.group_id as id, b.*')
			->from($db->qn('#__sellacious_relatedproducts_xref', 'a'))
			->join('inner', $db->qn('#__sellacious_relatedproduct_groups', 'b') . ' ON b.id = a.group_id')
			->where('a.child_product_id = ' . (int) $productId)
			->where('a.parent_product_id > 0')
			->where('b.state = 1');

		return $db->setQuery($query)->loadObjectList('id', RelatedGroup::class);
	}

	/**
	 * Get related group by alias
	 *
	 * @param   string  $alias  Group alias to search
	 *
	 * @return  RelatedGroup
	 *
	 * @since   2.4.0
	 */
	public static function getByAlias($alias)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn('#__sellacious_relatedproduct_groups', 'a'))
			->where('a.alias = ' . $db->q($alias));

		return $db->setQuery($query)->loadObject(RelatedGroup::class);
	}

	/**
	 * Query suggestion list for related groups
	 *
	 * @param   string  $key         Searched key
	 * @param   array   $ids         The preselected Ids
	 * @param   array   $offset      Search result list offset and Max number of result items to return
	 * @param   int[]   $excludeIds  Ids to exclude in the results
	 * @param   bool    $access      Whether to get accessible groups only
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public static function suggest($key, $ids = null, $offset = null, $excludeIds = array(), $access = false)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('a.id, a.title')
			->from($db->qn('#__sellacious_relatedproduct_groups', 'a'))
			->where('a.state = 1');

		if (strlen($key))
		{
			$match = $db->q('%' . $db->escape($key) . '%', false);

			$query->where('(a.title LIKE ' . $match . ')');
		}

		if ($ids)
		{
			$query->where('a.id IN (' . implode(',', $ids) . ')');
		}

		if ($excludeIds)
		{
			$query->where('a.id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')');
		}

		if ($access)
		{
			// Get accessible groups only
			$me      = JFactory::getUser();
			$allowed = AccessHelper::getAllowed('com_sellacious');

			if ($allowed->get('relatedproductgroup.list'))
			{
				$query->where('(a.seller_uid = 0 OR a.seller_uid = ' . (int) $me->id . ')');
			}
			elseif ($allowed->get('relatedproductgroup.list.own'))
			{
				$query->where('(a.created_by = ' . (int) $me->id . ' OR a.seller_uid = ' . (int) $me->id . ')');
			}
			else
			{
				$query->where('0');
			}
		}

		$query->order('a.title ASC');

		if ($offset && is_array($offset) && isset($offset[1]))
		{
			$db->setQuery($query, (int) $offset[0], (int) $offset[1]);
		}
		else
		{
			$db->setQuery($query);
		}

		return $db->loadObjectList();
	}
}
