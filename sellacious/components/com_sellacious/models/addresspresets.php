<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of Sellacious records.
 *
 * @since   2.4.0
 */
class SellaciousModelAddressPresets extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param  array  $config  An optional associative array of configuration settings.
	 *
	 * @see    JController
	 * @since  2.4.0
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'title', 'a.title',
				'state', 'a.state',
				'countries', 'countries',
				'modified', 'a.modified',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return   JDatabaseQuery
	 *
	 * @since  2.4.0
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select($this->getState('list.select', 'a.*'))
			->from($db->qn('#__sellacious_address_presets', 'a'));

		$query->select('GROUP_CONCAT(c.title SEPARATOR \', \') as countries');
		$query->join('left', $db->qn('#__sellacious_address_preset_countries', 'b') . ' ON b.preset_id = a.id');
		$query->join('left', $db->qn('#__sellacious_locations', 'c') . ' ON c.id = b.country_id');
		$query->group('a.id');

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

		$canDo = AccessHelper::getAllowed('com_sellacious');

		// Filter by privileges
		if (!$canDo->get('addresspreset.list'))
		{
			if ($canDo->get('addresspreset.list.own'))
			{
				$query->where('a.created_by = ' . (int) JFactory::getUser()->id);
			}
			else
			{
				$query->where('0');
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
			$query->where('(a.state IN (0, 1))');
		}

		// Add the list ordering clause.
		$ordering = $this->state->get('list.fullordering', 'a.id ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}
}
