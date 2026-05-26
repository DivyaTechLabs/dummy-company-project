<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Sellacious\Price\PriceHelper;

JFormHelper::loadFieldClass('Choice');

/**
 * Form field class
 *
 * @since   2.4.0
 */
class JFormFieldPriceType extends JFormField
{
	/**
	 * The field type
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'PriceType';

	/**
	 * The field options
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $options = array();

	/**
	 * The selected options
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $checkedOptions = array();

	/**
	 * Method to get the field input markup
	 *
	 * @return  string  The field input markup
	 *
	 * @since   2.4.0
	 */
	protected function getInput()
	{
		$this->options = $this->getOptions();

		if ($this->multiple)
		{
			$this->value = (array) $this->value;
		}
		elseif (!is_string($this->value) || !array_key_exists($this->value, $this->options))
		{
			$this->value = key($this->options);
		}

		if (count($this->options) === 0)
		{
			return '<div class="alert alert-info">' . JText::_('COM_SELLACIOUS_FIELD_PRICE_HANDLER_NOT_AVAILABLE') . '</div>';
		}

		if (count($this->options) === 1 && !$this->multiple)
		{
			return rtrim($this->getRenderer('joomla.form.field.hidden')->render($this->getLayoutData()), PHP_EOL);
		}

		$data   = get_object_vars($this);
		$layout = empty($this->layout) ? ($this->multiple ? 'joomla.formfield.checkboxes.input' : 'joomla.formfield.radio.input') : $this->layout;

		return JLayoutHelper::render($layout, $data);
	}

	/**
	 * Method to get the field label markup.
	 *
	 * @return  string  The field label markup.
	 *
	 * @since   2.4.0
	 */
	public function getLabel()
	{
		$this->options = $this->getOptions();

		if (count($this->options) < 2 && !$this->multiple)
		{
			return '';
		}

		return parent::getLabel();
	}

	/**
	 * Method to get the field options
	 *
	 * @return  array  The field option objects
	 *
	 * @since   2.4.0
	 */
	protected function getOptions()
	{
		static $cache = array();

		$global   = (string) $this->element['use_global'] === 'true';
		$selected = (string) $this->element['limit'];

		$key = $global . '-' . $selected;

		if (isset($cache[$key]))
		{
			return $cache[$key];
		}

		$handlers = PriceHelper::getHandlers();
		$selected = array_filter(explode(',', $selected));
		$enabled  = $global ? PriceHelper::getEnabled() : array_keys($handlers);
		$enabled  = $selected ? array_intersect($enabled, $selected) : $enabled;

		// $handlers = ArrayHelper::sortObjects($handlers, 'label');
		$options   = array();
		$fieldName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $this->fieldname);

		foreach ($this->element->xpath('option') as $option)
		{
			$value = (string) $option['value'];
			$text  = trim((string) $option) != '' ? trim((string) $option) : $value;

			$options[$value] = (object) array(
				'value'       => $value,
				'text'        => JText::alt($text, $fieldName),
				'description' => null,
				'checked'     => null,
			);
		}

		foreach ($enabled as $e)
		{
			$handler = $handlers[$e];
			$option  = (object) array(
				'value'       => $handler->name,
				'text'        => $handler->label,
				'description' => $handler->description,
				'checked'     => null,
			);

			$options[$handler->name] = $option;
		}

		return $cache[$key] = $options;
	}
}
