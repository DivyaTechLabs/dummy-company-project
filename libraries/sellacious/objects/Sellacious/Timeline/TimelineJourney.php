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

use JHtml;
use Joomla\CMS\Layout\LayoutHelper;
use JText;

/**
 * This class will load and render events on a timeline
 * Example usage:
 * $timeline = new TimelineJourney($events);
 * echo $timeline->render();
 *
 * @since   2.4.0
 */
class TimelineJourney
{
	/**
	 * @var   TimelineEvent[]
	 *
	 * @since   2.4.0
	 */
	protected $events = [];

	/**
	 * @param   TimelineEvent[]  $events  List of events to add
	 *
	 * @since   2.4.0
	 */
	public function __construct($events = null)
	{
		if ($events)
		{
			$this->addEvents($events);
		}
	}

	/**
	 * Get list of timeline events
	 *
	 * @return   TimelineEvent[]
	 *
	 * @since   2.4.0
	 */
	public function getTimeline()
	{
		return $this->events;
	}

	/**
	 * Add a single event to the timeline
	 *
	 * @param   TimelineEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addEvent(TimelineEvent $event)
	{
		$event->generateEventId();

		$this->events[] = $event;
	}

	/**
	 * Add multiple events to the timeline
	 *
	 * @param   TimelineEvent[]  $events  List of events to add
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addEvents($events)
	{
		foreach ($events as $event)
		{
			$this->addEvent($event);
		}
	}

	/**
	 * Add JS and CSS files for rendered timeline
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addScriptAndStyles()
	{
		JText::script('COM_SELLACIOUS_TIMELINE_VIEW_RESPONSE_TIP');
		JText::script('COM_SELLACIOUS_TIMELINE_VIEW_RESPONSE_CLOSE_TIP');

		JHtml::_('script', 'com_sellacious/layout.timeline.js', array('version' => S_VERSION_CORE, 'relative' => true));
		JHtml::_('stylesheet', 'com_sellacious/layout.timeline.css', array('version' => S_VERSION_CORE, 'relative' => true));

		JHtml::_('script', 'com_sellacious/plugin/highlight/highlight.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
		JHtml::_('stylesheet', 'com_sellacious/plugin/highlight/ocean.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
	}

	/**
	 * Render timeline of events in a layout
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function render()
	{
		return LayoutHelper::render('com_sellacious.timeline', $this->getTimeline());
	}
}
