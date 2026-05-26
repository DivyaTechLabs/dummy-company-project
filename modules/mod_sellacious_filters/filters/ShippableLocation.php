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

defined('_JEXEC') or die;

use JFactory;
use JObject;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class ShippableLocation extends AbstractFilter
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
		$db    = JFactory::getDbo();
		$term  = isset($params['term']) ? $params['term'] : '';
		$items = array();

		if ($term !== '')
		{
			$searchIn = (array) $this->getCfg('location_search_in', 'country');
			$filters  = array(
				'list.select' => 'CONCAT(a.title, IFNULL(CONCAT(", ", a.area_title), ""), IFNULL(CONCAT(", ", a.state_title), ""), IFNULL(CONCAT(", ", a.country_title), "")) AS value, a.id',
				'list.order'  => 'a.title',
				'type'        => $searchIn ?: 'country',
				'state'       => '1',
				'list.where'  => array(
					'a.parent_id >= 1',
					'a.title LIKE ' . $db->q($db->escape($term, true) . '%', false)
				),
			);
			$items    = $this->helper->location->loadObjectList($filters);
		}

		return array(
			'items' => $items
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
		$value = $state->get('filter.shippable_location');

		if (!$value)
		{
			return;
		}

		// Get all ancestor locations, we'll match them with the allowed locations
		$queried = $this->helper->location->getAncestry($value, 'A');

		// Do not forget that a larger region set in configuration always allows it sub-regions
		$global  = $this->helper->location->getShipping();
		$global  = array_reduce($global, 'array_merge', array());

		$allowed = empty($global) ? $queried : array_intersect((array) $global, (array) $queried);

		// No match with global, meaning we can't ship
		if (count($allowed) === 0)
		{
			$loader->fallacy();
		}

		// Match with queried hierarchy list as it may contain wider scope than global
		$config     = ConfigHelper::getInstance('com_sellacious');
		$shippedBy  = $config->get('shipped_by');
		$sellerPref = $config->get('shippable_location_by_seller');

		if ($shippedBy === 'seller' && $sellerPref)
		{
			$queried[] = 0;

			$loader->filterIntersectJsonArray('seller_gl_id', 'all', array_map('intval', $queried));
		}
	}
}
