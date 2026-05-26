<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Joomla\Registry\Registry;

defined('_JEXEC') or die;

/**
 * Form Field class for the Joomla Framework. Provides configuration for showing/hiding address fields

 * @since  2.4.0
 */
class JFormFieldAddressFields extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var	 string
	 */
	protected $type = 'addressfields';

	protected $layout = 'sellacious.form.field.addressfields.addressfields';

	protected $fields = array();

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   \SimpleXMLElement  $element  The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed              $value    The form field value to validate.
	 * @param   string             $group    The field name group control value. This acts as as an array container for the field.
	 *                                       For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                       full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.4.0
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		parent::setup($element, $value, $group);
		$values = json_decode($value);

		$options = $element->option;
		$fields  = array();

		// Fields from the addressfield options
		foreach ($options as $option)
		{
			$context = [];

			if (isset($option->option))
			{
				foreach ($option->option as $o)
				{
					$context[] = (object) array(
						'name' => (string) $o['name'],
						'label' => (string) $o['label'],
						'show' => true
					);
				}
			}

			$name = isset($option['name']) ? (string) $option['name'] : null;

			if (empty($name))
			{
				continue;
			}

			$fields[$name] = array(
				'name'       => $name,
				'type'       => (string) $option['type'],
				'context'    => (string) $option['context'],
				'label'      => (string) $option['label'],
				'labelValue' => JText::_((string) $option['label']),
				'class'      => (string) $option['class'],
				'show'       => (int) $option['show'],
				'lines'      => 1,
				'line2'      => 1,
				'line3'      => 1,
				'separator'  => ',',
				'textOnly'   => $option['type'] == 'location' ? false : null,
				'options'    => $context
			);
		}

		if (isset($values))
		{
			// Fields from values
			foreach ($values as $i => $value)
			{
				$value  = new Registry($value);
				$option = array();
				$context = array();
				foreach ($options as $opt)
				{
					if ($opt['name'] == $value->get('name'))
					{
						$option = $opt;
						foreach ($opt->option as $o)
						{
							$coValue = true;
							foreach ($value->get('options') as $co)
							{
								if ($co->name === (string) $o['name'])
								{
									$coValue = $co->show;
								}
							}

							$context[] = (object) array(
								'name'  => (string) $o['name'],
								'label' => (string) $o['label'],
								'show'  => $coValue
							);
						}
						break;
					}
				}

				$name = isset($option['name']) ? (string) $option['name'] : null;

				if (empty($name))
				{
					continue;
				}

				$this->fields[$name] = array(
					'name'       => $name,
					'type'       => (string) $option['type'],
					'context'    => (string) $option['context'],
					'label'      => (string) $option['label'],
					'labelValue' => JText::_((string) $value->get('labelValue')),
					'class'      => (string) $option['class'],
					'show'       => (int) $value->get('show', 1),
					'lines'      => $option['type'] == 'address' ? $value->get('lines', 1) : 1,
					'line2'      => $option['type'] == 'address' && $value->get('line2') !== null ?  $value->get('line2') : 1,
					'line3'      => $option['type'] == 'address' && $value->get('line3') !== null ? $value->get('line3') : 1,
					'separator'  => $option['type'] == 'address' ? $value->get('separator') : ',',
					'textOnly'   => in_array($option['type'], ['location','address']) ? $value->get('textOnly', false) : '',
					'options'    => $context
				);
			}

			// If there are any new fields which are defined in the field but not in value
			foreach ($fields as $key => $field)
			{
				if (!isset($this->fields[$key]))
				{
					$this->fields[$key] = $field;
				}
			}

			$this->fields = array_values($this->fields);
		}
		else
		{
			$this->fields = array_values($fields);
		}

		return true;
	}

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		$data['show_lang_keys'] = (string) $this->element['show_lang_keys'] == 'true';
		$data['disable_drag']   = (string) $this->element['disable_drag'] == 'true';
		$data['disable_rename'] = (string) $this->element['disable_rename'] == 'true';
		$data['fields']         = $this->fields;

		return $data;
	}
}
