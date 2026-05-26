<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Hidden');

/**
 * Form Field class for the geo location.
 *
 * @since  1.2.0
 */
class  JFormFieldLocation extends JFormFieldHidden
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since  1.2.0
	 */
	protected $type = 'Location';

	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since  1.2.0
	 */
	protected $address_type;

	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since  1.2.0
	 */
	protected $gl_type;

	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since  1.2.0
	 */
	protected $rel;

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element  The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed             $value    The form field value to validate.
	 * @param   string            $group    The field name group control value. This acts as as an array container for the field.
	 *                                      For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                      full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   11.1
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		if (parent::setup($element, $value, $group))
		{
			$this->address_type = (string) $this->element['address_type'];
			$this->gl_type      = (string) $this->element['gl_type'] ?: 'continent|country|state|district|area|zip';
			$this->rel          = explode('|', str_replace('.', '_', (string) $this->element['rel'])) ?: '';

			// Force default only if not multiple-select
			if ($this->value == 'shop_country')
			{
				if (!$this->multiple && $this->gl_type == 'country')
				{
					$config = ConfigHelper::getInstance('com_sellacious');

					$this->value = $config->get('shop_country');
				}
				else
				{
					$this->value = '';
				}
			}

			return true;
		}

		return false;
	}

	/**
	 * Method to get the field input markup.
	 *
	 * @return   string  The field input markup.
	 * @since    1.6
	 */
	protected function getInput()
	{
		JHtml::_('jquery.framework');

		if (JFactory::getApplication()->isSite())
		{
			JHtml::_('ctech.select2');
		}

		JHtml::_('script', 'com_sellacious/field.location.js', array('version' => S_VERSION_CORE, 'relative' => true));

		$add_type   = htmlspecialchars($this->address_type);
		$type       = htmlspecialchars($this->gl_type);
		$types      = explode('|', $type);
		$hint       = $this->hint ? JText::_($this->hint) : null;
		$exclude    = (string) trim($this->element['exclude_ids']);
		$minLen     = (int) $this->element['minimumInputLength'] ?: 2;
		$minLenText = JText::sprintf('COM_SELLACIOUS_FIELD_LOCATION_HINT', $minLen);

		if (is_array($this->value))
		{
			$this->value = implode(',', $this->value);
		}

		$class  = get_class($this);
		$args   = json_encode(array(
			'id'              => $this->id,
			'name'            => $this->name,
			'multiple'        => $this->multiple,
			'types'           => $types,
			'fieldset'        => $this->formControl,
			'rel'             => $this->rel ?: null,
			'address_type'    => $add_type,
			'hint'            => $hint,
			'exclude_ids'     => $exclude,
			'min_length'      => $minLen,
			'min_length_text' => $minLenText
		));
		$script = <<<JS
		jQuery(document).ready(function($) {
			var o = new {$class};
			o.setup({$args});
		});
JS;

		// Fixme: This is workaround for ajax, which misses script header.
		$input = parent::getInput();
		$input = $input . '<script>' . $script . '</script>';

		return $input;
	}

	/**
	 * Get input field name
	 *
	 * @param   string  $fieldName
	 *
	 * @return  string
	 */
	protected function getName($fieldName)
	{
		// Prevent names from appending [] for multiple
		$old = $this->multiple;

		$this->multiple = false;

		$name = parent::getName($fieldName);

		$this->multiple = $old;

		return $name;
	}
}
