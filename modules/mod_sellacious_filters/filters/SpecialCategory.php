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
class SpecialCategory extends AbstractFilter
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
		$limit = $showAll ? null : $this->getCfg('special_categories_limit', 10);
		$items = $this->getCategories($state, $limit);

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
		$values = (array) $state->get('filter.special_category');

		if ($values)
		{
			$loader->filterIntersectJsonArray('spl_cat_ids', null, $values);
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
	protected function getCategories(JObject $state, $limit = null)
	{
		$state  = clone $state;
		$loader = new ProductsCacheReader;

		$state->set('filter.special_category');

		ModSellaciousFilters::setState($state);

		$this->prepareLoader($loader, $state);

		$loader->addSelect(new SelectField('spl_cat_ids', 'categories'), true);
		$loader->filterValue('spl_cat_ids', '[]', '!=');
		$loader->filterValue('spl_cat_ids', '', '!=');
		$loader->addGroupBy('spl_cat_ids');

		try
		{
			$rows = $loader->getItems();
			$list = ArrayHelper::getColumn($rows, 'categories');

			$collate = array();

			foreach ($list as $row)
			{
				$i = json_decode($row, true);

				if ($i)
				{
					$collate[] = $i;
				}
			}

			$pks = array_unique(array_reduce($collate, 'array_merge', array()));
		}
		catch (Exception $e)
		{
			$pks = null;
		}

		$filter = array(
			'list.select' => 'a.id, a.title',
			'list.where'  => array('a.state = 1', 'a.level > 0'),
			'list.order'  => 'a.title ASC'
		);

		if (is_array($pks))
		{
			$filter['id'] = $pks;
		}

		if ($limit)
		{
			$filter['list.limit'] = $limit + 1;
		}

		$list = $this->helper->splCategory->loadObjectList($filter);

		if ($limit && count($list) > $limit)
		{
			$this->is_limited = true;

			$list = array_slice($list, 0, -1);
		}

		return $list;
	}
}
