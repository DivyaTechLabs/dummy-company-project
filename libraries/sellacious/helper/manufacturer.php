<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;

defined('_JEXEC') or die;

/**
 * Sellacious helper.
 *
 * @since  3.0
 */
class SellaciousHelperManufacturer extends SellaciousHelperBase
{
	/**
	 * Get the manufacturer category for the given user
	 *
	 * @param   int   $userId
	 * @param   bool  $useDefault
	 * @param   bool  $full
	 *
	 * @return  int|stdClass
	 *
	 * @since   1.5.1
	 */
	public function getCategory($userId, $useDefault = false, $full = false)
	{
		$filter   = array(
			'list.select' => 'c.*',
			'list.join'   => array(array('inner', '#__sellacious_categories AS c ON c.id = a.category_id')),
			'user_id'     => $userId,
		);
		$category = $this->loadObject($filter);

		if (!$category && $useDefault)
		{
			$category = $this->helper->category->getDefault('manufacturer');
		}

		return $category ? ($full ? $category : $category->id) : null;
	}

	/**
	 * Get the categories which are visible for a particular manufacturer
	 * It will return categories based on setting of "Hide empty categories"
	 *
	 * @param   int  $userId
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.5.1
	 */
	public function getVisibleMfrCategories($userId)
	{
		// Firstly, load all products for the manufacturer
		$loader = new ProductsCacheReader;

		$loader->filterValue('manufacturer_id', $userId);
		$loader->addSelect(new SelectField('DISTINCT category_id_ext'));

		try
		{
			$products = $loader->getIterator();
		}
		catch (Exception $e)
		{
			return [];
		}

		$config        = ConfigHelper::getInstance('com_sellacious');
		$hideEmptyCats = $config->get('hide_empty_categories', 0);
		$categories    = [];

		// Extract all categories
		foreach ($products as $product)
		{
			$categoryIds  = json_decode($product->category_id_ext, true);
			$categories[] = $categoryIds;
		}

		// Make sure we have unique categories
		$categories = array_unique(array_reduce($categories, 'array_merge', []));
		$filtered   = [];

		// Filter out any categories having no products with this manufacturer, if required
		foreach ($categories as $categoryId)
		{
			$categoryLoader = new ProductsCacheReader;

			$categoryLoader->filterValue('manufacturer_id', $userId);
			$categoryLoader->setFrom('products_' . $categoryId);

			try
			{
				$productCount = $categoryLoader->getTotal();

				if (!$hideEmptyCats || $productCount > 0)
				{
					$filtered[$categoryId] = $productCount;
				}
			}
			catch (Exception $e)
			{
				continue;
			}
		}

		if (!$filtered)
		{
			return [];
		}

		// Get all details
		$query = $this->db->getQuery(true)
			->select('a.id, a.parent_id, a.level, a.title')
			->from($this->db->qn('#__sellacious_categories', 'a'))
			->where('a.id IN (' . implode(',', array_keys($filtered)) . ')')
			->where('a.state = 1')
			->order('a.lft ASC');

		$categoryList = $this->db->setQuery($query)->loadObjectList();

		foreach ($categoryList as $category)
		{
			$category->item_count = $filtered[$category->id];
		}

		return $categoryList;
	}

	/**
	 * Get the categories' list for a particular manufacturer
	 *
	 * @param   int   $userId
	 * @param   bool  $idOnly
	 *
	 * @return  stdClass[]|int[]
	 *
	 * @since   2.4.0
	 */
	public function getProductCategories($userId, $idOnly = false)
	{
		static $cache;

		$cKey = sprintf("%d:%d", $userId, (int) $idOnly);

		if (isset($cache[$cKey]))
		{
			return $cache[$cKey];
		}

		$caching = JFactory::getConfig()->get('caching') >= 1;

		if ($caching)
		{
			$jCache = JCache::getInstance('output', array('caching' => true));
			$items  = $jCache->get($cKey, 'mfg_product_categories');

			if ($items)
			{
				return $cache[$cKey] = $items;
			}
		}

		$query = $this->db->getQuery(true);
		$query->select('a.*')
			->from($this->db->qn('#__sellacious_categories', 'a'))
			->where('a.level > 0')
			->where('a.state = 1')
			->where('a.type LIKE ' . $this->db->q('product%', false))
			->select('COUNT(DISTINCT c2.id) AS level')
			->join('LEFT OUTER', $this->db->qn('#__sellacious_categories', 'c2') . ' ON a.lft > c2.lft AND a.rgt < c2.rgt');

		$query->join('left', $this->db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.category_id = a.id');
		$query->join('left', $this->db->qn('#__sellacious_products', 'p') . ' ON p.id = pc.product_id AND p.state = 1');

		$query->where('p.manufacturer_id =' .  (int) $userId);

		$query->group('a.id, a.lft, a.rgt, a.parent_id, a.title');

		$config  = ConfigHelper::getInstance('com_sellacious');
		$allowed = $config->get('allowed_product_type');

		if ($allowed == 'electronic' || $allowed == 'physical')
		{
			$query->where('a.type = ' . $this->db->q('product/' . $allowed));
		}
		else
		{
			$query->where('a.type LIKE ' . $this->db->q('product%', false));
		}

		if ($idOnly)
		{
			$query->clear('select')->select('a.id');

			$cache[$cKey] = $this->db->setQuery($query)->loadColumn();
		}
		else
		{
			$cache[$cKey] = $this->db->setQuery($query)->loadObjectList();
		}

		return $cache[$cKey];
	}

	/**
	 * Check whether the given user is an (active, optionally) seller or not
	 *
	 * @param   int   $user_id  User Id to query, default current user
	 * @param   bool  $active   Check enabled state
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function is($user_id = null, $active = true)
	{
		$me     = JFactory::getUser($user_id);
		$filter = array('list.select' => 'a.category_id', 'user_id' => $me->id);

		if ($active)
		{
			$filter['state'] = 1;
		}

		return $this->loadResult($filter);
	}

	/**
	 * Method to get a list of custom names for manufacturer
	 *
	 * @param   int  $mfrUid  User id of the manufacturer
	 * @param   int  $userId  Who will be using this alias, null or 0 means anybody can use
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getNames($mfrUid, $userId = null)
	{
		$query = $this->db->getQuery(true);

		$query->select('name')
			->from('#__sellacious_manufacturer_names')
			->where('manufacturer_id = ' . (int) $mfrUid)
			->where('user_id = ' . (int) $userId);

		$names = $this->db->setQuery($query)->loadColumn();

		return $names ?: array();
	}

	/**
	 * Method to set  a list of custom names for manufacturer
	 *
	 * @param   int       $mfrUid  User id of the manufacturer
	 * @param   string[]  $names   The alias names
	 * @param   int       $userId  Who will be using this alias, null or 0 means anybody can use
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setNames($mfrUid, array $names, $userId = null)
	{
		$current = $this->getNames($mfrUid);

		$remove = array_diff($current, $names);
		$addNew = array_diff($names, $current);

		$this->removeNames($mfrUid, $remove, $userId);
		$this->addNames($mfrUid, $addNew, $userId);
	}

	/**
	 * Method to add a list of custom names for manufacturer
	 *
	 * @param   int       $mfrUid  User id of the manufacturer
	 * @param   string[]  $names   The alias names
	 * @param   int       $userId  Who will be using this alias, null or 0 means anybody can use
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function addNames($mfrUid, $names, $userId = null)
	{
		$names = (array) $names;

		if (count($names) === 0 || !$mfrUid)
		{
			return;
		}

		$query = $this->db->getQuery(true);

		$query->insert('#__sellacious_manufacturer_names')
			->columns(array('manufacturer_id', 'user_id', 'name'));

		foreach ($names as $name)
		{
			$query->values(implode(', ', array((int) $mfrUid, (int) $userId, $this->db->q($name))));
		}

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to remove a list of custom names for manufacturer
	 *
	 * @param   int       $mfrUid  User id of the manufacturer
	 * @param   string[]  $names   The alias names
	 * @param   int       $userId  Who will be using this alias, null or 0 means anybody can use
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function removeNames($mfrUid, array $names, $userId = null)
	{
		$names = (array) $names;

		if (count($names) === 0)
		{
			return;
		}

		$query = $this->db->getQuery(true);

		$query->delete('#__sellacious_manufacturer_names')
			->where('manufacturer_id = ' . (int) $mfrUid)
			->where('user_id = ' . (int) $userId)
			->where($this->db->qn('name') . ' IN (' . implode(', ', $this->db->q($names)) . ')');

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to find a manufacturer by a name variation
	 * NOTE: Site-wide and user specific both variations are checked
	 *
	 * @param   string  $name    The alias name
	 * @param   int     $userId  Who will be using this alias, null or 0 means anybody can use
	 * @param   bool    $active  Whether only active manufacturers to  retrieve
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getByAlternateName($name, $userId, $active = true)
	{
		$query = $this->db->getQuery(true);

		$query->select('a.manufacturer_id')
			->from($this->db->qn('#__sellacious_manufacturer_names', 'a'))
			->where('a.user_id IN (0, ' . (int) $userId . ')')
			->where('a.name = ' . $this->db->q($name));

		$query->select('m.id')
			->join('inner', $this->db->qn('#__sellacious_manufacturers', 'm') . ' ON a.manufacturer_id = m.user_id');

		if ($active)
		{
			$query->join('inner', $this->db->qn('#__users', 'u') . ' ON a.manufacturer_id = u.id');

			$query->where('m.state = 1');
			$query->where('u.block = 0');
		}
		else
		{
			$query->order('m.state DESC');
		}

		return $this->db->setQuery($query)->loadObject();
	}

	/**
	 * Method to find a manufacturer by original (primary) name
	 *
	 * @param   string  $name    The manufacturer company name
	 * @param   bool    $active  Whether only active manufacturers to  retrieve
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getByName($name, $active = true)
	{
		$query = $this->db->getQuery(true);

		$query->select('m.id, m.user_id AS manufacturer_id')
			->from($this->db->qn('#__sellacious_manufacturers', 'm'))
			->where('m.title = ' . $this->db->q($name));

		if ($active)
		{
			$query->join('inner', $this->db->qn('#__users', 'u') . ' ON m.user_id = u.id');

			$query->where('m.state = 1');
			$query->where('u.block = 0');
		}
		else
		{
			$query->order('m.state DESC');
		}

		return $this->db->setQuery($query)->loadObject();
	}

	/**
	 * Method to find a manufacturer link for a seller
	 *
	 * @param   int  $mfrUid
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.6.1
	 */
	public function getSellerLink(int $mfrUid, int $sellerUid)
	{
		$query = $this->db->getQuery(true);

		$query->select('a.*')
			->from($this->db->qn('#__sellacious_manufacturer_sellers', 'a'))
			->where('a.manufacturer_id = ' . $mfrUid)
			->where('a.seller_uid = ' . $sellerUid);

		return $this->db->setQuery($query)->loadObject();
	}

	/**
	 * Method to set a manufacturer link for a seller as active
	 *
	 * @param   int    $mfrUid
	 * @param   int    $sellerUid
	 * @param   ?bool  $state
	 * @param   ?bool  $authorised
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.6.1
	 */
	public function setState(int $mfrUid, int $sellerUid, ?bool $state = null, ?bool $authorised = null)
	{
		$record = (object) ['manufacturer_id' => $mfrUid, 'seller_uid' => $sellerUid];

		if (is_bool($state))
		{
			$record->is_selling = $state;
		}

		if (is_bool($authorised))
		{
			$record->is_authorised = $authorised;
		}

		if ($this->getSellerLink($mfrUid, $sellerUid))
		{
			$this->db->updateObject('#__sellacious_manufacturer_sellers', $record, ['manufacturer_id', 'seller_uid']);
		}
		else
		{
			$this->db->insertObject('#__sellacious_manufacturer_sellers', $record);
		}
	}
}
