<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
defined('_JEXEC') or die;

/**
 * Sellacious model
 *
 * @since   2.5.5
 */
class DistymanSeoModelUnknowns extends SellaciousModelList
{
	/**
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * The constructor method
	 *
	 * @param   array  $config  The config array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	public function __construct($config = [])
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = [
				'a.id',
				'a.url',
				'a.access_count',
				'a.last_updated_at',
			];
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	protected function getListQuery()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($this->getState('list.select', 'a.*'))
			->from($db->qn('#__distyman_seo_unknown_urls', 'a'));

		$search = $this->getState('filter.search');

		if ($search)
		{
			$query->where('a.url LIKE ' . $db->q('%' . $db->escape($search) . '%', false));
		}

		$ordering = $this->getState('list.fullordering', '');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}
}
