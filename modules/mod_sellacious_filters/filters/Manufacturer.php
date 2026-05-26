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

use Exception;
use JModuleHelper;
use JObject;
use Joomla\Utilities\ArrayHelper;
use ModSellaciousFilters;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Database\Table\Field\SelectField;
use stdClass;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
class Manufacturer extends AbstractFilter
{
	/**
	 * Flag to indicate whether a list is limited due to configured limit and has more items to show
	 *
	 * @var  bool
	 *
	 * @since   2.4.0
	 */
	protected $is_limited;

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
		$limit = $showAll ? null : $this->getCfg('manufacturer_limit', 10);
		$items = $this->getManufacturers($state, $limit);

		return array(
			'items'   => $items,
			'limited' => $this->is_limited,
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
		$value = (array) $state->get('filter.manufacturers');

		if ($value)
		{
			$loader->filterValue('manufacturer_id', $value);
		}
	}

	/**
	 * Method to retrieve a list of all manufacturers with some product
	 *
	 * @param   JObject  $state
	 * @param   int      $limit
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getManufacturers(JObject $state, $limit = null)
	{
		$state  = clone $state;
		$loader = new ProductsCacheReader;

		$state->set('filter.manufacturers');

		ModSellaciousFilters::setState($state);

		$this->prepareLoader($loader, $state);

		$loader->addSelect(new SelectField('manufacturer_id'), true);
		$loader->addGroupBy('manufacturer_id');

		try
		{
			$rows = $loader->getItems();
			$pks  = ArrayHelper::getColumn($rows, 'manufacturer_id');
		}
		catch (Exception $e)
		{
			$pks = null;
		}

		$filter = array(
			'list.select' => 'a.user_id, a.title, u.name',
			'list.where'  => array(
				'a.state = 1',
				'u.block = 0'
			),
			'list.join'   => array(
				array('INNER', '#__users u ON a.user_id = u.id'),
			),
			'list.group'  => array('a.user_id'),
			'list.order'  => 'a.title ASC',
		);

		if (is_array($pks))
		{
			$filter['user_id'] = $pks;
		}

		if ($limit)
		{
			$filter['list.limit'] = $limit + 1;
		}

		$list = $this->helper->manufacturer->loadObjectList($filter);

		foreach ($list as $item)
		{
			$item->title = $item->title ?: $item->name;
		}

		if ($limit && count($list) > $limit)
		{
			$this->is_limited = true;

			$list = array_slice($list, 0, -1);
		}

		return $list;
	}
}
