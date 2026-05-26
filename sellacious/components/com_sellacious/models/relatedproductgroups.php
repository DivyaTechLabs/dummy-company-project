<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

/**
 * Methods supporting a list records.
 *
 * @since   2.4.0
 */
class SellaciousModelRelatedProductGroups extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param  array  $config  An optional associative array of configuration settings.
	 *
	 * @see    JController
	 * @since  2.4.0_
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'title', 'a.title',
				'is_global', 'is_global',
				'is_collection', 'a.is_collection',
				'state', 'a.state',
				'created_by', 'u.name',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.0_
	 */
	protected function getListQuery()
	{
		$db      = $this->getDbo();
		$query   = $db->getQuery(true);
		$table   = SellaciousTable::getInstance('RelatedProductGroup');
		$allowed = AccessHelper::getAllowed('com_sellacious');

		$query->select('a.*, a.seller_uid = 0 AS is_global, u.name as created_by_name')
			->from($db->qn($table->getTableName(), 'a'));

		$query->join('left', $db->qn('#__users', 'u') . ' ON u.id = a.created_by');

		if ($allowed->get('relatedproductgroup.list'))
		{
			// Show all groups
		}
		elseif ($allowed->get('relatedproductgroup.list.own'))
		{
			$me = JFactory::getUser();
			$query->where('(a.created_by = ' . (int) $me->id . ' OR a.seller_uid = ' . (int) $me->id . ')');
		}
		else
		{
			$query->where('0');
		}

		// Filter by published state
		$state = $this->getState('filter.state');

		if (is_numeric($state))
		{
			$query->where('a.state = ' . (int) $state);
		}
		elseif ($state == '')
		{
			$query->where('(a.state IN (0, 1))');
		}

		$ordering = $this->state->get('list.fullordering', 'a.id ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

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
	protected function processList($items)
	{
		$me      = JFactory::getUser();
		$allowed = AccessHelper::getAllowed('com_sellacious');

		foreach ($items as $item)
		{
			$item->can_change    = $allowed->get('relatedproductgroup.edit.state');
			$item->can_delete    = !$item->protected && ($allowed->get('relatedproductgroup.delete') ||
			                                             ($allowed->get('relatedproductgroup.delete.own') && $item->created_by == $me->id));
			$item->can_edit      = $allowed->get('relatedproductgroup.edit') ||
			                       ($allowed->get('relatedproductgroup.edit.own') && $item->created_by == $me->id);
			$item->scope         = $item->is_global ? JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_FIELD_SCOPE_OPTION_GLOBAL') : JFactory::getUser($item->seller_uid)->name;
			$item->is_collection = $item->is_collection ? JText::_('JYES') : JText::_('JNO');
		}

		return parent::processList($items);
	}
}
