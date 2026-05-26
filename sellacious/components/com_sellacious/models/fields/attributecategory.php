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

use Sellacious\CustomField\Category\CategoryCustomField;

/**
 * Form Field class to show categories for an Attribute/Field.
 *
 * TODO: Currently, this is just a display field. Later on this could also be a selection type field, if need be.
 *
 * @since   2.5.1
 */
class JFormFieldAttributeCategory extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var  string
	 *
	 * @since   2.5.1
	 */
	protected $type = 'AttributeCategory';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.5.1
	 */
	protected $layout = 'joomla.formfield.attributecategory.default';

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
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null): bool
	{
		if (!parent::setup($element, $value, $group))
		{
			return false;
		}

		$fieldId     = (int) $this->element['field_id'];
		$limit       = (int) $this->element['limit'];
		$this->value = [];

		if ($fieldId > 0)
		{
			$field       = new CategoryCustomField(null, $fieldId);
			$this->value = $field->getCategories(true, null, $limit) ?: $this->value;
		}

		return true;
	}

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.5.1
	 */
	protected function getLayoutData(): array
	{
		$data = parent::getLayoutData();

		$field           = new CategoryCustomField;
		$field->field_id = (int) $this->element['field_id'];

		$data['fieldId']         = $field->field_id;
		$data['totalCategories'] = $field->getTotalCategories();
		$data['fullHierarchy']   = (string) $this->element['show_full_hierarchy'] == 'true';

		return $data;
	}
}
