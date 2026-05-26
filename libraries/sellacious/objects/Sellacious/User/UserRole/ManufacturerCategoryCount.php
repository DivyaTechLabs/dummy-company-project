<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\User\UserRole;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JLog;
use Joomla\CMS\Factory;
use Sellacious\Config\ConfigHelper;
use stdClass;

/**
 * Manufacturer Category wise count refresher
 *
 * @since  2.5.1
 */
class ManufacturerCategoryCount extends AbstractUserRole
{
	/**
	 * Records to update
	 *
	 * @var  stdClass[]
	 *
	 * @since   2.5.1
	 */
	protected array $records = [];

	/**
	 * Number of records to hold before updating. Zero value means no auto update.
	 *
	 * @var   integer
	 *
	 * @since   2.5.1
	 */
	protected int $flushSize = 1000;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since   2.5.1
	 */
	protected int $cursor;

	/**
	 * @var   JDatabaseDriver
	 *
	 * @since   2.5.1
	 */
	protected $dbo;

	/**
	 * Refresh category wise total products count for each mfr
	 *
	 * @param   array  $mfrUserIds
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	public static function refresh(array $mfrUserIds)
	{
		$mfrUserIds = array_map('intval', array_filter((array) $mfrUserIds));

		$obj = new static;

		$obj->clearCount($mfrUserIds);

		$config = ConfigHelper::getInstance('com_sellacious');
		$db     = $obj->getDbo();
		$query  = $db->getQuery(true);

		$query->select('COUNT(DISTINCT pc.product_id) as item_count, pc.category_id, p.manufacturer_id')
			->from('#__sellacious_products as p')
			->innerJoin('#__sellacious_product_categories as pc ON pc.product_id = p.id')
			->innerJoin('#__sellacious_categories as c ON c.id = pc.category_id AND c.state = 1')
			->innerJoin('#__sellacious_product_sellers psx ON psx.product_id = pc.product_id AND psx.state = 1')
			->where('p.state = 1')
			->group('p.manufacturer_id, pc.category_id');

		if ($config->get('multi_variant') == 2)
		{
			$query->clear('select')
				->select('COUNT(DISTINCT pc.product_id) + COUNT(DISTINCT v.id) as item_count, pc.category_id, p.manufacturer_id')
				->innerJoin('#__sellacious_variants as v ON v.product_id = pc.product_id AND v.state = 1');
		}

		if (count($mfrUserIds))
		{
			$query->where('p.manufacturer_id IN (' . implode(',', $db->q($mfrUserIds)) . ')');
		}
		else
		{
			$query->where('p.manufacturer_id > 0');
		}

		$res = $db->setQuery($query)->getIterator();

		$obj->reset();

		foreach ($res as $count)
		{
			$obj->appendToQueue($count);
		}

		$obj->flush();
	}

	/**
	 * Append a new record for mass insert
	 *
	 * @param   stdClass  $record
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	protected function appendToQueue(stdClass $record)
	{
		$this->records[] = $record;

		$this->cursor++;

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
	 * @since   2.5.1
	 */
	protected function flush()
	{
		if (!$this->records)
		{
			return;
		}

		try
		{
			$db    = $this->getDbo();
			$query = $db->getQuery(true)
				->insert('#__sellacious_manufacturer_category')
				->columns(['manufacturer_id', 'category_id', 'item_count']);

			foreach ($this->records as $record)
			{
				$query->values(implode(',', $db->q([$record->manufacturer_id, $record->category_id, $record->item_count])));
			}

			$db->setQuery($query)->execute();

			$this->reset();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Clear counts for all manufacturers
	 *
	 * @param   array  $mfrUserIds
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	protected function clearCount(array $mfrUserIds)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->delete('#__sellacious_manufacturer_category');

		if (count($mfrUserIds))
		{
			$query->where('manufacturer_id IN (' . implode(',', $db->q($mfrUserIds)) . ')');
		}

		$db->setQuery($query)->execute();
	}

	/**
	 * Get database driver object
	 *
	 * @return   JDatabaseDriver
	 *
	 * @since   2.5.1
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
	 * @since   2.5.1
	 */
	protected function reset()
	{
		$this->records = [];
		$this->cursor  = 0;
	}
}
