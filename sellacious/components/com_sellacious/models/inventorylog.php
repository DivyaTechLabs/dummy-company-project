<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Methods supporting a list of Sellacious records.
 */
class SellaciousModelInventorylog extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JController
	 * @since   2.5.0
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'date_from', 'date_to', 'a.created', 'a.id'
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
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($this->getState('list.select', 'a.*'))
			->from($db->qn('#__sellacious_stats_logs') . ' AS a');

		$from = $this->getState('filter.date_from');

		if (!empty($from))
		{
			$date = $this->helper->core->fixDate($from, null, 'UTC');

			$query->where('a.created >= ' . $db->q($date));
		}

		$to = $this->getState('filter.date_to');

		if (!empty($to))
		{
			$date = $this->helper->core->fixDate($to, null, 'UTC');

			$query->where('a.created <= ' . $db->q($date));
		}

		$ordering = $this->state->get('list.fullordering', '');
		$ordering = empty(trim($ordering)) ? 'a.created DESC' : $ordering;

		$query->order($db->escape($ordering));

		return $query;
	}

	/**
	 * Method to get all records with column name to build csv.
	 *
	 * @return  array
	 *
	 * @since   2.5.0
	 */
	public function getCsvData()
	{
		$db         = $this->getDbo();
		$query      = $db->getQuery(true);
		$exportCols = [
			'a.changed_products',
			'a.total_products',
			'a.changed_variants',
			'a.total_variants',
			'a.changed_listings',
			'a.total_listings',
			'a.created'
		];

		$query->select($exportCols)
			->from($db->qn('#__sellacious_stats_logs', 'a'));

		$records = $db->setQuery($query)->loadAssocList();

		if (count($records) > 0)
		{
			$columns = str_replace('_', ' ', array_keys((array) $records[0]));

			return array_merge([$columns], $records);
		}

		return [];
	}
}
