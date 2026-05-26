<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\CustomField;

// No direct access
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use Sellacious\CustomField\Category\CategoryCustomFieldCollection;

/**
 * Sellacious class to fetch a complete list of custom fields
 *
 * @since   2.4.0
 */
class CustomFieldCollection extends AbstractCustomFieldCollection
{
	/**
	 * Field contexts to filter the fields by
	 *
	 * @var  array
	 *
	 * @since   2.4.0
	 */
	protected $contexts = [];

	/**
	 * Whether to include global fields or not
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $includeGlobal = false;

	/**
	 * Whether to retrieve only published fields or not
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $activeOnly = true;

	/**
	 * Ids of categories to filter the fields by
	 *
	 * @var  integer[]
	 *
	 * @since   2.4.0
	 */
	protected $categoryIds = [];

	/**
	 * @param   string[]  $contexts  Field contexts
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($contexts = null)
	{
		parent::__construct();

		if ($contexts)
		{
			$this->setContexts($contexts);
		}
	}

	/**
	 * Whether to include/exclude global fields with this collection
	 *
	 * @param   bool|string  $global  false for excluding
	 *                                Name of the global fields context, for including (eg. 'product')
	 *
	 * @return  self
	 *
	 * @since   2.4.0
	 */
	public function includeGlobal($global)
	{
		$this->includeGlobal = $global;
		$this->reset();

		return $this;
	}

	/**
	 * Get fields which are filterable
	 *
	 * @return   CustomField[]
	 *
	 * @since   2.4.0
	 */
	public function getFilterable()
	{
		$fields = array();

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
	 * @param   integer[]  $categoryIds  Ids of categories
	 *
	 * @return  self
	 *
	 * @since   2.4.0
	 */
	public function setCategoryIds(array $categoryIds)
	{
		$this->categoryIds = $categoryIds;
		$this->reset();

		return $this;
	}

	/**
	 * @param   string[]  $contexts  Field contexts
	 *
	 * @return  self
	 *
	 * @since   2.4.0
	 */
	public function setContexts(array $contexts)
	{
		$this->contexts = $contexts;
		$this->reset();

		return $this;
	}

	/**
	 * @param   bool  $activeOnly  Flag to filter out unpublished fields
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
	 * Load list of custom fields
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadList()
	{
		$this->loadAll();

		if ($this->categoryIds)
		{
			$list = new CategoryCustomFieldCollection($this->categoryIds);
			$list->setActiveOnly($this->activeOnly);

			foreach ($list->getList() as $item)
			{
				$this->items[$item->field_id] = $item;
			}
		}
	}

	/**
	 * Load all custom fields based on different conditions
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadAll()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('f.*, f.id as field_id, p.title as group_title')
			->from($db->qn('#__sellacious_fields', 'f'))
			->join('left', $db->qn('#__sellacious_fields', 'p') . ' ON p.id = f.parent_id AND p.id > 1')
			->where('f.level > 0');

		if ($this->activeOnly)
		{
			$query->where('f.state = 1');
		}

		if ($this->contexts)
		{
			$query->where(sprintf('f.context IN (%s)', implode(',', $db->q($this->contexts))));
		}

		if (!$this->includeGlobal)
		{
			$query->where('f.global = 0');
		}

		$db->setQuery($query);

		$results = $db->loadAssocList('field_id');

		foreach ($results as $key => $result)
		{
			$item = new CustomField;
			$item->bind($result);

			$this->items[$key] = $item;
		}
	}
}
