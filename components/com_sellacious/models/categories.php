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

defined('_JEXEC') or die;

/**
 * Methods supporting a list of PRODUCT Categories.
 */
class SellaciousModelCategories extends SellaciousModelList
{
	/**
	 * Constructor.
	 *
	 * @param  array  $config  An optional associative array of configuration settings.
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
			);
		}

		parent::__construct($config);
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
	 * @since   1.2.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		$config = ConfigHelper::getInstance('com_sellacious');

		$blockLayout = $config->get('category-block-layout', 'default');

		$this->state->set('list.layout', $blockLayout);

		if ($blockLayout === 'default')
		{
			$this->setState('list.start', 0);
			$this->setState('list.limit', 0);
			$this->setState('categories.max_level', 4);
		}
		else
		{
			$this->state->set('show_cat', $config->get('show_category_child_count', 1));
			$this->state->set('show_product_count', $config->get('show_category_product_count', 1));
			$this->state->set('show_description', $config->get('show_category_description', 1));
			$this->state->set('category_remove_hotlink', $config->get('category_remove_hotlink', 'no'));

			$this->setState('categories.max_level', 1);
		}
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.2.0
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select('a.*')
			  ->from($db->qn('#__sellacious_categories', 'a'))
			  ->where('a.level > 0')
			  ->where('a.state = 1')
			  ->select('COUNT(DISTINCT c2.id) AS level')
			  ->select('COUNT(DISTINCT c3.id) as total_children')
			  ->join('LEFT OUTER', $db->qn('#__sellacious_categories', 'c2') . ' ON a.lft > c2.lft AND a.rgt < c2.rgt')
			  ->join('LEFT OUTER', $db->qn('#__sellacious_categories', 'c3') . ' ON a.lft < c3.lft AND a.rgt > c3.rgt');

		$query->group('a.id, a.lft, a.rgt, a.parent_id, a.title');

		$config  = ConfigHelper::getInstance('com_sellacious');
		$allowed = $config->get('allowed_product_type');

		if ($allowed == 'electronic' || $allowed == 'physical')
		{
			$query->where('a.type = ' . $db->q('product/' . $allowed));
		}
		else
		{
			$query->where('a.type LIKE ' . $db->q('product%', false));
		}

		$query->where('a.level <= ' . (int) $this->getState('categories.max_level', 4));

		$ordering = $this->getState('list.fullordering', 'a.lft ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}

	/**
	 * Method to get an array of data items.
	 *
	 * @return  mixed  An array of data items on success, false on failure.
	 *
	 * @since   2.4.0
	 */
	public function getItems()
	{
		// Get a storage key.
		$state = $this->getState();
		$store = serialize($state->getProperties());

		// Try to load the data from internal storage.
		if (isset($this->cache[$store]))
		{
			return $this->cache[$store];
		}

		try
		{
			$key     = md5($store);
			$caching = JFactory::getConfig()->get('caching') >= 1;
			$jCache  = JCache::getInstance('output', array('caching' => true));

			if ($caching)
			{
				$items = $jCache->get($key, 'categories_cache');

				if ($items)
				{
					return $this->cache[$store] = $items;
				}
			}

			// Load the list items and add the items to the internal cache.
			$items = $this->_getList($this->_getListQuery(), $this->getStart(), $this->getState('list.limit'));

			if ($caching)
			{
				$jCache->store($items, $key, 'categories_cache');
			}

			$this->cache[$store] = $items;
		}
		catch (\RuntimeException $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		return $this->cache[$store];
	}

	/**
	 * Pre-process loaded list before returning if needed
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.3.0
	 */
	protected function processList($items)
	{
		if (is_array($items))
		{
			$res           = array();
			$config        = ConfigHelper::getInstance('com_sellacious');
			$hideEmptyCats = $config->get('hide_empty_categories', 0);

			foreach ($items as $item)
			{
				$this->helper->translation->translateRecord($item, 'sellacious_categories');

				/**
				 * Below lines are commented as their usage is currently not known, but it's affecting the page speed
				 *
				 * $children = $this->helper->category->getChildren($item->id, false, array('a.state = 1'));
				 *
				 * $item->subcat_count  = $this->getState('show_cat') ? count($children) : null;
				 * $item->product_count = $this->getState('show_product_count') ? $this->getCountItems($item->id, false) : null;
				 */

				if (!$hideEmptyCats || $item->item_count > 0)
				{
					$res[] = $item;
				}
			}

			return $res;
		}

		return $items;
	}

	/**
	 * Get total number of directly associated items/references within a selected category, optionally including
	 *
	 * @param   int   $category_id  Category being queried
	 * @param   bool  $inherited    Whether to include child categories items in computing count
	 *
	 * @return  int
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function getCountItems($category_id, $inherited = true)
	{
		$items = $inherited ? $this->helper->category->getChildren($category_id, true) : array($category_id);

		if (count($items) == 0)
		{
			return 0;
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$seller_uid      = $this->state->get('stores.id', '');
		$manufacturerId = $this->state->get('manufacturers.id', '');

		$query->select('COUNT(DISTINCT pc.product_id)')
			->from('#__sellacious_product_categories pc')
			->where('pc.category_id IN (' . implode(', ', $db->quote($items)) . ')')
			->join('inner', '#__sellacious_categories c ON c.id = pc.category_id')
			->join('inner', '#__sellacious_products p ON p.id = pc.product_id AND p.state = 1');

		if ($seller_uid)
		{
			$query->join('inner', '#__sellacious_product_sellers psx ON psx.product_id = pc.product_id AND psx.state = 1');
			$query->where('psx.seller_uid = ' . (int) $seller_uid);
		}

		if ($manufacturerId)
		{
			$query->where('p.manufacturer_id = ' .  $db->quote($manufacturerId));
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->getInt('multi_variant') === 2)
		{
			$query->clear('select')
				->select('COUNT(DISTINCT pc.product_id) + COUNT(DISTINCT v.id)')
				->join('left', '#__sellacious_variants v ON v.product_id = pc.product_id AND v.state = 1');
		}

		return $db->setQuery($query)->loadResult();
	}
}
