<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Text');

/**
 * Form Field class for barcode input
 *
 * @since   2.4.0
 */
class JFormFieldBarcode extends JFormFieldText
{
	/**
	 * The field type
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'Barcode';

	/**
	 * Method to attach a JForm object to the field.
	 *
	 * @param   SimpleXMLElement  $element  The SimpleXMLElement object representing the `<field>` tag for the form field object.
	 * @param   mixed             $value    The form field value to validate.
	 * @param   string            $group    The field name group control value. This acts as as an array container for the field.
	 *                                      For example if the field has name="foo" and the group value is set to "bar" then the
	 *                                      full field name would end up being "bar[foo]".
	 *
	 * @return  boolean  True on success
	 *
	 * @since   2.4.0
	 */
	public function setup(SimpleXMLElement $element, $value, $group = null)
	{
		$type = (string) $element['barcode'];

		switch ($type)
		{
			case 'ean8':
				$this->element['regex'] = '/^\d{8}$/';
				break;

			case 'jan':
			case 'jan13':
			case 'isbn':
			case 'ean13':
				$this->element['regex'] = '/^\d{13}$/';
				break;

			case 'upc':
				$this->element['regex'] = '/^(?=.*0)[0-9]{12}$/';
				break;

			case 'itf':
				$this->element['regex'] = '/^(?=.*0)[0-9]{14}$/';
				break;

			case 'issn':
				$this->element['regex'] = '/^\d{4}-\d{4}$/';
				break;
		}

		$this->element['validate'] = 'regex';

		return parent::setup($element, $value, $group);
	}
}
