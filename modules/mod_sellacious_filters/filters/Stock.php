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
use JText;
use ModSellaciousFilters;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class Stock extends AbstractFilter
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
		$items  = array();
		$config = ConfigHelper::getInstance('com_sellacious');

		if (!$config->getInt('hide_out_of_stock') && $this->check($state))
		{
			$items[] = array('value' => 0, 'label' => JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_STOCK_ALL'));
			$items[] = array('value' => 1, 'label' => JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_STOCK_IN_STOCK'));
		}

		return array(
			'items' => $items,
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
		if ($state->get('filter.in_stock'))
		{
			$loader->filterValue('no_stock', '0', '=');
		}
	}

	/**
	 * Method to retrieve a list of all manufacturers with some product
	 *
	 * @param   JObject  $state
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	protected function check(JObject $state)
	{
		$state  = clone $state;
		$loader = new ProductsCacheReader;

		$state->set('filter.in_stock');

		ModSellaciousFilters::setState($state);

		$this->prepareLoader($loader, $state);

		$loader->addSelect(new SelectField('no_stock'), true);
		$loader->addGroupBy('no_stock = 0');

		try
		{
			$on   = false;
			$off  = false;
			$rows = $loader->getItems();

			foreach ($rows as $row)
			{
				if ($row->no_stock == 0)
				{
					$on = true;
				}
				else
				{
					$off = true;
				}
			}

			return $on && $off;
		}
		catch (Exception $e)
		{
			return false;
		}
	}
}
