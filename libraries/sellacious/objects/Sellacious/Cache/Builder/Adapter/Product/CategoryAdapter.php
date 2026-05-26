<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Cache\Builder\Adapter\Product;

use Exception;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Cache\Builder\AbstractCacheBuilder;
use Sellacious\Cache\Builder\Adapter\AbstractCacheAdapter;
use stdClass;

class CategoryAdapter extends AbstractCacheAdapter
{
	/**
	 * Get the list of cache columns
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getColumns()
	{
		return array(
			'category'        => 'string',
			'category_ext'    => 'string',
			'category_id'     => 'string',
			'category_id_ext' => 'string',
			'category_status' => 'string',
		);
	}

	/**
	 * Get the cache record properties
	 *
	 * @param   int  $productId
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getRecord($productId)
	{
		$t = microtime(true);

		$obj = new stdClass;

		$categories       = $this->getCategories($productId);
		$parents          = $this->getCategoriesParents(array_keys($categories));
		$categoryExt      = [];
		$categoryIds      = [];
		$foundDeleted     = false;
		$foundTrashed     = false;
		$foundUnpublished = false;

		$obj->category_status = [];

		// Keep published categories data only for "category_ext" and "category_id" columns
		foreach ($categories as $pk => $category)
		{
			$state = $category->state === null ? null : (int) $category->state;

			if ($state === null && !$foundDeleted)
			{
				$foundDeleted           = true;
				$obj->category_status[] = 'has_deleted';
			}

			if ($state === -2 && !$foundTrashed)
			{
				$foundTrashed           = true;
				$obj->category_status[] = 'has_trashed';
			}

			if ($state === 0 && !$foundUnpublished)
			{
				$foundUnpublished       = true;
				$obj->category_status[] = 'has_unpublished';
			}

			if ($state === 1 && isset($parents[$pk]))
			{
				$categoryExt   = $categoryExt + $parents[$pk];
				$categoryIds[] = $pk;
			}
		}

		$obj->category        = $parents;
		$obj->category_ext    = $categoryExt;
		$obj->category_id     = array_map('intval', $categoryIds);
		$obj->category_id_ext = array_map('intval', array_keys($obj->category_ext));

		if (count(array_filter($parents)) > 0)
		{
			$obj->category_status[] = 'has_active';
		}
		else
		{
			$obj->category_status[] = 'uncategorized';
		}

		AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);

		return $obj;
	}

	/**
	 * Get product categories
	 *
	 * @param   int  $productId  ID of the product
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.1
	 */
	protected function getCategories($productId)
	{
		$query = $this->db->getQuery(true)
			->select('a.category_id, b.state')
			->from($this->db->quoteName('#__sellacious_product_categories', 'a'))
			->join('left', $this->db->qn('#__sellacious_categories', 'b') . ' ON b.id = a.category_id')
			->where('a.product_id = ' . (int) $productId);

		$this->db->setQuery($query);

		return $this->db->loadObjectList('category_id');
	}

	protected function getCategoriesParents(array $pks)
	{
		$records = array();

		if ($pks)
		{
			foreach ($pks as $pk)
			{
				$query = $this->db->getQuery(true);
				$query->select('b.id, b.title')
					->from($this->db->qn('#__sellacious_categories', 'a'))
					->join('left', $this->db->qn('#__sellacious_categories', 'b') . ' ON a.lft >= b.lft AND a.rgt <= b.rgt')
					->where('a.id = ' . (int) $pk)
					->where('b.level > 0 AND a.state IS NOT NULL')
					->order('b.lft ASC');

				$this->db->setQuery($query);

				$aks = $this->db->loadObjectList();

				$records[$pk] = $aks ? ArrayHelper::getColumn($aks, 'title', 'id') : null;
			}
		}

		return $records;
	}
}
