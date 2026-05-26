<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Order\Transaction;

// No direct access
defined('_JEXEC') or die;

use Exception;

/**
 * This object is to support a batch transaction of transactions for product cancelled
 *
 * @package   Sellacious\Order\Transaction
 *
 * @since    2.4.0
 */
class CancellationTransactionBatch extends ReturnTransactionsBatch
{
	/**
	 * @var   string  Context of RMA Request
	 *
	 * @since  2.4.0
	 */
	protected $context = 'order.item.cancellation';

	/**
	 * @var   string  Status type of the order to be set, when the RMA request is approved
	 *
	 * @since  2.4.0
	 */
	protected $approvalStatus = 'cancelled';
}
