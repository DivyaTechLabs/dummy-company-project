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
use JModuleHelper;
use JObject;
use JText;
use ModSellaciousFilters;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class FreeShipping extends AbstractFilter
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
		/**
		 * IMPORTANT ANALYSIS:
		 *
		 * If it is flat by shop, it is either everything free or everything not free
		 * If it is rules by shop, we cannot tell free / not free yet (maybe later)
		 * If it is cart-wise or seller-wise by concerned seller, it is rules only. Again can't tell yet
		 *
		 * Therefore only option that remains is, "itemised" by "concerned seller"
		 */
		$items  = array();
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->getString('shipped_by') === 'seller' && $config->getInt('itemised_shipping') === 1 && $this->check($state))
		{
			$items[] = array('value' => 0, 'label' => JText::_('MOD_SELLACIOUS_FILTERS_FIELD_SHIPPING_ALL'));
			$items[] = array('value' => 1, 'label' => JText::_('MOD_SELLACIOUS_FILTERS_FIELD_SHIPPING_FREE'));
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
		if ($state->get('filter.free_shipping'))
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			if ($config->get('shipped_by') === 'seller' && $config->getInt('itemised_shipping') === 1)
			{
				$loader->addFilter(new FilterElement('!=', 'product_type', 'electronic'));
				$loader->addFilter(new FilterElement('=', 'flat_shipping', 1));
				$loader->addFilter(new FilterElement('<', 'shipping_flat_fee', CURRENCY_PRECISION));
			}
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

		$state->set('filter.free_shipping');

		ModSellaciousFilters::setState($state);

		$this->prepareLoader($loader, $state);

		/**
		 * FLAT = 0 -> FREE
		 * FLAT > N -> PAID
		 * RULE * * -> PAID
		 */

		$loader->addSelect(new SelectField('flat_shipping', 'flat'), true);
		$loader->addSelect(new SelectField('shipping_flat_fee', 'fee'));

		$loader->addFilter(new FilterElement('!=', 'product_type', 'electronic'));

		$loader->addGroupBy('flat_shipping');
		$loader->addGroupBy('shipping_flat_fee > 0');

		try
		{
			$free = false;
			$paid = false;
			$rows = $loader->getItems();

			foreach ($rows as $row)
			{
				if ($row->flat && $row->fee <= 0.00001)
				{
					$free = true;
				}
				else
				{
					$paid = true;
				}
			}

			return $free && $paid;
		}
		catch (Exception $e)
		{
			return false;
		}
	}
}
