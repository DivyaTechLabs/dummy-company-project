<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Joomla\Event\AbstractEvent;
use Joomla\Event\Dispatcher;
use Joomla\Event\Event;
use Joomla\Event\Priority;
use Sellacious\Event\Observer\AbstractObserver;

defined('_JEXEC') or die;

/**
 * Sellacious Checkout questions Observer
 *
 * @since  2.6.0
 */
class ComDistymanMaintenanceObserver extends AbstractObserver
{
	/**
	 * AbstractObserver constructor.
	 *
	 * @param   Dispatcher  $dispatcher
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function __construct(Dispatcher $dispatcher)
	{
		$language = JFactory::getLanguage();
		$current  = $language->getTag();

		$language->load('com_distyman_maintenance', __DIR__, 'en-GB');
		$language->load('com_distyman_maintenance', JPATH_SELLACIOUS, 'en-GB');
		$language->load('com_distyman_maintenance', __DIR__, $current);
		$language->load('com_distyman_maintenance', JPATH_SELLACIOUS, $current);

		parent::__construct($dispatcher);
	}

	/**
	 * Method to return events to be observed by this observer
	 *
	 * @return  array  An array of events with method name as the key and priority as value
	 *
	 * @since   2.6.0
	 */
	protected function getEventsMap()
	{
		return [
			'onLoadMenu' => Priority::NORMAL,
		];
	}

	/**
	 * Handler for the menu setup event
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function onLoadMenu(AbstractEvent $event)
	{
		/** @var  Event $event */
		$menu = simplexml_load_string(file_get_contents(__DIR__ . '/menu.xml'));

		if ($menu instanceof SimpleXMLElement)
		{
			$menus   = $event->getArgument('menus', []);
			$menus[] = $menu;

			$event->setArgument('menus', $menus);
		}
	}
}
