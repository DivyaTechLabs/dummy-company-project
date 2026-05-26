<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Management\BulkAction\Manufacturer;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use Joomla\CMS\Factory;
use SellaciousHelper;

/**
 * Unlink products that are associated with manufacturers
 *
 * @since   2.5.2
 */
class UnlinkManufacturerProducts
{
	/**
	 * Records to process
	 *
	 * @var  integer[]
	 *
	 * @since   2.5.2
	 */
	protected array $productIds = [];

	/**
	 * Number of records to hold before processing.
	 *
	 * @var   integer
	 *
	 * @since   2.5.2
	 */
	protected int $flushSize = 1000;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since   2.5.2
	 */
	protected int $cursor;

	/**
	 * Number of records affected
	 *
	 * @var   integer
	 *
	 * @since   2.5.2
	 */
	protected int $totalAffected = 0;

	/**
	 * Unlink products associated with the manufacturers
	 *
	 * @param   integer[]  $mfrUserIds  User Ids of manufacturers
	 *
	 * @return  integer
	 *
	 * @since   2.5.2
	 */
	public function execute(array $mfrUserIds): int
	{
		if (!$mfrUserIds)
		{
			return 0;
		}

		$this->reset();

		$db    = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('a.id as product_id')
			->from($db->qn('#__sellacious_products', 'a'))
			->where(sprintf('a.manufacturer_id IN (%s)', implode(',', $mfrUserIds)));

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $item)
		{
			$this->append($item->product_id);
		}

		$this->flush();

		return $this->totalAffected;
	}

	/**
	 * Append to the queue
	 *
	 * @param   int  $productId  Product id
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function append(int $productId)
	{
		$this->productIds[] = $productId;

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
	 * @since   2.5.2
	 */
	protected function flush()
	{
		if (!$this->productIds)
		{
			return;
		}

		try
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true)
				->update($db->qn('#__sellacious_products', 'a'))
				->set('a.manufacturer_id = 0')
				->where(sprintf('a.id IN (%s)', implode(',', array_map('intval', $this->productIds))));

			$db->setQuery($query)->execute();

			$this->totalAffected += $db->getAffectedRows();

			// Cache plugin will perform rebuild on the products
			$helper     = SellaciousHelper::getInstance();
			$dispatcher = $helper->core->loadPlugins();

			$dispatcher->trigger('onUnlinkManufacturers', array('com_sellacious.product', $this->productIds));

			// Reset the queue again after flushing, so that the next batch can be processed later
			$this->reset();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Reset the queue
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function reset()
	{
		$this->productIds = [];
		$this->cursor     = 0;
	}
}
