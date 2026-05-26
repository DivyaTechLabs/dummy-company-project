<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Subhas Chandra Show <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Joomla\Utilities\ArrayHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of Manufacturers
 *
 * @since   2.4.0
 */
class SellaciousModelManufacturers extends SellaciousModelList
{
	/**
	 * Constructor
	 *
	 * @param   array  $config  An optional associative array of configuration settings
	 *
	 * @see     JControllerLegacy
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id',
				'a.id',
				'title',
				'a.title',
				'state',
				'a.state',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to auto-populate the model state
	 *
	 * This method should only be called once per instantiation and is designed
	 * to be called on the first call to the getState() method unless the model
	 * configuration flag to ignore the request is set
	 *
	 * Note. Calling getState in this method will result in recursion
	 *
	 * @param   string  $ordering   An optional ordering field
	 * @param   string  $direction  An optional direction (asc|desc)
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		if ($storeId = $this->app->input->getInt('store_id'))
		{
			$this->state->set('store.id', $storeId);
		}

		$this->setState('list.start', 0);
		$this->setState('list.limit', 0);
	}

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.0
	 */
	protected function getListQuery()
	{
		// Create a new query object
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$store_id = $this->state->get('store.id');

		// Select the required fields from the table
		$query->select('a.*')->from($db->qn('#__sellacious_manufacturers', 'a'))->where('a.state = 1');

		$query->select(' u.name, u.username, u.email')
			->join('INNER', $db->qn('#__users', 'u') . ' ON a.user_id = u.id')
			->where('u.block = 0')
			->order('a.title ASC');

		$config        = ConfigHelper::getInstance('com_sellacious');
		$hideEmptyMfrs = $config->get('hide_empty_mfrs', 1);

		if ($hideEmptyMfrs)
		{
			$query->leftJoin('#__sellacious_products as p ON p.manufacturer_id = a.user_id')
				->where('p.id IS NOT NULL')
				->group('a.id');
		}

		if ($store_id)
		{
			$storeQuery	= $db->getQuery(true);
			$storeQuery->select('DISTINCT p.manufacturer_id as mf_id')
				->from($db->qn('#__sellacious_products', 'p'))
				->where('p.state = 1 AND p.manufacturer_id > 0')
				->join('INNER', $db->qn('#__sellacious_product_sellers', 'psx') . ' ON p.id = psx.product_id AND psx.state = 1')
				->where('psx.seller_uid = ' . (int) $store_id);

			$query->where('a.id IN (' . $storeQuery . ')');
		}

		return $query;
	}
}
