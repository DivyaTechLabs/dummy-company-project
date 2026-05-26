<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\ListView\ListTable;

// No direct access
defined('_JEXEC') or die;

use JText;

/**
 * This class contains information about an element of the list table
 *
 * @since   2.4.0
 */
class TableElement
{
	/**
	 * Type of the element (column or action)
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type;

	/**
	 * Label of the element (in config)
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $label;

	/**
	 * Value of the element in config
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $value;

	/**
	 * The sortable field for the element
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $sortField;

	/**
	 * Whether the element is sortable or not
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $sortable;

	/**
	 * If set as true, and also the value for this element doesn't exist in the database
	 * Then, it will be enabled by default
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $enabled = false;

	/**
	 * @param   string  $label     Element label as a language code
	 * @param   string  $value     Value of the element in the config
	 * @param   bool    $sortable  Element is sortable or not
	 *
	 * @since   2.4.0
	 */
	public function __construct($label, $value, $sortable = false)
	{
		$this->__set('label', $label);
		$this->__set('value', $value);
		$this->__set('sortable', $sortable);
	}

	/**
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isSortable()
	{
		return $this->sortable;
	}

	/**
	 * @return   boolean
	 *
	 * @since   2.4.0
	 */
	public function isEnabled()
	{
		return $this->enabled;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getLabel()
	{
		return $this->label;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getValue()
	{
		return $this->value;
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getSortField()
	{
		return $this->sortField;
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
			case 'label':
				$this->$name = JText::_((string) $value);
				break;
			case 'sortField':
			case 'sort_field':
				$this->sortField = (string) $value;
				break;
			case 'type':
			case 'value':
				$this->$name = (string) $value;
				break;
			case 'sortable':
			case 'enabled':
				$this->$name = is_bool($value) ? $value : (string) $value == 'true';
				break;
			default:
				// Do not set
				break;
		}
	}
}
