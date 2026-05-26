<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\ProductsFilter;

// no direct access
defined('_JEXEC') or die;

use JFactory;
use Joomla\Registry\Registry;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Exception;
use JObject;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Database\Table\Field\SelectField;
use JText;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class DeliveryPickupAvailability extends AbstractFilter
{

	/**
	 * Get the list options for this filter section
	 *
	 * @param   JObject  $state
	 * @param   bool     $showAll
	 * @param   array    $params
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getOptions(JObject $state, $showAll = false, array $params = null)
	{
		$items = [
			(object) ['name' => 'Delivery', 'value' => 'delivery', 'title' => JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_FILTERS_STORE_DELIVERY_AVAILABLE_LABEL')],
			(object) ['name' => 'Pickup', 'value' => 'pickup', 'title' => JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_FILTERS_STORE_PICKUP_AVAILABLE_LABEL')]
		];

		return array(
			'items'   => $items,
			'limited' => false,
		);
	}

	/**
	 * Method to apply the filter to search query using the state with values submitted
	 *
	 * @param   ProductsCacheReader  $loader
	 * @param   JObject              $state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addFilter(ProductsCacheReader $loader, JObject $state)
	{
		$values = (array) $state->get('filter.delivery_pickup_availability');

		if ($values)
		{
			$sellerIDs                      = $this->getSellerIds();
			$sellersWithDeliveryAvailablity = $sellerIDs;
			$sellersWithPickupAvailablity   = $sellerIDs;

			if (in_array('delivery', $values))
			{
				$sellersWithDeliveryAvailablity = $this->getSellersWithAvailability($sellerIDs, 'delivery_hours');
			}

			if (in_array('pickup', $values))
			{
				$sellersWithPickupAvailablity = $this->getSellersWithAvailability($sellerIDs, 'pickup_hours');
			}

			$sellers = array_intersect($sellersWithDeliveryAvailablity, $sellersWithPickupAvailablity);
			$storeId = $state->get('filter.shop_uid');

			if (!$storeId && $sellers)
			{
				$loader->filterValue('seller_uid', $sellers);
			}
		}
	}

	/**
	 * Method to retrieve a list of all seller ids from cache
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getSellerIds()
	{
		$loader = new ProductsCacheReader;
		$loader->addSelect(new SelectField('seller_uid'), true);
		$loader->addGroupBy('seller_uid');

		try
		{
			$rows = $loader->getItems();
			$pks  = ArrayHelper::getColumn($rows, 'seller_uid');
		}
		catch (Exception $e)
		{
			$pks = [];
		}

		return array_unique($pks);
	}

	/**
	 * Method to filter sellers with specific availability conditions
	 *
	 * @param   array   $sellers
	 * @param   string  $type
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getSellersWithAvailability($sellers, $type)
	{
		return array_filter($sellers,
			function ($item) use ($type)
			{
				$timings = $this->helper->seller->getTimings($item, $type, 1);

				if (empty($timings))
				{
					return true;
				}

				if (!$this->isPresentInSlot($timings))
				{
					return false;
				}

				return true;
			}
		);
	}

	/**
	 * Method to check if present time is available in time slots
	 *
	 * @param   array  $timings
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isPresentInSlot($timings)
	{
		$now = JFactory::getDate();

		foreach ($timings as $timing)
		{
			if ($timing['week_day'] == ($now->format('N') - 1))
			{
				$utcTime = $this->getUtcTime($timing);

				if ($utcTime['full_day'] == 1)
				{
					return true;
				}

				$from = JFactory::getDate($utcTime['from_time']);
				$to   = JFactory::getDate($utcTime['to_time']);

				if ($from <= $now && $to >= $now)
				{
					return true;
				}
			}
			elseif ($timing['week_day'] > ($now->format('N') - 1) && $timing['state'])
			{
				return false;
			}
		}

		return false;
	}

	/**
	 * Method to convert time slot to UTC
	 *
	 * @param   array  $timing
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getUtcTime($timing)
	{
		$now    = JFactory::getDate();
		$day    = $now->format('D');
		$params = new Registry($timing['params']);
		$utc    = $params->get('timings_utc', array());

		if (!empty($utc))
		{
			$utcTimings = array_values(array_filter($utc,
				function ($item) use ($day)
				{
					return $item->day == $day;
				}
			));

			if (!empty($utcTimings))
			{
				$utcTiming           = array_shift($utcTimings);
				$timing['from_time'] = $utcTiming->start;
				$timing['to_time']   = $utcTiming->end;
			}
		}

		return $timing;
	}
}
