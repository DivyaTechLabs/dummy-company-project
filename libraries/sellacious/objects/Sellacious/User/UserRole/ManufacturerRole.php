<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Rajesh Lohar <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\User\UserRole;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JFactory;
use JLog;
use Joomla\CMS\Factory;
use SellaciousHelper;
use stdClass;

/**
 * Manufacturer Role class, provides information to perform task for autocomplete field
 *
 * @since  2.4.0
 */
class ManufacturerRole extends AbstractUserRole
{
	/**
	 * Type of Users role
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	const ROLE_NAME = 'manufacturer';

	/**
	 * Table name to fetch users list
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	const TABLE_NAME = '#__sellacious_manufacturers';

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
	protected $flushSize = 1000;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $cursor;

	/**
	 * @var   JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * Refresh total products for each manufacturer
	 *
	 * @param   integer|integer[]  $mfrUserIds  (Optional) Specific manufacturer user ids
	 * @param   integer|integer[]  $productIds  (Optional) Specific Product Ids
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function refreshProductCount($mfrUserIds = [], $productIds = [])
	{
		$mfrUserIds = array_map('intval', array_filter((array) $mfrUserIds));
		$productIds = array_map('intval', array_filter((array) $productIds));

		static::refreshTotalProductsCount($mfrUserIds, $productIds);

		ManufacturerCategoryCount::refresh($mfrUserIds);
	}

	/**
	 * Refresh total products count for each manufacturer
	 *
	 * @param   array  $mfrUserIds
	 * @param   array  $productIds
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	protected static function refreshTotalProductsCount(array $mfrUserIds, array $productIds)
	{
		$obj = new self;
		$db  = $obj->getDbo();

		$obj->reset();

		if (!$mfrUserIds && !$productIds)
		{
			$obj->clearProductCount();
		}

		// Calculating active product count and total product count for each manufacturer
		$query = $db->getQuery(true)
			->select('a.manufacturer_id, SUM(IF(a.state = 1, 1, 0)) AS product_count_active, SUM(1) AS product_count_total')
			->from($db->qn('#__sellacious_products', 'a'))
			->group('a.manufacturer_id');

		// Filter by specific manufacturers
		if ($mfrUserIds)
		{
			$query->where(sprintf('a.manufacturer_id IN (%s)', implode(',', $mfrUserIds)));
		}
		else
		{
			$query->where('a.manufacturer_id > 0');
		}

		// Filter by specific products
		if ($productIds)
		{
			$subQuery = $db->getQuery(true)
				->select('manufacturer_id')
				->from($db->qn('#__sellacious_products'))
				->where(sprintf('id IN (%s)', implode(',', $productIds)));

			$query->where(sprintf('a.manufacturer_id IN (%s)', (string) $subQuery));
		}

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $item)
		{
			$obj->appendToQueue($item);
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
		$this->records[$record->manufacturer_id] = $record;

		$this->cursor++;

		// Flush data if the queue has reached the flush size
		if ($this->flushSize > 0 && $this->cursor >= $this->flushSize)
		{
			static::flush();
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
			$userIds = array_keys($this->records);
			$db      = $this->getDbo();
			$query   = $db->getQuery(true)
				->update(self::TABLE_NAME);

			// Build cases on the query to update total products for each manufacturer respectively
			$case1 = '(CASE ';
			$case2 = '(CASE ';

			foreach ($this->records as $record)
			{
				$case1 .= sprintf('WHEN user_id = %d THEN %d ', $record->manufacturer_id, $record->product_count_active);
				$case2 .= sprintf('WHEN user_id = %d THEN %d ', $record->manufacturer_id, $record->product_count_total);
			}

			$case1 .= ' END)';
			$case2 .= ' END)';

			$query->set(sprintf('product_count_active = %s', $case1))
				->set(sprintf('product_count_total = %s', $case2))
				->where(sprintf('user_id IN (%s)', implode(',', $userIds)));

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
	 * Clear product counts for all manufacturers
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function clearProductCount()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->update(self::TABLE_NAME)
			->set(['product_count_active = 0', 'product_count_total = 0']);

		$db->setQuery($query)->execute();
	}

	/**
	 * Get database driver object
	 *
	 * @return   JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		if (!$this->dbo)
		{
			$this->dbo = Factory::getDbo();
		}

		return $this->dbo;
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

	/**
	 * Generate unique manufacturer slug/alias from username
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public static function generateAliases()
	{
		$helper          = SellaciousHelper::getInstance();
		$manufacturerIds = $helper->manufacturer->loadColumn(array('list.select' => 'id', 'alias' => ''));

		foreach ($manufacturerIds as $mfrId)
		{
			$manufacturer = $helper->manufacturer->getTable();

			$manufacturer->load($mfrId);

			// Earlier we didn't have alias property so we need to regenerate it
			$manufacturer->check();

			$manufacturer->store();
		}

		return count($manufacturerIds);
	}
}
