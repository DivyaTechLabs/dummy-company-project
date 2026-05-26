<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\CustomField\Category;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use Sellacious\CustomField\AbstractCustomFieldCollection;
use Sellacious\CustomField\CustomField;
use Sellacious\CustomField\CustomFieldFactory;

/**
 * Sellacious class to fetch list of custom fields for a set of categories, based on different conditions
 *
 * @since   2.4.0
 */
class CategoryCustomFieldCollection extends AbstractCustomFieldCollection
{
	/**
	 * List containing groups of category ids
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $category_groups = array();

	/**
	 * Fields will be loaded under these scopes
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $scopes = array();

	/**
	 * Whether to exclude global fields or if include then mention the context
	 *
	 * @var   bool|string
	 *
	 * @since   2.4.0
	 */
	protected $global = false;

	/**
	 * Whether to include fieldgroups as well
	 *
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected $grouped = false;

	/**
	 * Whether to retrieve only published fields or not
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $activeOnly = true;

	/**
	 * Selected field types like 'number', 'text'
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $types = array();

	/**
	 * @param   int[]  $categoryIds
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($categoryIds = array())
	{
		parent::__construct();

		$this->setCategories($categoryIds);
	}

	/**
	 * Get fields which are filterable in category
	 *
	 * @return   CategoryCustomField[]
	 *
	 * @since   2.4.0
	 */
	public function getFilterable()
	{
		$fields = array();

		/** @var CategoryCustomField $item */
		foreach ($this->getList() as $key => $item)
		{
			if ($item->isFilterable())
			{
				$fields[$key] = $item;
			}
		}

		return $fields;
	}

	/**
	 * Set categories as groups for the current object, sorted to their ordering
	 *
	 * @param   int[]  $category_ids
	 *
	 * @return  CategoryCustomFieldCollection
	 *
	 * @since   2.4.0
	 */
	public function setCategories($category_ids)
	{
		if (!$category_ids)
		{
			return $this;
		}

		// Set the categories according to their ordering
		$this->orderCategories($category_ids);

		// Include parent categories by default, we'll add an argument later in future if needed
		foreach ($category_ids as $categoryId)
		{
			$children = $this->helper->category->getParents($categoryId, true);
			$this->orderCategories($children);

			$this->category_groups[] = $children;
		}

		$this->reset();

		return $this;
	}

	/**
	 * Whether to include/exclude global fields with this collection
	 *
	 * @param   bool|string  $global  false for excluding
	 *                                Name of the global fields context, for including
	 *
	 * @return  CategoryCustomFieldCollection
	 *
	 * @since   2.4.0
	 */
	public function includeGlobal($global)
	{
		$this->global = $global;
		$this->reset();

		return $this;
	}

	/**
	 * Set whether to include fieldgroups of fields or not
	 *
	 * @param   bool  $grouped
	 *
	 * @return  CategoryCustomFieldCollection
	 *
	 * @since   2.4.0
	 */
	public function setGrouped($grouped)
	{
		$this->grouped = $grouped;
		$this->reset();

		return $this;
	}

	/**
	 * Set types of fields (like number, text, etc.) to be loaded
	 *
	 * @param   string[]  $types
	 *
	 * @return  CategoryCustomFieldCollection
	 *
	 * @since   2.4.0
	 */
	public function setTypes($types)
	{
		$this->types = $types;
		$this->reset();

		return $this;
	}

	/**
	 * Set type of field scopes (core/variant)
	 *
	 * @param   string[]  $scopes
	 *
	 * @return  CategoryCustomFieldCollection
	 *
	 * @since   2.4.0
	 */
	public function setScopes($scopes)
	{
		$this->scopes = $scopes;
		$this->reset();

		return $this;
	}

	/**
	 * @param   bool  $activeOnly
	 *
	 * @return  self
	 *
	 * @since   2.4.0
	 */
	public function setActiveOnly($activeOnly)
	{
		$this->activeOnly = $activeOnly;
		$this->reset();

		return $this;
	}

	/**
	 * Load list of custom fields using different conditions
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadList()
	{
		foreach ($this->category_groups as $categoryIds)
		{
			$this->loadFromCategories($categoryIds);
		}

		// Put global fields at the top of this list
		if ($this->global && !is_bool($this->global))
		{
			$globalFields = CustomFieldFactory::getGlobalFields($this->global, $this->activeOnly);
			$this->items  = $globalFields + $this->items;
		}

		// Include fieldgroups of the fields and relatively above in the list
		if ($this->grouped)
		{
			$items = array();

			foreach ($this->items as $field_id => $item)
			{
				if ($item->parent_id > 1)
				{
					$items[$item->parent_id] = new CustomField($item->parent_id);
				}

				$items[$field_id] = $item;
			}

			$this->items = $items;
		}
	}

	/**
	 * Append fields from categories
	 *
	 * @param   integer[]  $categoryIds  Category ids
	 *
	 * @return  void
	 *
	 * @since  2.4.0
	 */
	protected function loadFromCategories($categoryIds)
	{
		$items = array();

		foreach ($categoryIds as $categoryId)
		{
			$cf     = new CategoryCustomField($categoryId);
			$fields = $cf->getAll($this->activeOnly);

			foreach ($fields as $field)
			{
				// If a field exists in top category group, then we don't replace it for lower groups
				$isExists     = isset($this->items[$field->field_id]);
				$notInScope   = $this->scopes && !in_array($field->scope, $this->scopes);
				$typeNotFound = $this->types && !in_array($field->type, $this->types);

				if ($isExists || $notInScope || $typeNotFound)
				{
					continue;
				}

				$items[$field->field_id] = $field;
			}
		}

		if ($items)
		{
			$this->items = $this->items + $items;
		}
	}

	/**
	 * Sort categories by their ordering
	 *
	 * @param   int[]  $categoryIds
	 *
	 * @since   2.4.0
	 */
	protected function orderCategories(&$categoryIds)
	{
		$filter      = array(
			'id'          => $categoryIds,
			'list.select' => 'a.id',
			'list.order'  => 'a.lft ASC'
		);
		$categoryIds = $this->helper->category->loadColumn($filter);
	}
}
