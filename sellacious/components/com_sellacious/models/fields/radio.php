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
defined('_JEXEC') or die;

/**
 * Form Field class for the Joomla Platform.
 * Provides radio button inputs
 *
 * @since  1.3.3
 *
 * @link   http://www.w3.org/TR/html-markup/command.radio.html#command.radio
 */
class JFormFieldRadio extends JFormField
{
	/**
	 * The form field type.
	 *
	 * @var    string
	 * @since  11.1
	 */
	protected $type = 'radio';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  3.5
	 */
	protected $layout = 'joomla.formfield.radio.input';

	/**
	 * Method to get the radio button field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   11.1
	 */
	protected function getInput()
	{
		$options = $this->getOptions();
		$data    = get_object_vars($this);

		$data['options'] = $options;

		return JLayoutHelper::render($this->layout, $data);
	}

	/**
	 * Method to get the field options for radio buttons.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   11.1
	 */
	protected function getOptions()
	{
		$options = array();

		/** @var SimpleXMLElement[] $children */
		$children = $this->element->children();

		foreach ($children as $option)
		{
			// Only add <option /> elements.
			if ($option->getName() != 'option')
			{
				continue;
			}

			$disabled = (string) $option['disabled'];
			$disabled = ($disabled == 'true' || $disabled == 'disabled' || $disabled == '1');

			// Create a new option object based on the <option /> element.
			$tmp = JHtml::_('select.option', (string) $option['value'], trim((string) $option), 'value', 'text', $disabled);

			// Set some option attributes.
			$tmp->class = (string) $option['class'];

			// Set some JavaScript option attributes.
			$tmp->onclick  = (string) $option['onclick'];
			$tmp->onchange = (string) $option['onchange'];

			// Add the option object to the result set.
			$options[] = $tmp;
		}

		reset($options);

		return $options;
	}

	/**
	 * Method to add an option to the list field.
	 *
	 * @param   string  $text        Text/Language variable of the option.
	 * @param   array   $attributes  Array of attributes ('name' => 'value' format)
	 *
	 * @return  JFormFieldRadio  For chaining.
	 *
	 * @since   2.4.0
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
	 * Method to remove an option from the radio field.
	 *
	 * @param   string  $attribute  Identifier attribute of option
	 * @param   array   $value      Attribute value
	 *
	 * @return  JFormFieldRadio  For chaining.
	 *
	 * @since   2.4.2
	 */
	public function removeOption($attribute, $value)
	{
		if ($value && $attribute && $this->element instanceof SimpleXMLElement)
		{
			foreach ($this->element->children() as $element)
			{
				if ($element->getName() === 'option' && (string) $element[$attribute] === $value)
				{
					$currentNode = dom_import_simplexml($element);
					$currentNode->parentNode->removeChild($currentNode);
				}
			}
		}

		return $this;
	}
}
