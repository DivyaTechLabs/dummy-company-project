<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Form Field class.
 *
 * @since   2.4.0
 */
class JFormFieldShipper extends JFormField
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 *  @since   2.4.0
	 */
	protected $type = 'shipper';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'com_sellacious.formfield.shipper';

	/**
	 * @var  array
	 *
	 * @since  2.4.0
	 */
	protected $shipper_options = array();

	/**
	 * Method to get certain otherwise inaccessible properties from the form field object.
	 *
	 * @param   string  $name  The property name for which to get the value.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function __get($name)
	{
		switch ($name)
		{
			case 'shipper_options':
				return $this->$name;
			default:
				return parent::__get($name);
		}
	}

	/**
	 * Method to get the field label markup.
	 *
	 * @return  string  The field label markup.
	 *
	 * @since   2.4.0
	 */
	protected function getLabel()
	{
		// Show no label
		return '';
	}

	/**
	 * Method to get the field input markup.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   2.4.0
	 */
	protected function getInput()
	{
		$this->shipper_options = json_decode((string) $this->element['shipper_options'], true);
		$component             = JFactory::getApplication()->input->get('option');

		return JLayoutHelper::render($this->layout, $this, '', array('debug' => false, 'component' => $component));
	}
}
