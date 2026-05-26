<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Form Rule class for the Joomla Platform
 *
 * @since   2.4.0
 */
class JFormRuleShipper extends JFormRule
{
	/**
	 * Method to test the integer validity.
	 *
	 * @param   SimpleXMLElement &$element The JXmlElement object representing the <field /> tag for the form field
	 *                                     object.
	 * @param   mixed            $value    The form field value to validate.
	 * @param   string           $group    The field name group control value. This acts as as an array container for
	 *                                     the field. For example if the field has name="foo" and the group value is
	 *                                     set to "bar" then the full field name would end up being "bar[foo]".
	 * @param   Registry         $input   An optional Registry object with the entire data set to validate against
	 *                                     the entire form.
	 * @param   JForm            $form    The form object for which the field is being tested.
	 *
	 * @return  boolean  True if the value is valid, false otherwise.
	 *
	 * @since   2.4.0
	 *
	 * @throws  UnexpectedValueException on invalid rule.
	 */
	public function test(SimpleXMLElement $element, $value, $group = null, Registry $input = null, JForm $form = null)
	{
		$required = (string)$element['required'] == 'true' || (string)$element['required'] == 'required';

		// Only validating required attribute for now
		if (!$required)
		{
			return true;
		}

		$registry = new Registry($value);

		$shipperName = $registry->get('shipper_name');
		$shipperType = $registry->get('shipper_type');

		if (empty($shipperName) || empty($shipperType))
		{
			throw new UnexpectedValueException(JText::_('COM_SELLACIOUS_RULES_SHIPPER_ERROR_EMPTY_VALUE'));
		}

		return true;
	}
}
