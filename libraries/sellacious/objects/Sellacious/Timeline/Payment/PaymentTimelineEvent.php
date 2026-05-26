<?php
/**
 * @version     2.6.2
 * @package     Sellacious

 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Timeline\Payment;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use JText;
use Sellacious\Timeline\TimelineEvent;

/**
 * This class can record and render a payment event on a timeline
 *
 * @since   2.4.0
 */
class PaymentTimelineEvent extends TimelineEvent
{
	/**
	 * @var  integer
	 *
	 * @since   2.4.0
	 */
	public $paymentId;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	public $methodName;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	public $transactionId;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $responseMessage;

	/**
	 * @param   integer  $paymentId  Payment record Id
	 *
	 * @since   2.4.0
	 */
	public function __construct($paymentId = null)
	{
		parent::__construct();

		if ($paymentId)
		{
			$this->loadRecord($paymentId);
		}
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getTitle()
	{
		if (!$this->title)
		{
			switch ($this->status)
			{
				case static::EVENT_STATUS_DECLINED:
					$this->__set('title', JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_TITLE_DECLINED'));
					break;
				case static::EVENT_STATUS_FAILED:
					$this->__set('title', JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_TITLE_FAILED'));
					break;
				case static::EVENT_STATUS_INITIATED:
					$this->__set('title', JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_TITLE_ATTEMPTED'));
					break;
				case static::EVENT_STATUS_SUCCESS:
					$this->__set('title', JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_TITLE_SUCCESS'));
					break;
				case static::EVENT_STATUS_APPROVED:
					$this->__set('title', JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_TITLE_APPROVED'));
					break;
				default:
					break;
			}
		}

		return parent::getTitle();
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getDescription()
	{
		if (!$this->description)
		{
			$desc = $this->methodName ? JText::sprintf('COM_SELLACIOUS_PAYMENT_TIMELINE_DESC_METHOD', $this->methodName) : '';

			if ($this->transactionId)
			{
				$desc .= ' ' . JText::sprintf('COM_SELLACIOUS_PAYMENT_TIMELINE_TRANSACTION_ID', $this->transactionId);
			}

			$this->__set('description', $desc);
		}

		return parent::getDescription();
	}

	/**
	 * Load payment record as a timeline event
	 *
	 * @param   integer  $paymentId  Payment record Id
	 *
	 * @return  void
	 *
	 * @since  2.4.0
	 */
	protected function loadRecord($paymentId)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id as paymentId, a.method_name, a.transaction_id, a.state, a.created, a.response_data, a.response_message')
			->from($db->qn('#__sellacious_payments', 'a'))
			->where('a.id = ' . (int) $paymentId);

		$db->setQuery($query);

		$payment = $db->loadAssoc();

		if ($payment)
		{
			$this->bind($payment);
		}
	}

	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function __set($name, $value)
	{
		parent::__set($name, $value);

		switch ($name)
		{
			case 'payment_id':
			case 'paymentId':
				$this->paymentId = (int) $value;
				break;
			case 'method_name':
			case 'methodName':
				$this->methodName = $value;
				break;
			case 'transaction_id':
			case 'transactionId':
				$this->transactionId = $value;
				break;
			case 'response_message':
			case 'responseMessage':
				$this->responseMessage = $value;
				break;
			default:
				// Do not set
				break;
		}
	}
}
