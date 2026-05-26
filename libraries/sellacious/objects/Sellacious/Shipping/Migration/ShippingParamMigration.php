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
use Exception;
use JDatabaseDriver;
use JLog;
use Joomla\CMS\Factory;
use Sellacious\Shipping\ShippingParam;
use Sellacious\Shipping\ShippingParamList;
use SellaciousHelper;
use stdClass;

defined('_JEXEC') or die;

/**
 * This class is used to migrate old shipping params data to new shipping param structure in orders table
 *
 * @since   2.4.0
 */
class ShippingParamMigration
{
	/**
	 * Category Fields to insert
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
	 * @var   SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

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
		$this->helper    = SellaciousHelper::getInstance();
	}

	/**
	 * Migrate old shipping params for all orders into new shipping param structure in orders table
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function execute()
	{
		$obj   = new ShippingParamMigration;
		$dbo   = $obj->getDbo();
		$query = $dbo->getQuery(true);

		$query->select('a.id, a.customer_uid, a.shipping_rule_id, a.seller_shipping_rules, a.shipping_params, a.params')
			->from($dbo->qn('#__sellacious_orders', 'a'));

		$iterator = $dbo->setQuery($query)->getIterator();

		foreach ($iterator as $order)
		{
			$shippingParams = $obj->parseShippingParams($order);

			if (count($shippingParams) > 0)
			{
				$obj->addParamsToQueue($shippingParams, $order->id);
			}
		}

		$obj->flush();
	}

	/**
	 * Get parsed old shipping params from order.
	 *
	 * @param   stdClass  $order  ID of the order
	 *
	 * @throws  Exception
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function parseShippingParams($order)
	{
		$shippingParams       = is_string($order->shipping_params) ? json_decode($order->shipping_params) : $order->shipping_params;
		$isCartWiseShipping   = $order->shipping_rule_id != '0';
		$isSellerWiseShipping = $order->seller_shipping_rules !== '';
		$orderParams          = json_decode($order->params);
		$itemisedShipping     = isset($orderParams->product_select_shipping) ? $orderParams->product_select_shipping : 0;

		if (is_array($shippingParams) || is_null($shippingParams) || $shippingParams === '')
		{
			return [];
		}

		if ($isCartWiseShipping)
		{
			return $this->buildCartWiseShippingParam($order);
		}
		elseif ($isSellerWiseShipping)
		{
			if ($itemisedShipping)
			{
				return $this->buildSellerItemisedShippingParam($order);
			}

			return $this->buildSellerShippingParam($order);
		}

		return $this->buildProductWiseShippingParam($order);
	}

	/**
	 * Build cart wise shipping params structure of an old order shipping params
	 *
	 * @param   stdClass  $order  Cart-wise shipping order
	 *
	 * @throws  Exception
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function buildCartWiseShippingParam($order)
	{
		$shippingParamList = new ShippingParamList;
		$shippingParams    = is_string($order->shipping_params) ? json_decode($order->shipping_params) : $order->shipping_params;
		$orderItemUids     = array_keys($this->helper->order->getOrderItems($order->id, 'item_uid', array(), 'item_uid'));

		foreach ($shippingParams as $key => $fields)
		{
			if (isset($fields->field_id))
			{
				$shippingParam = new ShippingParam($fields, $order->customer_uid, $orderItemUids);
				$shippingParamList->addParam($shippingParam);
			}
			else
			{
				$filter   = array(
					'list.select' => 'a.item_uid',
					'list.from'   => '#__sellacious_order_status',
					'order_id'    => $order->id,
					'list.where'  => "a.shipment != '' AND a.created_by = " . $key,
					'list.group'  => 'a.item_uid',
				);
				$itemUids = $this->helper->order->loadColumn($filter);

				foreach ($fields as $field)
				{
					$shippingParam = new ShippingParam($field, $key, $itemUids);
					$shippingParamList->addParam($shippingParam);
				}
			}
		}

		return $shippingParamList->toArray();
	}

	/**
	 * Build seller wise itemised shipping params structure of an old order shipping params
	 *
	 * @param   stdClass  $order  Seller-itemised shipping order
	 *
	 * @throws  Exception
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function buildSellerItemisedShippingParam($order)
	{
		$shippingParamList = new ShippingParamList;
		$shippingParams    = is_string($order->shipping_params) ? json_decode($order->shipping_params) : $order->shipping_params;

		foreach ($shippingParams as $sellerUid => $values)
		{
			foreach ($values as $key => $fields)
			{
				$isItemUid = $this->helper->product->parseCode($key);

				if ($isItemUid)
				{
					foreach ($fields as $field)
					{
						$shippingParam = new ShippingParam($field, $order->customer_uid, [$key], [$sellerUid]);
						$shippingParamList->addParam($shippingParam);
					}
				}
				else
				{
					$filter   = array(
						'list.select' => 'a.item_uid',
						'list.from'   => '#__sellacious_order_items',
						'order_id'    => $order->id,
						'seller_uid'  => $sellerUid,
						'list.group'  => 'a.item_uid'
					);
					$itemUids = $this->helper->order->loadColumn($filter);

					$shippingParam = new ShippingParam($fields, $sellerUid, $itemUids, [$sellerUid]);
					$shippingParamList->addParam($shippingParam);
				}
			}
		}

		return $shippingParamList->toArray();
	}

	/**
	 * Build seller wise shipping params structure of an old order shipping params
	 *
	 * @param   stdClass  $order  Seller-wise shipping order
	 *
	 * @throws  Exception
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function buildSellerShippingParam($order)
	{
		$shippingParamList = new ShippingParamList;
		$shippingParams    = is_string($order->shipping_params) ? json_decode($order->shipping_params) : $order->shipping_params;

		foreach ($shippingParams as $sellerUid => $fields)
		{
			foreach ($fields as $field)
			{
				$userId = $sellerUid;

				if ($field->filled_by === 'customer')
				{
					$userId = $order->customer_uid;
				}

				$shippingParam = new ShippingParam($field, $userId, [], [$sellerUid]);
				$shippingParamList->addParam($shippingParam);
			}
		}

		return $shippingParamList->toArray();
	}

	/**
	 * Build product wise shipping params structure of an old order shipping params
	 *
	 * @param   stdClass  $order  Product-wise shipping order
	 *
	 * @throws  Exception
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function buildProductWiseShippingParam($order)
	{
		$shippingParams = is_string($order->shipping_params) ? json_decode($order->shipping_params) : $order->shipping_params;

		if (count(array_filter((array) $shippingParams)) === 0)
		{
			return [];
		}

		$shippingParamList = new ShippingParamList;

		foreach ($shippingParams as $itemUid => $fields)
		{
			$filter   = array(
				'list.select' => 'a.created_by',
				'list.from'   => '#__sellacious_order_status',
				'order_id'    => $order->id,
				'list.where'  => "a.shipment != '' AND a.item_uid = " . $this->getDbo()->q($itemUid),
				'list.order'  => 'a.id DESC',
			);

			$userId = $this->helper->order->loadResult($filter);

			foreach ($fields as $field)
			{
				if ($field->filled_by === 'customer')
				{
					$userId = $order->customer_uid;
				}

				$shippingParam = new ShippingParam($field, $userId, [$itemUid]);
				$shippingParamList->addParam($shippingParam);
			}
		}

		return $shippingParamList->toArray();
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
	 * Add shipping params to queue for migration
	 *
	 * @param   array  $shippingParams  Structured shipping params of an order
	 * @param   int    $orderId         ID of the order
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addParamsToQueue($shippingParams, $orderId)
	{
		$this->records[$orderId] = $shippingParams;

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
			$case    = 'CASE a.id';

			foreach ($records as $orderId => $record)
			{
				$case .= ' WHEN ' . $orderId . ' THEN ' . $dbo->q(json_encode($record));
			}

			$case .= ' END';

			$query->update($dbo->qn('#__sellacious_orders', 'a'))
				->set($dbo->qn('a.shipping_params') . '=' . $case)
				->where('a.id IN (' . implode(', ', array_keys($records)) . ')');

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
