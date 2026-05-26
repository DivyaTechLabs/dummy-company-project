<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Sellacious\CustomField\Category\CategoryCustomField;

/**
 * Methods supporting a list of Sellacious records.
 */
class SellaciousModelFields extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see    JControllerLegacy
	 * @since  1.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'parent_id', 'a.parent_id',
				'title', 'a.title',
				'lft', 'a.lft',
				'rgt', 'a.rgt',
				'alias', 'a.alias',
				'state', 'a.state',
				'global', 'a.global',
				'unique_within_context', 'a.unique_within_context',
				'level', 'a.level',
				'path', 'a.path',
				'type', 'a.type',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Get the filter form
	 *
	 * @param   array    $data      data
	 * @param   boolean  $loadData  load current data
	 *
	 * @return  JForm|boolean  The JForm object or false on error
	 *
	 * @since   2.4.0
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form    = parent::getFilterForm($data, $loadData);
		$context = $this->getState('filter.context');

		if ($context != 'product')
		{
			$form->removeField('product_category_id', 'filter');
			$form->removeField('unique', 'filter');
			$form->removeField('filterable', 'filter');
			$form->removeField('sortable', 'filter');
		}

		return $form;
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 * @since   1.6
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select($this->getState('list.select', 'a.*'))
			->from('`#__sellacious_fields` AS a')
			->where('a.level > 0')
			// Add the level in the tree.
			->select('COUNT(DISTINCT c2.id) AS level')
			->join('LEFT OUTER', $db->qn('#__sellacious_fields') . ' AS c2 ON a.lft > c2.lft AND a.rgt < c2.rgt')
			->group('a.id, a.lft, a.rgt, a.parent_id, a.title');

		$context = $this->getState('filter.context');

		// Select categories the fields are assigned to
		if ($context == 'product')
		{
			$subQuery = $db->getQuery(true)
				->select('COUNT(DISTINCT c.id) as total_assigned_categories')
				->from($db->qn('#__sellacious_category_fields', 'cf'))
				->join('left', $db->qn('#__sellacious_categories', 'c') . ' ON c.id = cf.category_id AND c.state IN (0,1)')
				->where('cf.field_id = a.id');

			$query->select('(' . $subQuery->__toString() . ') AS total_assigned_categories')
				->join('left', $db->qn('#__sellacious_category_fields', 'f') . ' ON f.field_id = a.id');

			// Filter by category
			$productCategoryIds = array_filter(explode(',', $this->getState('filter.product_category_id')), function ($var) {
				return ($var !== null && $var !== false && $var !== '');
			});

			if ($productCategoryIds)
			{
				$filterNone = in_array(0, $productCategoryIds);
				$conditions = [];

				$productCategoryIds = array_filter($productCategoryIds);

				if ($productCategoryIds)
				{
					$conditions[] = 'f.category_id IN (' . implode(',', array_filter($productCategoryIds)) . ')';
				}

				if ($filterNone)
				{
					$conditions[] = 'f.category_id IS NULL';
				}

				$query->where('(' . implode(' OR ', $conditions) . ')')
					->where('a.global = 0');
			}
		}

		// Filter by search in title
		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int) substr($search, 3));
			}
			else
			{
				$search = $db->q('%' . $db->escape($search, true) . '%');
				$query->where('a.title LIKE ' . $search);
			}
		}

		// Filter on the level.
		if ($level = $this->getState('filter.level'))
		{
			$query->where('a.level <= ' . (int) $level);
		}

		// Filter on the level.
		if ($type = $this->getState('filter.type'))
		{
			$query->where('a.type = ' . $db->q($type));
		}

		// Filter on the parent group.
		if ($fieldgroup = $this->getState('filter.fieldgroup'))
		{
			$query->where('(a.parent_id = ' . $db->q($fieldgroup) . ' OR a.id = ' . $db->q($fieldgroup) . ')');
		}

		// Filter on the filterable attribute.
		$filterable = $this->getState('filter.filterable');

		if (is_numeric($filterable))
		{
			$query->where('a.filterable = ' . (int) $filterable);
		}

		$sortable = $this->getState('filter.sortable');

		if (is_numeric($sortable))
		{
			$query->where('a.sortable = ' . (int) $sortable);
		}

		// Filter on the global attribute.
		$global = $this->getState('filter.global');

		if (is_numeric($global))
		{
			$query->where('a.global = ' . (int) $global);
		}

		// Filter on the unique attribute.
		$unique = $this->getState('filter.unique');

		if (is_numeric($unique))
		{
			$query->where('a.unique_within_context = ' . (int) $unique);
		}

		// Filter on the context.
		if ($context)
		{
			// $query->join('LEFT', $db->qn('#__sellacious_fields').' AS g ON a.parent_id = g.id')
			$query->where('a.context = ' . $db->q($context));
		}

		// Filter by published state
		$state = $this->getState('filter.state');

		if (is_numeric($state))
		{
			$query->where('a.state = ' . (int) $state);
		}
		elseif ($state == '')
		{
			$query->where('a.state IN (0, 1)');
		}

		$ordering = $this->state->get('list.fullordering', 'a.lft ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		$state     = $this->getState();
		$arguments = array(
			'context' => 'com_sellacious.fields',
			'query'   => $query,
			'state'   => $state
		);

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onProcessListQuery', $arguments);

		return $query;
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items  The items loaded from the database using the list query
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	protected function processList($items): array
	{
		$items   = parent::processList($items);
		$context = $this->getState('filter.context');

		if ($context !== 'product')
		{
			return $items;
		}

		foreach ($items as $item)
		{
			$item->assigned_categories = [];

			if (isset($item->total_assigned_categories) && $item->total_assigned_categories > 0)
			{
				$field = new CategoryCustomField(null, $item->id);

				$item->assigned_categories = $field->getCategories(true);
			}
		}

		return $items;
	}
}
