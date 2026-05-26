<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\CustomField;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use JsonSerializable;
use SellaciousHelper;

/**
 * Sellacious class containing field information
 *
 * @since   2.4.0
 */
class CustomField implements JsonSerializable
{
	/**
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	public $field_id = 0;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $title = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $alias = '';

	/**
	 * Id of the parent field
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	public $parent_id = 0;

	/**
	 * Hierarchy level of the field
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	public $level = 0;

	/**
	 * Input type of the field (text, number, etc.)
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $type = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $context = '';

	/**
	 * Error message for the field
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $message = '';

	/**
	 * Description of the field which will be shown as a tooltip
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $description = '';

	/**
	 * CSS class to be used on the input field
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $class = '';

	/**
	 * Validation rule to apply
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $validate = '';

	/**
	 * Field group title, if applicable
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $group_title = '';

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	public $scope = '';

	/**
	 * Value of this field
	 *
	 * @var   mixed
	 *
	 * @since   2.4.0
	 */
	public $value = null;

	/**
	 * Possible values for the field
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	public $choices = array();

	/**
	 * Field attributes
	 *
	 * @var   Registry
	 *
	 * @since   2.4.0
	 */
	public $params = null;

	/**
	 * Whether the field is protected from deletion
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	public $is_protected = false;

	/**
	 * Whether this is a core field
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	public $is_core = false;

	/**
	 * Whether field is unique for the particular context
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	public $is_unique = false;

	/**
	 * Field is published or not
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	public $is_active = false;

	/**
	 * Whether this field is required to be filled or not in the relevant form
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $is_required = false;

	/**
	 * Whether values of this field can be filterable
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $is_filterable = false;

	/**
	 * Whether values of this field can be sortable
	 *
	 * @var   boolean
	 *
	 * @since   2.4.1
	 */
	protected $is_sortable = false;

	/**
	 * Whether field can be globally used, without selecting it in the category (or relevant place)
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $is_global = false;

	/**
	 * @param   int  $fieldId  Id of the field referring to sellacious fields table
	 *
	 * @since   2.4.0
	 */
	public function __construct($fieldId = null)
	{
		if ($fieldId)
		{
			$this->load($fieldId);
		}
	}

	/**
	 * Load Custom Field attributes from its table
	 *
	 * @param   int  $fieldId  Id of the field referring to sellacious fields table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function load($fieldId)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*, a.id as field_id')
			->from($db->qn('#__sellacious_fields', 'a'))
			->where('a.id = ' . (int) $fieldId);

		$field = $db->setQuery($query)->loadAssoc();

		if ($field)
		{
			$this->bind($field);
		}
	}

	/**
	 * Get Value with prefix and suffix concatenated to it
	 *
	 * @return  mixed|string|null
	 *
	 * @since   2.4.0
	 */
	public function getFormattedValue()
	{
		if (!is_scalar($this->value))
		{
			return $this->value;
		}

		return $this->getParam('value_prefix', '') . $this->value . $this->getParam('value_suffix', '');
	}

	/**
	 * Get the relevant field title
	 *
	 * @param   string  $language  Language code, if the title needs to be translated
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTitle($language = null)
	{
		$title = $this->title;

		if ($language)
		{
			$helper = SellaciousHelper::getInstance();
			$helper->translation->translateValue($this->field_id, 'sellacious_fields', 'title', $title, $language);
		}

		return $title;
	}

	/**
	 * Get the title of the group to which the field belongs to
	 *
	 * @param   string  $language  Language code, if the group title needs to be translated
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getGroupTitle($language = null)
	{
		$groupTitle = $this->group_title;

		if ($language)
		{
			$helper = SellaciousHelper::getInstance();
			$helper->translation->translateValue($this->parent_id, 'sellacious_fields', 'title', $groupTitle, $language);
		}

		return $groupTitle;
	}

	/**
	 * Get Field attribute/param
	 *
	 * @param   string  $key      Name of the param to fetch
	 * @param   mixed   $default  Default value in case the parameter is not present
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function getParam($key, $default = null)
	{
		// Make sure params is a Registry object
		if (!$this->params instanceof Registry)
		{
			$this->__set('params', $this->params);
		}

		return $this->params->get($key, $default);
	}

	/**
	 * Get all params as a JSON string
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getParams()
	{
		return $this->params->toString();
	}

	/**
	 * If the field should be marked as required when rendered in xml
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isRequired()
	{
		return $this->is_required;
	}

	/**
	 * If the field is filterable i.e. whether it can be used to filter records
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isFilterable()
	{
		return $this->is_filterable;
	}

	/**
	 * If the field is sortable i.e. whether it can be used to sort records
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function isSortable()
	{
		return $this->is_sortable;
	}

	/**
	 * Whether field can be globally used or not
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isGlobal()
	{
		return $this->is_global;
	}

	/**
	 * Bind an associative array to the CustomField object.
	 *
	 * @param   array|\stdClass  $record  Record object or array to bind with custom field
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function bind($record)
	{
		foreach ($record as $key => $value)
		{
			$this->__set($key, $value);

			// If field is a child of a group, then set group title
			if ($key == 'parent_id' && $value > 0)
			{
				$group = new CustomField($value);
				$this->__set('group_title', $group->title);
			}
		}

		// If this is a unique field, then set class for validation which will be used when the field is rendered
		if ($this->class && $this->is_unique)
		{
			$this->class .= ' validate-unique';
		}

		return true;
	}


	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'id':
			case 'field_id':
			case 'parent_id':
			case 'level':
				$this->$name = (int) $value;
				break;
			case 'is_protected':
			case 'is_core':
			case 'is_required':
			case 'is_filterable':
			case 'is_sortable':
			case 'is_global':
			case 'is_unique':
			case 'is_active':
				$this->$name = (bool) $value;
				break;
			case 'required':
				$this->is_required = $value == 'true';
				break;
			case 'filterable':
				$this->is_filterable = $value == 1;
				break;
			case 'sortable':
				$this->is_sortable = $value == 1;
				break;
			case 'global':
				$this->is_global = $value == 1;
				break;
			case 'unique_within_context':
				$this->is_unique = $value == 1;
				break;
			case 'title':
			case 'group_title':
			case 'alias':
			case 'type':
			case 'context':
			case 'message':
			case 'description':
			case 'class':
			case 'value':
			case 'choices':
			case 'scope':
				$this->$name = $value;
				break;
			case 'state':
				$this->is_active = (int) $value == 1;
				break;
			case 'params':
				$this->$name = new Registry($value);
				break;
			default:
				// Do not set
				break;
		}
	}

	/**
	 * Return data which should be serialized by json_encode().
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function jsonSerialize()
	{
		return get_object_vars($this);
	}
}
