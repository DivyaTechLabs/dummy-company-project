<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Timeline\Payment;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use JText;
use Sellacious\Timeline\TimelineJourney;
use Sellacious\Timeline\TimelineEvent;

/**
 * This class will load and render payment events on a timeline, for an order
 *
 * @since   2.4.0
 */
class PaymentTimelineJourney extends TimelineJourney
{
	/**
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $orderId;

	/**
	 * @param   int  $orderId  Order id
	 *
	 * @since   2.4.0
	 */
	public function __construct($orderId)
	{
		parent::__construct();

		$this->orderId = (int) $orderId;
	}

	/**
	 * Get list of timeline events, load first if its not already loaded
	 *
	 * @return   TimelineEvent[]
	 *
	 * @since   2.4.0
	 */
	public function getTimeline()
	{
		if (!$this->events)
		{
			$this->loadEvents();
		}

		return parent::getTimeline();
	}

	/**
	 * Load list of timeline events
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadEvents()
	{
		$this->addEvents($this->getHistory());

		if ($this->events)
		{
			$last = end($this->events);

			$zeroEvent            = new PaymentTimelineEvent;
			$zeroEvent->title     = JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_TITLE_STARTED');
			$zeroEvent->status    = $zeroEvent::EVENT_STATUS_INITIATED;
			$zeroEvent->eventDate = $last->getEventDate()->toSql();

			$this->addEvent($zeroEvent);
		}
	}

	/**
	 * Get payment history for an order
	 *
	 * @return  PaymentTimelineEvent[]
	 *
	 * @since   2.4.0
	 */
	protected function getHistory()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id as paymentId, IF(a.method_name, a.method_name, b.title) as method_name')
			->select('a.transaction_id, a.state, a.created, a.response_data, a.response_message')
			->from($db->qn('#__sellacious_payments', 'a'))
			->join('left', $db->qn('#__sellacious_paymentmethods', 'b') . ' ON b.id = a.method_id')
			->where('a.order_id = ' . $this->orderId)
			->where('a.context = ' . $db->q('order'))
			->order('a.created DESC');

		$db->setQuery($query);

		/** @var PaymentTimelineEvent[] $payments */
		return $db->loadObjectList('paymentId', PaymentTimelineEvent::class);
	}
}
