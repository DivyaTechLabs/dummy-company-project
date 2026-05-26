<?php
/**
 * @version     2.6.2
 * @package     Distyman Breadcrumb module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Event\AbstractEvent;
use Joomla\Event\Priority;
use Sellacious\Event\Observer\AbstractObserver;

JLoader::register('ModDistymanBreadCrumbsHelper', __DIR__ . '/helper.php');

/**
 * Class ModDistymanBreadcrumbsObserverSite
 *
 * @package  Sellacious\Event\Observer
 *
 * @since    2.4.7
 */
class ModDistymanBreadcrumbsObserverSite extends AbstractObserver
{
	/**
	 * Method to return events to be observed by this observer
	 *
	 * @return  array  An array of events with method name as key and priority as value
	 *
	 * @since   2.4.7
	 */
	protected function getEventsMap()
	{
		return array(
			'onBeforeDisplayView' => Priority::NORMAL
		);
	}

	/**
	 * Method to set title for breadcrumb
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @return  void
	 *
	 * @since   2.4.7
	 */
	public function onBeforeDisplayView(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_sellacious.product' && $this->getApplication()->isClient('site'))
		{
			$product = $event->getArgument('view')->get('item');

			if ($product)
			{
				ModDistymanBreadCrumbsHelper::setTitle(JText::sprintf('MOD_DISTYMAN_BREADCRUMBS_PRODUCT_TITLE', $product->title, $product->manufacturer));
			}
		}
	}
}
