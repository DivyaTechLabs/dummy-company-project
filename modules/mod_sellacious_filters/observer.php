<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Event\AbstractEvent;
use Joomla\Event\Priority;
use Sellacious\Event\Observer\AbstractObserver;

require_once __DIR__ . '/module.php';

/**
 * Class ModSellaciousFiltersObserver
 *
 * @package  Sellacious\Event\Observer
 *
 * @since    2.4.0
 */
class ModSellaciousFiltersObserverSite extends AbstractObserver
{
	/**
	 * Method to return events to be observed by this observer
	 *
	 * @return  array  An array of events with method name as key and priority as value
	 *
	 * @since   2.4.0
	 */
	protected function getEventsMap()
	{
		return array(
			'onPopulateState'   => Priority::NORMAL,
			'onFetchCacheItems' => Priority::NORMAL,
		);
	}

	/**
	 * Method to populate state by filter module segments
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onPopulateState(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_sellacious.products' || $context === 'com_sellacious.stores')
		{
			$state = $event->getArgument('state');

			ModSellaciousFilters::populateState($state);
		}
	}

	/**
	 * Method to apply query parameters to the loader from state values for filter module segments
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onFetchCacheItems(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_sellacious.products')
		{
			$loader = $event->getArgument('loader');
			$state  = $event->getArgument('state');

			ModSellaciousFilters::setQueryFilter($loader, $state);
		}
	}
}
