<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\NestedList\Category\Product;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use Joomla\CMS\Factory;
use Sellacious\Config\ConfigHelper;
use stdClass;

/**
 * Sellacious class for refreshing counters and ordering for category nested list
 *
 * @since   2.4.0
 */
class ProductCategoryNestedList
{
	/**
	 * Category types for product
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $types = ['product/physical', 'product/electronic'];

	/**
	 * Records to update
	 *
	 * @var  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $records = [];

	/**
	 * Number of records to hold before updating. Zero value means no auto update.
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $flushSize = 100;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $cursor;

	/**
	 * Rebuild ordering based on `item_count` while maintaining hierarchy
	 *
	 * @param   integer  $parentId   Root category id
	 * @param   integer  $ordering   Ordering value to set
	 * @param   string   $direction  Ascending or Descending ordering
	 *
	 * @return  boolean|integer
	 *
	 * @since   2.4.0
	 */
	public static function rebuildItemCountOrdering($parentId = 1, $ordering = 1, $direction = 'ASC')
	{
		$obj      = new self;
		$db       = Factory::getDbo();
		$query    = $db->getQuery(true);
		$parentId = !$parentId ? 1 : $parentId;
		$dir      = strtolower($direction);
		$colName  = 'itemcount_order_' . $dir;

		if ($parentId == 1)
		{
			$obj->clearOrdering($dir);
		}

		$query->select('a.id, a.item_count')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.parent_id = ' . (int) $parentId)
			->where(sprintf('a.type IN (%s)', implode(',', $db->q($obj->types))))
			->order('a.item_count ' . $direction);

		$children = $db->setQuery($query)->loadObjectList();

		foreach ($children as $node)
		{
			$query = $db->getQuery(true)
				->update($db->qn('#__sellacious_categories'))
				->set($colName . ' = ' . $ordering)
				->where('id = ' . (int) $node->id);

			$db->setQuery($query)->execute();

			$ordering++;

			$value = self::rebuildItemCountOrdering($node->id, $ordering, $direction);

			if ($value !== true)
			{
				$ordering = $value;
			}
		}

		return $children ? $ordering : true;
	}

	/**
	 * Assign max ordering rank (descending) to a category
	 *
	 * @param   integer  $categoryId  Category id
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public static function assignMaxOrdering($categoryId)
	{
		if (!$categoryId)
		{
			return false;
		}

		$db  = Factory::getDbo();
		$max = self::getMaxOrdering();

		$query = $db->getQuery(true)
			->update($db->qn('#__sellacious_categories'))
			->set('itemcount_order_desc = ' . ($max + 1))
			->where('id = ' . (int) $categoryId);

		$db->setQuery($query)->execute();

		return true;
	}

	/**
	 * Get maximum ordering rank (descending or ascending) in categories
	 *
	 * @param   boolean  $descending  Whether to get descending or ascending value
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	public static function getMaxOrdering($descending = true)
	{
		$obj   = new self;
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select($descending ? 'MAX(a.itemcount_order_desc)' : 'MAX(a.itemcount_order_asc)')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where(sprintf('a.type IN (%s)', implode(',', $db->q($obj->types))));

		$db->setQuery($query);

		return $db->loadResult();
	}

	/**
	 * Method to refresh item count under each category
	 *
	 * @param   integer|integer[]  $categoryIds  Specific categories to refresh
	 * @param   bool               $totalOnly    Whether to update `item_count_total` only (active + inactive)
	 *                                           OR `item_count` (active only) as well
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function refreshItemCount($categoryIds = [], bool $totalOnly = false)
	{
		$obj    = new self;
		$db     = Factory::getDbo();
		$config = ConfigHelper::getInstance('com_sellacious');
		$query  = $db->getQuery(true);

		$hideOutOfStock = $config->get('hide_out_of_stock', false);
		$hideZeroPriced = $config->get('hide_zero_priced', false);

		$obj->reset();

		if (!$categoryIds)
		{
			$obj->clearProductCount($totalOnly);
		}

		$query->select('a.id')
			->from($db->qn('#__sellacious_categories', 'a'))
			->join('left', $db->qn('#__sellacious_categories', 'c2') . ' ON c2.lft >= a.lft AND c2.rgt <= a.rgt')
			->join('left', $db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.category_id = c2.id')
			->join('left', $db->qn('#__sellacious_products', 'p') . ' ON p.id = pc.product_id AND p.id IS NOT NULL');

		$itemCountTotal    = ['COUNT(DISTINCT p.id)'];
		$itemCountActive   = ['COUNT(DISTINCT IF(p.state = 1, p.id, NULL))'];
		$itemCountInactive = ['COUNT(DISTINCT IF(p.state = 0, p.id, NULL))'];
		$itemCountCasesP   = $totalOnly ? [] : ['p.state = 1'];
		$itemCountCasesV   = [];

		if ($config->get('multi_variant') == 2)
		{
			$itemCountTotal[]    = 'COUNT(DISTINCT v.id)';
			$itemCountActive[]   = 'COUNT(DISTINCT IF(v.state = 1, v.id, NULL))';
			$itemCountInactive[] = 'COUNT(DISTINCT IF(v.state = 0, v.id, NULL))';

			$query->join('left', $db->qn('#__sellacious_variants', 'v') . ' ON v.product_id = pc.product_id AND v.id IS NOT NULL');

			if (!$totalOnly)
			{
				$itemCountCasesV[] = 'v.state = 1';

				if ($hideOutOfStock || $hideZeroPriced)
				{
					$query->join('left', $db->qn('#__sellacious_variant_sellers', 'vsx') . ' ON vsx.variant_id = v.id');
				}

				if ($hideOutOfStock)
				{
					// Do not count variants which have insufficient stock
					$itemCountCasesV[] = '((vsx.stock + vsx.over_stock) > 0 AND (psx.quantity_min <= 0 OR (vsx.stock + vsx.over_stock) >= psx.quantity_min))';
				}

				if ($hideZeroPriced)
				{
					// Do not count variants which have zero price
					$itemCountCasesV[] = '(IF(vsx.price_mod_perc > 0, (psx.product_price * vsx.price_mod_perc) / 100, vsx.price_mod) + psx.product_price > 0)';
				}
			}
		}

		$query->select(implode(' + ', $itemCountTotal) . ' as item_count_total')
			->select(implode(' + ', $itemCountActive) . ' as item_count_active')
			->select(implode(' + ', $itemCountInactive) . ' as item_count_inactive')
			->select('COUNT(DISTINCT IF(p.state = -2, p.id, NULL)) as item_count_trashed');

		if (!$totalOnly)
		{
			if ($hideOutOfStock || $hideZeroPriced)
			{
				$query->join('left', $db->qn('#__sellacious_product_sellers', 'psx') . ' ON psx.product_id = p.id');
			}

			if ($hideOutOfStock)
			{
				// Do not count products which have insufficient stock
				$itemCountCasesP[] = '((psx.stock + psx.over_stock) > 0 AND (psx.quantity_min <= 0 OR (psx.stock + psx.over_stock) >= psx.quantity_min))';
			}

			if ($hideZeroPriced)
			{
				// Do not count products which have zero price
				$itemCountCasesP[] = '(psx.product_price > 0 OR pp.product_price > 0)';

				$query->join('left', $db->qn('#__sellacious_product_prices', 'pp') . ' ON pp.product_id = p.id');
			}

			$selectorP = 'DISTINCT CASE WHEN ' . implode(' AND ', $itemCountCasesP) . ' THEN p.id END';
			$itemCount = ['COUNT(' . $selectorP . ')'];

			if ($itemCountCasesV)
			{
				$selectorV   = 'DISTINCT CASE WHEN ' . implode(' AND ', $itemCountCasesV) . ' THEN v.id END';
				$itemCount[] = 'COUNT(' . $selectorV . ')';
			}

			$query->select(implode(' + ', $itemCount) . ' as item_count');
		}

		$query->where(sprintf('a.type IN (%s)', implode(',', $db->q($obj->types))));

		if ($categoryIds)
		{
			$categoryIds = is_array($categoryIds) ? $categoryIds : [$categoryIds];

			$query->where(sprintf('a.id IN (%s)', implode(',', array_map('intval', $categoryIds))));
		}

		$query->group('a.id');

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $record)
		{
			$obj->appendToQueue($record);
		}

		$obj->flush();
	}

	/**
	 * Append a new record
	 *
	 * @param   stdClass  $record  Total products to which the manufacturer is assigned
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function appendToQueue($record)
	{
		$this->records[$record->id] = $record;

		$this->cursor++;

		// Flush data if the queue has reached the flush size
		if ($this->flushSize > 0 && $this->cursor >= $this->flushSize)
		{
			$this->flush();
		}
	}

	/**
	 * Process the queued records
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function flush()
	{
		if (!$this->records)
		{
			return;
		}

		try
		{
			$catIds = array_keys($this->records);
			$db     = Factory::getDbo();
			$query  = $db->getQuery(true)
				->update($db->qn('#__sellacious_categories'));

			// Build cases on the query to update total products for each category respectively
			$cases1 = '(CASE ';
			$cases2 = '(CASE ';
			$cases3 = '(CASE ';
			$cases4 = '(CASE ';
			$cases5 = '(CASE ';

			foreach ($this->records as $record)
			{
				$cases1 .= sprintf('WHEN id = %d THEN %d ', $record->id, $record->item_count);
				$cases2 .= sprintf('WHEN id = %d THEN %d ', $record->id, $record->item_count_total);
				$cases3 .= sprintf('WHEN id = %d THEN %d ', $record->id, $record->item_count_active);
				$cases4 .= sprintf('WHEN id = %d THEN %d ', $record->id, $record->item_count_inactive);
				$cases5 .= sprintf('WHEN id = %d THEN %d ', $record->id, $record->item_count_trashed);
			}

			$cases1 .= ' END)';
			$cases2 .= ' END)';
			$cases3 .= ' END)';
			$cases4 .= ' END)';
			$cases5 .= ' END)';

			$query->set(sprintf('item_count = %s', $cases1))
				->set(sprintf('item_count_total = %s', $cases2))
				->set(sprintf('item_count_active = %s', $cases3))
				->set(sprintf('item_count_inactive = %s', $cases4))
				->set(sprintf('item_count_trashed = %s', $cases5))
				->where(sprintf('id IN (%s)', implode(',', $catIds)));

			$db->setQuery($query)->execute();

			// Reset the queue again after flushing, so that the next batch can be processed later
			$this->reset();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Clear product counts for all categories
	 *
	 * @param   bool  $totalOnly  Whether to update total count only (active + inactive)
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function clearProductCount(bool $totalOnly = false)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$values = ['item_count = 0'];

		if (!$totalOnly)
		{
			$values[] = 'item_count_total = 0';
		}

		$query->update('#__sellacious_categories')
			->set($values)->where(sprintf('type IN (%s)', implode(',', $db->q($this->types))));

		$db->setQuery($query)->execute();
	}

	/**
	 * Clear ordering (based on product count) for all categories
	 *
	 * @param   string  $direction  Ascending or descending order column
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function clearOrdering($direction = 'asc')
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->update('#__sellacious_categories')
			->set(['itemcount_order_' . $direction . ' = 0'])
			->where(sprintf('type IN (%s)', implode(',', $db->q($this->types))));

		$db->setQuery($query)->execute();
	}

	/**
	 * Reset the queue
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function reset()
	{
		$this->records = array();
		$this->cursor  = 0;
	}
}
