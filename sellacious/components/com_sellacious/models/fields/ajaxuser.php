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

/**
 * Field to select a user ID from a modal list
 *
 * @since   1.2.0
 */
class JFormFieldAjaxUser extends JFormField
{
	/**
	 * The form field type
	 *
	 * @var    string
	 *
	 * @since  1.2.0
	 */
	public $type = 'AjaxUser';

	/**
	 * The form field type
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	public $layout = 'com_sellacious.formfield.ajaxuser';

	/**
	 * Method to get the name used for the field input tag.
	 *
	 * @param   string  $fieldName  The field element name.
	 *
	 * @return  string  The name to be used for the field input tag.
	 *
	 * @since   2.4.0
	 */
	protected function getName($fieldName)
	{
		$name = parent::getName($fieldName);

		if ($this->multiple)
		{
			// We don't need the field to be array type
			$name = preg_replace('/\[]$/', '', $name);
		}

		return $name;
	}

	/**
	 * Method to get the user field input markup
	 *
	 * @return  string  The field input markup
	 *
	 * @since   1.2.0
	 */
	protected function getInput()
	{
		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/field.ajaxuser.js', array('version' => S_VERSION_CORE, 'relative' => true));

		return parent::getInput();
	}

	/**
	 * Method to get the data to be passed to the layout for rendering
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data = parent::getLayoutData();

		if (is_numeric($this->value))
		{
			$user = JFactory::getUser($this->value);
		}
		elseif (strtolower($this->value) == 'current')
		{
			$user = JFactory::getUser();

			$this->value = $user->id;
		}
		elseif (is_string($this->value))
		{
			$user   = array();
			$values = array_filter(explode(',', $this->value));

			foreach ($values as $value)
			{
				$user[] = JFactory::getUser($value);
			}
		}
		else
		{
			$user = null;
		}

		$data['user'] = $user;

		return $data;
	}
}
