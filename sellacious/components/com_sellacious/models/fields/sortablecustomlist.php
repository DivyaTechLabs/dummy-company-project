<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

/**
 * Field to manage a custom sortable list.
 * The list will contain the dropdown of <options>, upon selection will add a row for that option.
 * Default column for each row will be "Title", although more columns can be added of type "Text" or "List".
 * Alternatively, you can add "optionsPath" to load <options>.
 *
 * Example:
 * <field name="test" type="SortableCustomList" label="Test">
		<options>
			<option value="category_name" example="Dell">Category Name</option>
			<option value="parent_category" example="Laptops">Parent Category</option>
			<option value="shop_name" example="com_sellacious.shop_name">Shop Name</option>
		</options>
		<columns>
			<column name="default_suffix" label="Default Suffix"/>
			<column name="scope" label="Scope" type="list">
				<option value="core">Core</option>
				<option value="variant">Variant</option>
			</column>
		</columns>
   </field>
 *
 * @since   2.4.6
 */
class JFormFieldSortableCustomList extends JFormField
{
	/**
	 * The field type
	 *
	 * @var  string
	 *
	 * @since   2.4.6
	 */
	protected $type = 'SortableCustomList';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.6
	 */
	protected $layout = 'com_sellacious.formfield.sortablecustomlist.default';

	/**
	 * @var   string[]
	 *
	 * @since  2.4.6
	 */
	protected $allowedColumnTypes = ['text', 'list'];

	/**
	 * Path of the xml for loading options
	 *
	 * @var   string
	 *
	 * @since   2.4.6
	 */
	protected $optionsPath = '';

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element   The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed             $value     The form field value to validate.
	 * @param   string            $group     The field name group control value. This acts as as an array container for the field.
	 *                                       For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                       full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.4.6
	 */
	public function setup($element, $value, $group = null)
	{
		if (!parent::setup($element, $value, $group))
		{
			return false;
		}

		if ($this->value)
		{
			$this->value = is_array($this->value) ? $this->value : (array) json_decode($this->value);
		}
		else
		{
			$this->value = [];
		}

		if ($path = (string) $this->element['optionsPath'])
		{
			$callback   = function ($matches) {
				return constant($matches[1]);
			};
			$sourcePath = preg_replace_callback("/{([^{}]*)}/", $callback, $path);

			if ($sourcePath && JFile::exists($sourcePath))
			{
				$this->optionsPath = $sourcePath;
			}
		}

		return true;
	}

	/**
	 * Method to add an option to this field.
	 *
	 * @param   string  $text        Text/Language variable of the option.
	 * @param   array   $attributes  Array of attributes ('name' => 'value' format)
	 *
	 * @return  self  For chaining.
	 *
	 * @since  2.4.6
	 */
	public function addOption($text, $attributes = array())
	{
		if ($text && $this->element instanceof SimpleXMLElement)
		{
			$child = $this->element->addChild('option', $text);

			foreach ($attributes as $name => $value)
			{
				$child->addAttribute($name, $value);
			}
		}

		return $this;
	}

	/**
	 * Method to remove an option from this field.
	 *
	 * @param   string  $attribute  Identifier attribute of option
	 * @param   array   $value      Attribute value
	 *
	 * @return  self  For chaining.
	 *
	 * @since   2.4.6
	 */
	public function removeOption($attribute, $value)
	{
		if ($value && $attribute && $this->element instanceof SimpleXMLElement)
		{
			foreach ($this->element->xpath('options') as $element)
			{
				if ($element->getName() !== 'option')
				{
					continue;
				}

				if ((string) $element[$attribute] === $value)
				{
					$currentNode = dom_import_simplexml($element);
					$currentNode->parentNode->removeChild($currentNode);
				}
			}
		}

		return $this;
	}

	/**
	 * Method to add a column to this field.
	 *
	 * @param   string  $text        Text/Language variable of the column.
	 * @param   array   $attributes  Array of attributes ('name' => 'value' format)
	 *
	 * @return  self  For chaining.
	 *
	 * @since  2.4.6
	 */
	public function addColumn($text, $attributes = array())
	{
		if ($text && $this->element instanceof SimpleXMLElement)
		{
			$child = $this->element->addChild('column', $text);

			foreach ($attributes as $name => $value)
			{
				$child->addAttribute($name, $value);
			}
		}

		return $this;
	}

	/**
	 * Method to remove a column from this field.
	 *
	 * @param   string  $attribute  Identifier attribute of column
	 * @param   array   $value      Attribute value
	 *
	 * @return  self  For chaining.
	 *
	 * @since   2.4.6
	 */
	public function removeColumn($attribute, $value)
	{
		if ($value && $attribute && $this->element instanceof SimpleXMLElement)
		{
			foreach ($this->element->xpath('columns') as $element)
			{
				if ($element->getName() !== 'column')
				{
					continue;
				}

				if ((string) $element[$attribute] === $value)
				{
					$currentNode = dom_import_simplexml($element);
					$currentNode->parentNode->removeChild($currentNode);
				}
			}
		}

		return $this;
	}

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.6
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		$data['options']           = $this->getOptions();
		$data['columns']           = $this->getColumns();
		$data['preview_separator'] = (string) $this->element['preview_separator'] ?: ' ';

		return $data;
	}

	/**
	 * Get dropdown options which can be used to add to the sortable list
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.6
	 */
	protected function getOptions()
	{
		$options = [];

		foreach ($this->element->xpath('options') as $optionContainer)
		{
			foreach ($optionContainer->xpath('option') as $option)
			{
				$tmp             = new stdClass;
				$tmp->value      = (string) $option['value'];
				$tmp->label      = JText::_(trim((string) $option));
				$tmp->title      = $tmp->label;
				$tmp->is_default = 1;
				$tmp->example    = (string) $option['example'];

				// Alternatively, you can use a config value for the example
				$this->setExampleFromConfig($tmp);

				// Add the option object to the result set.
				$options[] = $tmp;
			}
		}

		if ($this->optionsPath && ($xml = simplexml_load_file($this->optionsPath, null, LIBXML_NOCDATA)) && $xml instanceof SimpleXMLElement)
		{
			foreach ($xml->options->option as $option)
			{
				$tmp             = new stdClass;
				$tmp->value      = (string) $option['value'];
				$tmp->label      = trim((string) $option['label']);
				$tmp->title      = trim((string) $option['title']);
				$tmp->is_default = (int) $option['is_default'] ?: 1;
				$tmp->example    = (string) $option['example'];

				$tmp->label = $tmp->label ? JText::_($tmp->label) : '';
				$tmp->title = $tmp->title ? JText::_($tmp->title) : $tmp->label;

				$this->setExampleFromConfig($tmp);

				$options[] = $tmp;
			}
		}

		return $options;
	}

	/**
	 * Get columns to show for each selected option in the list
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.6
	 */
	protected function getColumns()
	{
		// Default column
		$col        = new stdClass;
		$col->name  = 'title';
		$col->label = JText::_('COM_SELLACIOUS_FIELD_SORTABLECUSTOMLIST_COLUMN_TITLE');
		$col->type  = 'text';
		$columns    = ['title' => $col];

		// Additional columns added using xml
		foreach ($this->element->xpath('columns') as $columnContainer)
		{
			foreach ($columnContainer->xpath('column') as $column)
			{
				$tmp          = new stdClass;
				$tmp->name    = (string) $column['name'];
				$tmp->label   = JText::_(trim((string) $column['label']));
				$tmp->type    = (string) $column['type'];
				$tmp->options = [];

				if (!in_array($tmp->type, $this->allowedColumnTypes))
				{
					$tmp->type = 'text';
				}

				if ($tmp->type == 'list')
				{
					foreach ($column->xpath('option') as $option)
					{
						$opt        = new stdClass;
						$opt->value = (string) $option['value'];
						$opt->label = JText::_(trim((string) $option));

						// Add the option object to the result set.
						$tmp->options[] = $opt;
					}
				}

				// Add the option object to the result set.
				$columns[$tmp->name] = $tmp;
			}
		}

		return array_values($columns);
	}

	/**
	 * Set example for the element/option using a config value, if available
	 *
	 * @param   stdClass  $option  Option object to process
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	protected function setExampleFromConfig($option)
	{
		$parts = array_filter(explode('.', $option->example));

		if (count($parts) == 2)
		{
			$config          = ConfigHelper::getInstance($parts[0]);
			$option->example = (string) $config->get($parts[1], '');
		}
	}
}
