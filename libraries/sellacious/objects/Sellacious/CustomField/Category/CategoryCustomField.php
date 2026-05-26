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
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use JText;
use Sellacious\CustomField\CustomField;
use SellaciousHelper;
use stdClass;

/**
 * Sellacious class containing category field information
 *
 * @since   2.4.0
 */
class CategoryCustomField extends CustomField
{
	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $scope = 'variant';

	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $category_id = 0;

	/**
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $ordering = 1;

	/**
	 * Title of this field under the category
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $title_in_category = null;

	/**
	 * Whether this field is set as required or not under the category
	 * If null, then value will be taken from the parent class
	 *
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected $required_in_category = null;

	/**
	 * Whether this field is set as filterable or not under the category
	 * If null, then value will be taken from the parent class
	 *
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected $filterable_in_category = null;

	/**
	 * Field attributes
	 *
	 * @var   Registry
	 *
	 * @since   2.4.1
	 */
	public $params_in_category = null;

	/**
	 * Whether this field is set as sortable or not under the category
	 * If null, then value will be taken from the parent class
	 *
	 * @var   bool
	 *
	 * @since   2.4.1
	 */
	protected $sortable_in_category = null;

	/**
	 * @param   int  $category_id
	 * @param   int  $field_id
	 *
	 * @since   2.4.0
	 */
	public function __construct($category_id = null, $field_id = null)
	{
		parent::__construct($field_id);

		$this->__set('category_id', $category_id);

		if ($category_id && $field_id)
		{
			$this->loadRecord($category_id, $field_id);
		}
	}

	/**
	 * Get all fields (core + variant) under the category
	 *
	 * @param   boolean  $activeOnly  Whether to retrieve only published fields or not
	 *
	 * @return  CategoryCustomField[]
	 *
	 * @since   2.4.0
	 */
	public function getAll($activeOnly = true)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('cf.*, f.*, cf.title as title_in_category, cf.filterable as filterable_in_category, p.title as group_title, cf.params as params_in_category, cf.sortable as sortable_in_category')
			->select('IF(cf.required = ' . $db->q('true') . ', 1, IF(cf.required = ' . $db->q('false') . ', 0, cf.required)) as required_in_category')
			->from($db->qn('#__sellacious_category_fields', 'cf'))
			->join('inner', $db->qn('#__sellacious_fields', 'f') . ' ON f.id = cf.field_id')
			->join('left', $db->qn('#__sellacious_fields', 'p') . ' ON p.id = f.parent_id AND p.id > 1')
			->where('cf.category_id = ' . $this->category_id)
			->where('f.level > 0')
			->where('f.global = 0')
			->order('cf.ordering ASC');

		if ($activeOnly)
		{
			$query->where('f.state = 1');
		}

		$db->setQuery($query);

		$records = $db->loadObjectList('field_id');

		$res = array();

		foreach ($records as $key => $record)
		{
			$field = new static;

			$field->bindRaw($record);

			$res[$key] = $field;
		}

		return $res;
	}

	/**
	 * Get total number of categories to which the field is assigned to
	 *
	 * @return  integer
	 *
	 * @since   2.5.1
	 */
	public function getTotalCategories(): int
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('COUNT(cf.category_id) as total_categories')
			->from($db->qn('#__sellacious_category_fields', 'cf'))
			->join('left', $db->qn('#__sellacious_categories', 'c2') . ' ON c2.id = cf.category_id')
			->where('cf.field_id = ' . $this->field_id);

		return $db->setQuery($query)->loadResult();
	}

	/**
	 * Get list of categories to which the field is assigned to
	 *
	 * @param   boolean    $includeParents  Whether to include parent categories as well
	 * @param   integer[]  $onlyInclude     Retrieve only specific categories, if they are assigned
	 * @param   integer    $limit           Number of categories to fetch
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	public function getCategories(bool $includeParents = false, array $onlyInclude = null, int $limit = 0): array
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('cf.category_id, c2.title as category_title')
			->from($db->qn('#__sellacious_category_fields', 'cf'))
			->join('left', $db->qn('#__sellacious_categories', 'c2') . ' ON c2.id = cf.category_id')
			->where('cf.field_id = ' . $this->field_id)
			->where('c2.state IN (0,1)');

		$onlyInclude = is_array($onlyInclude) ? array_filter($onlyInclude) : $onlyInclude;

		if ($onlyInclude)
		{
			$query->where('cf.category_id IN (' . implode(',', $onlyInclude) . ')');
		}

		$categories = $db->setQuery($query, 0, $limit)->loadObjectList();

		if ($includeParents)
		{
			$helper = SellaciousHelper::getInstance();

			foreach ($categories as $category)
			{
				$category->parent_ids = $helper->category->getParents($category->category_id, true, ['a.id > 1']);
				$category->parents    = $helper->category->loadColumn(['id' => $category->parent_ids, 'list.select' => 'a.title']);
			}
		}

		return $categories;
	}

	/**
	 * Get the relevant field title under the category
	 *
	 * @param   string  $language  Language code, if the title needs to be translated
	 * @param   bool    $original  Whether to get original title, rather than the title in category
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTitle($language = null, $original = false)
	{
		return ($original || strlen($this->title_in_category) === 0) ? parent::getTitle($language) : $this->title_in_category;
	}

	/**
	 * Ordering for the next field which will be created for a category
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getNextOrdering()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('MAX(a.ordering)')
			->from($db->qn('#__sellacious_category_fields', 'a'))
			->where('a.category_id = ' . $this->category_id);

		$db->setQuery($query);

		$maxOrder = (int) $db->loadResult();

		return ++$maxOrder;
	}

	/**
	 * If the field should be marked as required (under the category) when rendered in xml
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isRequired()
	{
		return is_null($this->required_in_category) ? parent::isRequired() : $this->required_in_category;
	}

	/**
	 * If the field is filterable under the category
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isFilterable()
	{
		return is_null($this->filterable_in_category) ? parent::isFilterable() : $this->filterable_in_category;
	}

	/**
	 * If the field is sortable under the category
	 *
	 * @return  bool
	 *
	 * @since   2.4.1
	 */
	public function isSortable()
	{
		return is_null($this->sortable_in_category) ? parent::isSortable() : $this->sortable_in_category;
	}

	/**
	 * Get Field attribute/param
	 *
	 * @param   string  $key      Name of the param to fetch
	 * @param   mixed   $default  Default value in case the parameter is not present
	 *
	 * @return  mixed
	 *
	 * @since   2.4.1
	 */
	public function getParam($key, $default = null)
	{
		if (is_null($this->params_in_category) || $this->params_in_category == '')
		{
			return parent::getParam($key, $default);
		}
		else
		{
			$value = $this->params_in_category->get($key);

			return $value === null ? parent::getParam($key, $default) : $value;
		}
	}

	/**
	 * Perform checks before storing a category custom field
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function check()
	{
		if (!$this->category_id)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CUSTOM_FIELDS_CATEGORY_BIND_ERROR_MISSING_CATEGORY'));
		}

		if (!$this->field_id)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CUSTOM_FIELDS_CATEGORY_BIND_ERROR_MISSING_FIELD'));
		}

		if (!$this->ordering)
		{
			$this->ordering = $this->getNextOrdering();
		}

		return true;
	}

	/**
	 * Insert category field using current object
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function store()
	{
		$db = Factory::getDbo();

		$record              = new stdClass;
		$record->category_id = $this->category_id;
		$record->field_id    = $this->field_id;
		$record->title       = $this->title_in_category;
		$record->scope       = $this->scope ?: 'variant';
		$record->ordering    = $this->ordering;

		if (is_null($this->required_in_category) || $this->required_in_category === '')
		{
			$record->required = $this->required_in_category;
		}
		else
		{
			$record->required = $this->required_in_category ? 'true' : 'false';
		}

		if (is_null($this->filterable_in_category) || $this->filterable_in_category === '')
		{
			$record->filterable = $this->filterable_in_category;
		}
		else
		{
			$record->filterable = (int) $this->filterable_in_category;
		}

		if (is_null($this->sortable_in_category) || $this->sortable_in_category === '')
		{
			$record->sortable = $this->sortable_in_category;
		}
		else
		{
			$record->sortable = (int) $this->sortable_in_category;
		}

		if (is_null($this->params_in_category) || $this->params_in_category === '')
		{
			$record->params = null;
		}
		else
		{
			$record->params = $this->params_in_category->toString();
		}

		$query = $db->getQuery(true);

		$query->from('#__sellacious_category_fields')
			->select('*')
			->where(sprintf('category_id = %s AND field_id = %s', $db->q($record->category_id), $db->q($record->field_id)));

		$field = $db->setQuery($query)->loadObject();

		if ($field)
		{
			return $db->updateObject('#__sellacious_category_fields', $record, array('category_id', 'field_id'), true);
		}
		else
		{
			return $db->insertObject('#__sellacious_category_fields', $record, 'id');
		}
	}

	/**
	 * Load Category custom field values from its table
	 *
	 * @param   int  $category_id
	 * @param   int  $field_id
	 *
	 * @since   2.4.0
	 */
	protected function loadRecord($category_id, $field_id)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.category_id, a.field_id, a.title as title_in_category, a.required as required_in_category, a.filterable as filterable_in_category, a.scope, a.ordering, a.params as params_in_category, a.sortable as sortable_in_category')
			->from($db->qn('#__sellacious_category_fields', 'a'))
			->where('a.category_id = ' . (int) $category_id)
			->where('a.field_id = ' . (int) $field_id);

		$record = $db->setQuery($query)->loadAssoc();

		if ($record)
		{
			parent::bind($record);
		}
	}

	/**
	 * Bind an associative array to the CustomField object without any type casting.
	 *
	 * @param   array|\stdClass  $record  Record object or array to bind with custom field
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	protected function bindRaw($record)
	{
		foreach ($record as $key => $value)
		{
			if (!is_null($value) && in_array($key, array('params', 'params_in_category')))
			{
				$this->$key = new Registry($value);
			}
			else
			{
				$this->$key = $value;
			}
		}

		return true;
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
		parent::__set($name, $value);

		switch ($name)
		{
			case 'title_in_category':
				$this->$name = $value;
				break;
			case 'required_in_category':
				if (is_bool($value) || is_null($value))
				{
					$this->$name = $value;
				}
				elseif (in_array($value, array('true', 'false')))
				{
					$this->$name = $value == 'true';
				}
				else
				{
					$this->$name = null;
				}
				break;
			case 'filterable_in_category':
			case 'sortable_in_category':
				if (is_bool($value) || is_null($value))
				{
					$this->$name = $value;
				}
				elseif (in_array($value, array(0, 1)))
				{
					$this->$name = $value == 1;
				}
				else
				{
					$this->$name = null;
				}
				break;
			case 'params_in_category':
				if (is_null($value))
				{
					$this->$name = null;
				}
				else
				{
					$this->$name = new Registry($value);
				}
				break;
			case 'category_id':
			case 'ordering':
				if ($value)
				{
					$this->$name = (int) $value;
				}
				break;
		}
	}

	/**
	 * Get order number for field in category
	 *
	 * @return  integer
	 *
	 * @since   2.4.4
	 */
	public function getOrdering()
	{
		return $this->ordering;
	}

	/**
	 * If is filterable only in category
	 *
	 * @return  boolean|null
	 *
	 * @since   2.4.4
	 */
	public function isFilterableInCategory()
	{
		return $this->filterable_in_category;
	}

	/**
	 * If is filterable in global
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function isFilterableInGlobal()
	{
		return $this->is_filterable;
	}

	/**
	 * Get params in category
	 *
	 * @return  Registry
	 *
	 * @since   2.4.4
	 */
	public function getParamsInCategory()
	{
		return !is_null($this->params_in_category) ? $this->params_in_category : new Registry;
	}

	/**
	 * Get params in global
	 *
	 * @param   string  $key  The key to search in category params
	 *
	 * @return  Registry
	 *
	 * @since   2.4.4
	 */
	public function getParamInGlobal($key)
	{
		return !is_null($this->params) ? $this->params->get($key) : null;
	}
}
