<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Marketplace\CrossReference;

// no direct access.
defined('_JEXEC') or die;

use JFactory;
use stdClass;

/**
 * Sellacious related product group class
 *
 * @since   2.4.0
 */
class RelatedGroup
{
	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $id = 0;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $title = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $alias = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $description = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $label_as_related = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $label_for_related = '';

	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $seller_uid = 0;

	/**
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected $is_active = false;

	/**
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected $is_collection = false;

	/**
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected $protected = false;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $created = '';

	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $created_by = 0;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $modified = '';

	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $modified_by = 0;

	/**
	 * Stores instances of groups
	 *
	 * @var   RelatedGroup[]
	 *
	 * @since   2.4.0
	 */
	protected static $instances = array();

	/**
	 * Constructor
	 *
	 * @param   int  $id  Group identifier
	 *
	 * @since   2.4.0
	 */
	public function __construct($id = null)
	{
		if ($id)
		{
			$this->load($id);
		}
	}

	/**
	 * Returns the RelatedGroup object, only creating it if it doesn't already exist
	 *
	 * @param   int  $id  Id of the group
	 *
	 * @return  RelatedGroup
	 *
	 * @since   2.4.0
	 */
	public static function getInstance($id = null)
	{
		$id = (int) $id;

		if (empty(self::$instances[$id]))
		{
			self::$instances[$id] = new RelatedGroup($id);
		}

		return self::$instances[$id];
	}

	/**
	 * Load Group attributes
	 *
	 * @param   int  $id  Id of the group
	 *
	 * @since   2.4.0
	 */
	protected function load($id)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_relatedproduct_groups', 'a'))
			->where('a.id = ' . (int) $id);

		$group = $db->setQuery($query)->loadObject();

		if ($group)
		{
			$this->__set('id', $group->id);
			$this->__set('title', $group->title);
			$this->__set('alias', $group->alias);
			$this->__set('description', $group->description);
			$this->__set('label_as_related', $group->label_as_related);
			$this->__set('label_for_related', $group->label_for_related);
			$this->__set('seller_uid', $group->seller_uid);
			$this->__set('is_active', $group->state == 1);
			$this->__set('is_collection', $group->is_collection == 1);
			$this->__set('protected', $group->protected == 1);
			$this->__set('created', $group->created);
			$this->__set('created_by', $group->created_by);
			$this->__set('modified', $group->modified);
			$this->__set('modified_by', $group->modified_by);
		}
	}

	/**
	 * Fetch parent products for a product under this group
	 *
	 * @param   int   $productId  Id of the child product
	 * @param   bool  $id_only    Whether to only retrieve product ids
	 *
	 * @return  int[]|stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function getParentsOf($productId, $id_only = true)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('a.parent_product_id')
			->from($db->qn('#__sellacious_relatedproducts_xref', 'a'))
			->where('a.group_id = ' . $this->id)
			->where('a.child_product_id = ' . (int) $productId)
			->where('a.parent_product_id > 0')
			->group('a.parent_product_id');

		if ($id_only)
		{
			$results = $db->setQuery($query)->loadColumn();

			return array_filter($results);
		}
		else
		{
			$query->select('p.*, GROUP_CONCAT(c.title ORDER BY c.lft SEPARATOR \', \') AS category_title')
				->join('inner', $db->qn('#__sellacious_products', 'p') . ' ON p.id = a.parent_product_id')
				->join('inner', $db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = a.parent_product_id')
				->join('inner', $db->qn('#__sellacious_categories', 'c') . ' ON c.id = pc.category_id');

			return $db->setQuery($query)->loadObjectList();
		}
	}

	/**
	 * Fetch children for a product under this group
	 *
	 * @param   int   $productId  Id of the parent product
	 * @param   bool  $strict     For collection, if the product isn't part of it, then return empty
	 *
	 * @return   int[]
	 *
	 * @since   2.4.0
	 */
	public function getChildrenOf($productId, $strict = true)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('DISTINCT a.child_product_id')
			->from($db->qn('#__sellacious_relatedproducts_xref', 'a'))
			->where('a.group_id = ' . $this->id);

		// In case of collection, get all children excluding the product as the child
		if ($this->is_collection)
		{
			// Get all children first
			$query->where('a.parent_product_id = 0');
			$children = $db->setQuery($query)->loadColumn();

			// If the product is part of the collection, then return empty
			if ($strict && !in_array($productId, $children))
			{
				$children = array();
			}
			elseif (($found = array_search($productId, $children)) !== false)
			{
				// Exclude the product from the collection
				unset($children[$found]);
			}
		}
		else
		{
			$query->where('a.parent_product_id = ' . (int) $productId);
			$children = $db->setQuery($query)->loadColumn();
		}

		return array_filter($children);
	}

	/**
	 * Whether this group is assigned for any product
	 *
	 * @return   bool
	 *
	 * @since   2.4.0
	 */
	public function isAssigned()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('COUNT(*) as total_assignations')
			->from($db->qn('#__sellacious_relatedproducts_xref', 'a'))
			->where('a.group_id = ' . $this->id)
			->where($this->is_collection ? 'a.parent_product_id = 0' : 'a.parent_product_id > 0')
			->where('a.child_product_id > 0');

		$db->setQuery($query);

		return (int) $db->loadResult() > 0;
	}

	/**
	 * Magic method to read properties
	 *
	 * @param   string  $name
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function __get($name)
	{
		return property_exists($this, $name) ? $this->$name : null;
	}

	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @since   2.4.0
	 */
	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'id':
			case 'seller_uid':
			case 'created_by':
			case 'modified_by':
				$this->$name = (int) $value;
				break;
			case 'title':
			case 'alias':
			case 'description':
			case 'label_as_related':
			case 'label_for_related':
			case 'created':
			case 'modified':
				$this->$name = $value;
				break;
			case 'is_active':
			case 'is_collection':
			case 'protected':
				$this->$name = (bool) $value;
				break;
			case 'state':
				$this->is_active = (int) $value == 1;
				break;
			default:
				// Do not set
				break;
		}
	}
}
