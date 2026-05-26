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

use Exception;
use JObject;
use Joomla\Utilities\ArrayHelper;
use ModSellaciousFilters;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Listing\ListingType\ListingTypeHelper;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class ItemCondition extends AbstractFilter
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
		$state  = clone $state;
		$loader = new ProductsCacheReader;

		$state->set('filter.item_conditions');

		ModSellaciousFilters::setState($state);

		$this->prepareLoader($loader, $state);

		$loader->addSelect(new SelectField('listing_type'), true);
		$loader->addSelect(new SelectField('item_condition'));

		$loader->addGroupBy('listing_type');
		$loader->addGroupBy('item_condition');

		try
		{
			$rows = $loader->getItems();

			$pks1 = ArrayHelper::getColumn($rows, 'listing_type');
			$pks2 = ArrayHelper::getColumn($rows, 'item_condition');

			$ids = array_merge($pks1, $pks2);
		}
		catch (Exception $e)
		{
			$ids = null;
		}

		$items = array();

		if ($ids === null || count($ids) > 0)
		{
			$types = ListingTypeHelper::getAll();

			// We will remove all nodes that has children
			$remove = ArrayHelper::getColumn($types, 'parent_id');

			if ($ids)
			{
				// We also remove all nodes that are never used
				$unused = array_diff(array_keys($types), $ids);
				$remove = array_merge($remove, $unused);
			}

			foreach ($remove as $pk)
			{
				unset($types[$pk]);
			}

			$items = array_values($types);
		}

		return array(
			'items' => $items
		);
	}

	/**
	 * Method to apply the filter to search query using the state with values submitted
	 *
	 * @param   ProductsCacheReader  $loader  The cache reader object instance
	 * @param   JObject              $state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addFilter(ProductsCacheReader $loader, JObject $state)
	{
		$values = (array) $state->get('filter.item_conditions');

		if ($values)
		{
			$or = new FilterSet('or');

			$or->addElement(new FilterElement('in', 'listing_type', $values));
			$or->addElement(new FilterElement('in', 'item_condition', $values));

			$loader->addFilter($or);
		}
	}
}
