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

use JModuleHelper;
use JObject;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Database\Table\Filter\FilterElement;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class Price extends AbstractFilter
{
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
		$price = $state->get('filter.price');

		// We might need to convert amount from customer currency to 'sales_price_fx' currency
		if (is_array($price))
		{
			if (isset($price['min']) && $price['min'] > 0)
			{
				$loader->addFilter(new FilterElement('>=', 'sales_price_fx', (float) $price['min']));
			}

			if (isset($price['max']) && $price['max'] > 0)
			{
				$loader->addFilter(new FilterElement('<=', 'sales_price_fx', (float) $price['max']));
			}
		}
	}
}
