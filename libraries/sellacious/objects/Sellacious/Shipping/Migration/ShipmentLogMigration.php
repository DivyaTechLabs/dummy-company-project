<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sebabrata Kundu <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Shipping\Migration;

// No direct access
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JLog;
use Joomla\CMS\Factory;
use stdClass;

/**
 * This class is used to migrate old order shipment details logs. Which will merge shipper shipping params of the order.
 *
 * @since   2.4.0
 */
class ShipmentLogMigration
{
	/**
	 * Shipment details to update
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $records = array();

	/**
	 * Number of records to hold before inserting data to new table. Zero value means no auto insert
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $flushSize = 0;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $cursor = 0;

	/**
	 * Record index to track how many records are currently migrated
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $migrated;

	/**
	 * @var   JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 *
	 * @param   int  $flushSize  Number of records to hold before inserting data to new table
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	private function __construct($flushSize = 1000)
	{
		$this->migrated  = 0;
		$this->flushSize = $flushSize;
	}

	/**
	 * Migrate old shipment details logs for all orders into new ones. Which includes shipping params as well
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function execute()
	{
		$obj      = new ShipmentLogMigration;
		$dbo      = $obj->getDbo();
		$query    = $dbo->getQuery(true);
		$subQuery = $dbo->getQuery(true);

		$subQuery->select('s.id')
			->from($dbo->qn('#__sellacious_statuses', 's'))
			->where('type =' . $dbo->q('shipped'));

		$query->select('os.id, os.shipment, o.shipping_params')
			->from($dbo->qn('#__sellacious_order_status', 'os'))
			->join('left', $dbo->qn('#__sellacious_orders', 'o') . 'ON os.order_id = o.id')
			->where('os.status IN (' . $subQuery . ')');

		$iterator = $dbo->setQuery($query)->getIterator();

		foreach ($iterator as $shipment)
		{
			$shipDetails = $obj->mergeShipmentDetails($shipment);

			if (count((array) $shipDetails) > 0)
			{
				$obj->addShipmentToQueue($shipDetails, $shipment->id);
			}
		}

		$obj->flush();
	}

	/**
	 * Merge old shipping params with shipment details logs
	 *
	 * @param   stdClass  $shipmentDetails  Shipping details of the order
	 *
	 * @throws  Exception
	 *
	 * @return  stdClass|array
	 *
	 * @since   2.4.0
	 */
	protected function mergeShipmentDetails($shipmentDetails)
	{
		$shipDetails    = is_string($shipmentDetails->shipment) ? json_decode($shipmentDetails->shipment) : $shipmentDetails->shipment;
		$shippingParams = is_string($shipmentDetails->shipping_params)
			? json_decode($shipmentDetails->shipping_params) : $shipmentDetails->shipping_params;

		if (!$shipDetails || !$shippingParams)
		{
			return [];
		}

		foreach ($shippingParams as $shippingParam)
		{
			if (is_object($shippingParam) && $shippingParam->submitted_by->role === 'shipper')
			{
				$key               = str_replace('-', '_', $shippingParam->alias);
				$shipDetails->$key = $shippingParam->value;
			}
		}

		return $shipDetails;
	}

	/**
	 * Get database driver object
	 *
	 * @return  JDatabaseDriver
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
	 * Add shipment details to queue for migration
	 *
	 * @param   stdClass  $shipDetails  Shipping details of the order
	 * @param   int       $shipmentId   ID of the order status
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addShipmentToQueue($shipDetails, $shipmentId)
	{
		$this->records[$shipmentId] = $shipDetails;

		$this->cursor++;

		// Flush data if the queue has reached the flush size
		if ($this->flushSize > 0 && $this->cursor >= $this->flushSize)
		{
			static::flush();
		}
	}

	/**
	 * Insert the queued records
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
			$dbo     = $this->getDbo();
			$query   = $dbo->getQuery(true);
			$records = $this->records;
			$case    = 'CASE os.id';

			foreach ($records as $shipmentId => $record)
			{
				$case .= ' WHEN ' . $shipmentId . ' THEN ' . $dbo->q(json_encode($record));
			}

			$case .= ' END';

			$query->update($dbo->qn('#__sellacious_order_status', 'os'))
				->set($dbo->qn('os.shipment') . '=' . $case)
				->where('os.id IN (' . implode(', ', array_keys($records)) . ')');

			$dbo->setQuery($query)->execute();

			$this->migrated += $dbo->getAffectedRows();

			// Reset the queue again after flushing, so that the next batch can be inserted later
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
	 * @since   2.4.0
	 */
	protected function reset()
	{
		$this->records = array();
		$this->cursor  = 0;
	}
}
