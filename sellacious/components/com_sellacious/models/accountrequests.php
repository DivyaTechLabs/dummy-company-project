<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

/**
 * Methods supporting a list of Sellacious records.
 *
 * @since   2.4.4
 */
class SellaciousModelAccountRequests extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see    JController
	 * @since  2.4.4
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'name', 'a.name',
				'email', 'a.email',
				'phone', 'a.phone',
				'status', 'a.status',
				'company_name', 'a.company_name',
				'submission_date', 'a.submission_date',
				'account_number', 'account_number',
				'approved_date', 'approved_date',
				'rejected_date', 'rejected_date',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.4
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db       = $this->getDbo();
		$query    = $db->getQuery(true);
		$nullDate = $db->getNullDate();

		// Select the required fields from the table.
		$query->select($this->getState('list.select', 'a.*'))
			->from($db->qn('#__sellacious_account_requests', 'a'));

		$query->select('c.account_number');
		$query->join('left', $db->qn('#__users', 'u') . ' ON u.id = a.user_id');
		$query->join('left', $db->qn('#__sellacious_clients', 'c') . ' ON c.user_id = u.id');

		$query->select('IF(a.status = 1, a.processed_date, ' . $db->q($nullDate) . ') AS approved_date');
		$query->select('IF(a.status = 0, a.processed_date, ' . $db->q($nullDate) . ') as rejected_date');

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
				$parts  = [
					'a.name LIKE ' . $search,
					'a.email LIKE ' . $search,
					'a.phone LIKE ' . $search,
					'a.company_name LIKE ' . $search,
					'c.account_number LIKE ' . $search,
				];

				$query->where('(' . implode(' OR ', $parts) . ')');
			}
		}

		$canDo = AccessHelper::getAllowed('com_sellacious');

		// Filter by privileges
		if (!$canDo->get('fbp.accountrequest.list'))
		{
			$query->where('0');
		}

		// Filter by approval status
		$state = $this->getState('filter.status');

		if (is_numeric($state))
		{
			$query->where('a.status = ' . (int) $state);
		}

		// Add the list ordering clause.
		$ordering = $this->state->get('list.fullordering', 'a.submission_date DESC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}
}
