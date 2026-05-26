<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of manufacturers
 *
 * @since   2.4.0
 */
class SellaciousModelManufacturers extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JController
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
				'id', 'a.id',
				'title', 'a.title',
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
	 * @return  JForm|bool  The JForm object or false on error
	 *
	 * @since   2.4.0
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form = parent::getFilterForm($data, $loadData);

		if ($form)
		{
			$canDo = AccessHelper::getAllowed('com_sellacious');
			$uid   = (int) $this->getState('manufacturer.alias_uid');

			if (!$canDo->get('manufacturer.alias'))
			{
				$form->removeField('seller_uid', 'list');
			}

			if (!$uid)
			{
				$form->removeField('is_selling', 'filter');
				$form->removeField('is_authorised', 'filter');
			}
		}

		return $form;
	}

	/**
	 * Method to auto-populate the model state.
	 *
	 * This method should only be called once per instantiation and is designed
	 * to be called on the first call to the getState() method unless the model
	 * configuration flag to ignore the request is set.
	 *
	 * Note. Calling getState in this method will result in recursion.
	 *
	 * @param   string  $ordering   An optional ordering field.
	 * @param   string  $direction  An optional direction (asc|desc).
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($canDo->get('manufacturer.alias'))
		{
			$uid = $this->state->get('list.seller_uid', 0);
		}
		else
		{
			$uid = JFactory::getUser()->id;
		}

		$seller = $this->helper->seller->loadObject(array('list.select' => 'a.title, a.store_name', 'id' => $uid));

		if ($seller)
		{
			$name = ($seller->title ?: $seller->store_name);
		}
		else
		{
			$name = $this->helper->user->loadResult(array('list.select' => 'a.name', 'id' => $uid));
		}

		$this->state->set('manufacturer.alias_uid', $uid);
		$this->state->set('manufacturer.alias_user', $name);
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
		$db    = $this->getDbo();
		$query = $db->getQuery(true);
		$uid   = (int) $this->getState('manufacturer.alias_uid');

		$query->select($this->getState('list.select', 'a.*'))
			->from($db->qn('#__sellacious_manufacturers', 'a'));

		$search = $this->getState('filter.search');

		if (trim($search) !== '')
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.user_id = ' . (int) substr($search, 3));
			}
			else
			{
				$query->where('a.title LIKE ' . $db->q('%' . $db->escape($search, true) . '%', false));
			}
		}

		if ($uid)
		{
			$query->select('ms.is_selling, ms.is_authorised')
				->join('left', $db->qn('#__sellacious_manufacturer_sellers', 'ms') . ' ON ms.manufacturer_id = a.user_id AND ms.seller_uid = ' . $uid);

			$selling    = $this->getState('filter.is_selling');
			$authorised = $this->getState('filter.is_authorised');

			if (is_numeric($selling))
			{
				$query->where('ms.is_selling = ' . (int) $selling);
			}

			if (is_numeric($authorised))
			{
				$query->where('ms.is_authorised = ' . (int) $authorised);
			}
		}

		// Only active manufacturers
		$query->where('a.state = 1');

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
	 * @param   stdClass[]  $items  The items loaded from the database using the list query
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	protected function processList($items)
	{
		$items = parent::processList($items);
		$uid   = (int) $this->getState('manufacturer.alias_uid');

		foreach ($items as $item)
		{
			try
			{
				$item->names = $this->helper->manufacturer->getNames($item->user_id, $uid);
			}
			catch (Exception $e)
			{
				$this->app->enqueueMessage($e->getMessage(), 'warning');

				$item->names = array();
			}
		}

		return $items;
	}
}
