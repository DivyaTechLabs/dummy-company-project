<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Order\Transaction;

use Exception;
use Sellacious\Transaction\TransactionBatch;
use Sellacious\Transaction\TransactionRecord;
use SellaciousHelper;
use stdClass;

/**
 * This object is to support a batch transaction of transactions for products order
 *
 * @package   Sellacious\Order\Transaction
 *
 * @since    2.4.0
 */
abstract class AbstractTransactionsBatch
{
	/**
	 * The transaction batch for the order. Entries that already exist in db will have their id set
	 *
	 * @var    TransactionBatch
	 *
	 * @since   2.4.0
	 */
	protected $batch;

	/**
	 * The main helper class of sellacious
	 *
	 * @var    SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * The order record
	 *
	 * @var    stdClass
	 *
	 * @since   2.4.0
	 */
	protected $order;

	/**
	 * The order items record to which process
	 *
	 * @var    stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $items;

	/**
	 * Class constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		$this->helper = SellaciousHelper::getInstance();
	}

	/**
	 * Method to retrieve all the entries in the batch
	 *
	 * @return  TransactionRecord[]
	 *
	 * @since   2.4.0
	 */
	public function getAll()
	{
		return $this->batch instanceof TransactionBatch ? $this->batch->getAll() : array();
	}

	/**
	 * Method to retrieve the batch object itself
	 *
	 * @return  TransactionBatch
	 *
	 * @since   2.4.0
	 */
	public function getBatch()
	{
		return $this->batch;
	}

	/**
	 * Method to retrieve the batch object itself
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function executeBatch()
	{
		if ($this->batch instanceof TransactionBatch)
		{
			// We have to execute partially, which have id not set... that means not already in the db
			$batch        = new TransactionBatch;
			$transactions = $this->getAll();

			foreach ($transactions as $transaction)
			{
				if (!$transaction->id)
				{
					$batch->add($transaction);
				}
			}

			return $batch->execute();
		}

		return false;
	}

	/**
	 * Method to add a transaction entry to the current batch
	 *
	 * @param   TransactionRecord  $record  The record to add into the batch
	 *
	 * @return  string  The entry identifier
	 *
	 * @since   2.4.0
	 */
	protected function add($record)
	{
		$filter = array(
			'list.select'   => 'a.id',
			'order_id'      => $record->order_id,
			'order_item_id' => $record->order_item_id,
			'context'       => $record->context,
			'context_id'    => $record->context_id,
			'reason'        => $record->reason,
			'crdr'          => $record->crdr,
			'amount'        => $record->amount,
			'currency'      => $record->currency,
		);
		$recId  = $this->helper->transaction->loadResult($filter);

		if ($recId)
		{
			$record->id = $recId;
		}

		return $this->batch->add($record);
	}
}
