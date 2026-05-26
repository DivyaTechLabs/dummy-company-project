<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\ListView;

// No direct access
defined('_JEXEC') or die;

use JFile;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Event\EventHelper;
use Sellacious\ListView\ListTable\TableElement;
use SimpleXMLElement;

/**
 * This class extracts elements from a manifest file and fetches them, based on different conditions
 *
 * @since   2.4.0
 */
class ListTable
{
	/**
	 * Name of the list table
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $name = '';

	/**
	 * Collection of elements inside the list table
	 *
	 * @var   TableElement[]
	 *
	 * @since   2.4.0
	 */
	protected $elements = [];

	/**
	 * Path of the manifest from the site root
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $manifestPath = '';

	/**
	 * @param   string  $name          Name of the list table
	 * @param   string  $manifestPath  Path of the manifest from the site root
	 *
	 * @since   2.4.0
	 */
	public function __construct($name = '', $manifestPath = null)
	{
		$this->setName($name);
		$this->setManifestPath($manifestPath);
	}

	/**
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return $this->name;
	}

	/**
	 * Get all elements in list table. This method can be overridden to filter out any elements based on some condition.
	 *
	 * @return  TableElement[]
	 *
	 * @since   2.4.0
	 */
	public function getElements()
	{
		if (!$this->elements)
		{
			$this->loadElements();
		}

		return $this->elements;
	}

	/**
	 * Get only values of all elements in the list table
	 *
	 * @return   string[]
	 *
	 * @since   2.4.0
	 */
	public function getValues()
	{
		return array_keys($this->getElements());
	}

	/**
	 * Get sortable elements in the list table
	 *
	 * @return  TableElement[]
	 *
	 * @since   2.4.0
	 */
	public function getSortable()
	{
		$sortable = [];

		foreach ($this->getElements() as $element)
		{
			if ($element->isSortable())
			{
				$value            = $element->getSortField() ?: $element->getValue();
				$sortable[$value] = $element;
			}
		}

		return $sortable;
	}

	/**
	 * Get only values of sortable elements in the list table
	 *
	 * @return   string[]
	 *
	 * @since   _DEPLOY_VERSION__
	 */
	public function getSortableValues()
	{
		return array_keys($this->getSortable());
	}

	/**
	 * Get all elements which should be "enabled" by default, in case their values are not saved in db
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getDefaultValues()
	{
		$default = [];

		foreach (self::getElements() as $element)
		{
			if ($element->isEnabled())
			{
				$default[] = $element->getValue();
			}
		}

		return $default;
	}

	/**
	 * Remove one of the element by its value
	 *
	 * @param   string  $value  Value of the element
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function removeByValue($value)
	{
		if (!$this->elements)
		{
			$this->getElements();
		}

		if (isset($this->elements[$value]))
		{
			unset($this->elements[$value]);
		}
	}

	/**
	 * @param   string  $name  Name of the list table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setName($name)
	{
		$this->name = $name;
	}

	/**
	 * Validate and set manifest path, also reset the elements
	 *
	 * @param   string  $manifestPath  Path of the manifest from the site root
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setManifestPath($manifestPath)
	{
		if ($manifestPath && JFile::exists(JPATH_BASE . '/' . $manifestPath))
		{
			$this->manifestPath = JPATH_BASE . '/' . $manifestPath;
			$this->elements     = [];
		}
	}

	/**
	 * Add a new element to the table
	 *
	 * @param   array  $attributes  Attributes for the element
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addElement($attributes)
	{
		$type     = ArrayHelper::getValue($attributes, 'type', 'column');
		$label    = ArrayHelper::getValue($attributes, 'label', '');
		$value    = ArrayHelper::getValue($attributes, 'value', '');
		$sortable = ArrayHelper::getValue($attributes, 'sortable', false);
		$onClick  = ArrayHelper::getValue($attributes, 'onclick', '');
		$class    = TableElement::class;

		// We'll attempt to find the element class from the type
		if ($type)
		{
			$typeClass = str_replace('_', '', ucwords($type, ' /_'));
			$typeClass = 'Sellacious\ListView\ListTable\Table' . $typeClass;

			if (class_exists($typeClass))
			{
				$class = $typeClass;
			}
		}

		$element = new $class($label, $value, $sortable);

		if (isset($attributes['sort_field']))
		{
			$element->sort_field = $attributes['sort_field'];
		}

		if (isset($attributes['enabled']))
		{
			$element->enabled = $attributes['enabled'];
		}

		if (isset($attributes['onclick']))
		{
			$element->onclick = $attributes['onclick'];
		}

		$this->elements[$element->getValue()] = $element;
	}

	/**
	 * Load/Add elements to the table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadElements()
	{
		$this->parseManifest();

		// Passing the object itself so that observers can add extra elements using addElement
		$arguments = array('context' => 'com_sellacious.listview.list_table', 'list' => $this);
		EventHelper::trigger('onLoadListElements', $arguments);
	}

	/**
	 * Parse the list table xml file to get elements
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function parseManifest()
	{
		if ($this->manifestPath && ($xml = simplexml_load_file($this->manifestPath, null, LIBXML_NOCDATA)) && $xml instanceof SimpleXMLElement)
		{
			foreach ($xml->elements->element as $element)
			{
				$attribs = current($element->attributes());

				$this->addElement($attribs);
			}
		}
	}
}
