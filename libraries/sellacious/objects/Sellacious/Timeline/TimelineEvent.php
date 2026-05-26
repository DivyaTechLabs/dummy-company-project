<?php
/**
 * @version     2.6.2
 * @package     Sellacious

 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Timeline;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\LayoutHelper;

/**
 * This class can record and render a significant event on a timeline
 * Example Usage:
 * $event = new TimelineEvent($data);
 * echo $event->render();
 *
 * @since   2.4.0
 */
class TimelineEvent
{
	const EVENT_STATUS_DECLINED = -2;
	const EVENT_STATUS_FAILED = -1;
	const EVENT_STATUS_INITIATED = 0;
	const EVENT_STATUS_SUCCESS = 1;
	const EVENT_STATUS_APPROVED = 2;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $eventId;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $title;

	/**
	 * @var  integer
	 *
	 * @since   2.4.0
	 */
	protected $status;

	/**
	 * @var  Date
	 *
	 * @since   2.4.0
	 */
	protected $eventDate;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $description;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $requestJson;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $responseJson;

	/**
	 * @param   array  $data  List of values as an associative array
	 *
	 * @since   2.4.0
	 */
	public function __construct($data = null)
	{
		if ($data)
		{
			$this->bind($data);
		}
	}

	/**
	 * Generate random identifier for the event
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function generateEventId()
	{
		$this->eventId = sha1(serialize($this));
	}

	/**
	 * @return  Date
	 *
	 * @since   2.4.0
	 */
	public function getEventDate()
	{
		return $this->eventDate;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getTitle()
	{
		return $this->title;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getDescription()
	{
		return $this->description;
	}

	/**
	 * @param   bool  $pretty  Whether to pretty print the JSON response
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getResponseJson($pretty = false)
	{
		return $pretty ? json_encode(json_decode($this->responseJson), JSON_PRETTY_PRINT) : $this->responseJson;
	}

	/**
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	public function getStatus()
	{
		return $this->status;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getEventId()
	{
		return $this->eventId;
	}

	/**
	 * Render timeline event in a layout
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function render()
	{
		return LayoutHelper::render('com_sellacious.timeline.event', $this);
	}

	/**
	 * Bind an associative array to the current object
	 *
	 * @param   array  $data  List of values as an associative array
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function bind($data)
	{
		foreach ($data as $key => $value)
		{
			$this->__set($key, $value);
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
		switch ($name)
		{
			case 'event_id':
			case 'eventId':
				$this->eventId = $value;
				break;
			case 'title':
			case 'description':
				$this->$name = $value;
				break;
			case 'status':
			case 'state':
				$this->status = (int) $value;
				break;
			case 'eventDate':
			case 'event_date':
			case 'created':
				if (!$value)
				{
					$value = 'now';
				}

				$this->eventDate = Factory::getDate($value);
				break;
			case 'request_json':
				$this->$name = json_decode($value) === null ? null : $value;
				break;
			case 'response_json':
			case 'response_data':
				$this->responseJson = json_decode($value) === null ? null : $value;
				break;
			default:
				// Do not set
				break;
		}
	}
}
