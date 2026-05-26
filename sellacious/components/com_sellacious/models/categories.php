<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
use Sellacious\Event\EventHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of Categories.
 *
 * @since  1.0.0
 */
class SellaciousModelCategories extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see    JController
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
				'level', 'a.level',
				'path', 'a.path',
				'type', 'a.type',
				'is_default', 'a.is_default',
				'itemcount_order_asc', 'a.itemcount_order_asc',
				'item_count_total', 'a.item_count_total',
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
	 * @since   2.5.1
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form = parent::getFilterForm($data, $loadData);
		$type = $this->getState('filter.type');

		if (strpos($type, 'product/') === false)
		{
			$form->removeField('product_field_ids', 'filter');
		}

		return $form;
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.0.0
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select($this->getState('list.select', 'a.*'))
			->from($db->qn('#__sellacious_categories') . ' AS a')
			->where('a.level > 0')
			// Add the level in the tree.
			->select('COUNT(DISTINCT c2.id) AS level')
			->join('LEFT OUTER', $db->qn('#__sellacious_categories') . ' AS c2 ON a.lft > c2.lft AND a.rgt < c2.rgt')
			->group('a.id, a.lft, a.rgt, a.parent_id, a.title');

		// Filter the comments over the search string if set.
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
			// allowing multiple types, esp. for modal list "types in csv"
			$type = array_map(array($db, 'q'), explode(',', $type));
			$query->where('a.type IN (' . implode(', ', $type) . ')');
		}

		if (strpos($this->getState('filter.type'), 'product/') !== false)
		{
			$fieldIds = array_filter(explode(',', $this->getState('filter.product_field_ids')));

			if ($fieldIds)
			{
				$query->join('left', $db->qn('#__sellacious_category_fields', 'cf') . ' ON cf.category_id = a.id')
					->where('cf.field_id IN (' . implode(',', $fieldIds) . ')');
			}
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
			// `itemcount_order_asc` stores ranking according to `item_count` and maintained hierarchy in ascending order
			// `itemcount_order_desc` is used for descending order because `itemcount_order_asc DESC` won't maintain the hierarchy
			if ($ordering == 'a.itemcount_order_asc DESC')
			{
				$ordering = 'a.itemcount_order_desc ASC';
			}

			$query->order($db->escape($ordering));
		}

		$arguments = array(
			'context' => 'com_sellacious.sellacious.categories',
			'query'   => $query,
			'state'   => $this->getState(),
		);

		EventHelper::trigger('onProcessListQuery', $arguments);

		return $query;
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items  The items loaded from the database using the list query
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function processList($items)
	{
		$type = $this->getState('filter.type');

		foreach ($items as $item)
		{
			$this->helper->translation->translateRecord($item, 'sellacious_categories');

			if (strpos($type, 'product/') === false)
			{
				$item->item_count = (int) $this->helper->category->countItems($item->id);
			}
		}

		return parent::processList($items);
	}

	/**
	 * Method to allow derived classes to preprocess the form.
	 *
	 * @param   \JForm  $form   A \JForm object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  \Exception if there is an error in the form event.
	 *
	 * @since   2.4.2
	 */
	protected function preprocessForm(\JForm $form, $data, $group = 'content')
	{
		if ($form->getName() == 'com_sellacious.categories.filter')
		{
			$isProductCategory = preg_match('/product\/*/', $this->getState('filter.type'));

			if ($isProductCategory)
			{
				$form->setFieldAttribute('target_category', 'types', $this->getState('filter.type'), 'batch');
			}
			else
			{
				$form->removeGroup('batch');
			}
		}

		parent::preprocessForm($form, $data, $group);
	}
}
