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

/**
 * Methods supporting a list of Sellacious records.
 */
class SellaciousModelPaymentMethods extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param    array  $config  An optional associative array of configuration settings.
	 *
	 * @see        JController
	 * @since      1.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'title', 'a.title',
				'type', 'a.type',
				'ordering', 'a.ordering',
				'handler', 'a.handler',
				'success_status', 'a.success_status',
				'percent_fee', 'a.percent_fee',
				'flat_fee', 'a.flat_fee',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db    = $this->getDbo();
		$me    = JFactory::getUser();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select($this->getState('list.select', 'a.*'))
			  ->from($db->qn('#__sellacious_paymentmethods') . ' AS a');

		// Filter by privileges
		if ($this->helper->access->check('paymentmethod.list'))
		{
			// Great, nothing to hide
		}
		elseif ($this->helper->access->check('paymentmethod.list.own'))
		{
			$userId = (int) $me->id;
			$query->where('(a.seller_uid = ' . $userId . ' OR a.created_by = ' . $userId . ')');
		}
		else
		{
			$query->where('0');
		}

		// Filter the comments over the search string if set.
		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int)substr($search, 3));
			}
			else
			{
				$search = $db->q('%' . $db->escape($search, true) . '%');
				$query->where('a.title LIKE ' . $search);
			}
		}

		// Filter by published state
		$state = $this->getState('filter.state');

		if (is_numeric($state))
		{
			$query->where('a.state = ' . (int)$state);
		}
		else
		{
			$query->where('a.state IN (0, 1)');
		}

		// Mode filter
		if ($mode = $this->getState('filter.mode'))
		{
			$query->where('a.is_live = ' . (int) ($mode == 'live'));
		}

		// Add the list ordering clause.
		$ordering = $this->state->get('list.fullordering', 'a.title ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 */
	protected function processList($items)
	{
		foreach ($items as &$item)
		{
			$this->helper->translation->translateRecord($item, 'sellacious_paymentmethod');
		}

		return $items;
	}
}
