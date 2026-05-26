<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of Stores
 *
 * @since   1.5.3
 */
class SellaciousModelStores extends SellaciousModelList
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
	 * @since   1.5.3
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
	 * @since   1.5.3
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		$arguments = array(
			'context' => 'com_sellacious.stores',
			'state'   => &$this->state,
		);

		EventHelper::trigger('onPopulateState', $arguments);
	}

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.5.3
	 */
	protected function getListQuery()
	{
		// Create a new query object
		$db    = $this->getDbo();
		$query = $db->getQuery(true);
		$date  = JFactory::getDate();
		$now   = $date->format('H:i:s');

		// Select the required fields from the table
		$query->select('a.*')->from($db->qn('#__sellacious_sellers', 'a'))->where('a.state = 1');

		$query->select(' u.name, u.username, u.email')
			->join('INNER', $db->qn('#__users', 'u') . ' ON a.user_id = u.id')
			->where('u.block = 0')
			->order('a.created DESC');

		$config          = ConfigHelper::getInstance('com_sellacious');
		$hideEmptyStores = $config->get('hide_stores_with_no_products', false);

		if ($hideEmptyStores)
		{
			$query->join('left', $db->qn('#__sellacious_product_sellers', 'psx') . ' ON psx.seller_uid = a.user_id')
				->where('psx.product_id > 0')
				->group('a.user_id');
		}

		$state     = $this->getState();
		$arguments = array(
			'context' => 'com_sellacious.stores',
			'query'   => $query,
			'state'   => $state,
		);

		// Filter by open stores
		$weekDay    = $date->format('N') - 1;
		$openStores = $state->get('filter.show_open_stores', 0);

		if ($openStores)
		{
			$query->join('left', $this->_db->qn('#__sellacious_seller_timings', 'to') . ' ON to.seller_uid = a.user_id AND to.week_day = ' . $weekDay . ' AND to.state = 1 AND to.type = ' . $this->_db->quote('timings'));
			$query->where('to.from_time <= ' . $this->_db->quote($now) . ' AND to.to_time >= ' . $this->_db->quote($now));
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onProcessListQuery', $arguments);

		return $query;
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.5.3
	 */
	protected function processList($items)
	{
		if (is_array($items))
		{
			$config = ConfigHelper::getInstance('com_sellacious');
			$show   = $config->get('show_store_product_count', 1);

			foreach ($items as $item)
			{
				$item->profile       = $this->helper->profile->getItem(array('user_id' => $item->user_id));
				$item->rating        = $this->helper->rating->getSellerRating($item->user_id);
				$item->product_count = $show ? $this->helper->seller->getSellerProductCount($item->user_id) : null;
			}
		}

		return $items;
	}
}
