<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Form;

use JForm;
use JFormField;
use stdClass;

defined('_JEXEC') or die;

/**
 * Form helper class
 *
 * @since   2.4.0
 */
class FormHelper
{
	/**
	 * Shorthand method to render form fields from a fieldset
	 *
	 * @param   JForm   $form
	 * @param   string  $fieldset
	 * @param   array   $options
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function renderFieldset($form, $fieldset, array $options = array())
	{
		$fields = $form->getFieldset($fieldset);

		static::renderFields($fields, $fieldset, $options);
	}

	/**
	 * Shorthand method to render form fields from a fieldset
	 *
	 * @param   JForm   $form
	 * @param   string  $group
	 * @param   string  $fieldset
	 * @param   array   $options
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function renderGroup(JForm $form, $group = '', $fieldset = null, array $options = array())
	{
		$fields = $form->getGroup($group);

		static::renderFields($fields, $fieldset, $options);
	}

	/**
	 * Shorthand method to render form fields
	 *
	 * @param   JFormField[]  $fields
	 * @param   stdClass      $fieldset
	 * @param   array         $options
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function renderFields(array $fields, $fieldset = null, array $options = array())
	{
		foreach ($fields as $field)
		{
			static::renderField($field, $fieldset, $options);
		}
	}

	/**
	 * Shorthand method to render form field
	 *
	 * @param   JFormField  $field
	 * @param   stdClass    $fieldset
	 * @param   array       $options
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function renderField($field, $fieldset = null, array $options = array())
	{
		if ($field->hidden)
		{
			echo $field->input;
		}
		else
		{
			$noLabel   = $field->label === '';
			$fullWidth = isset($fieldset, $fieldset->width) && (int) $fieldset->width === 12;

			if (!isset($options['onlyLabel']))
			{
				$options['onlyLabel'] = strtolower($field->type) === 'note';
			}

			if (!isset($options['hiddenLabel']))
			{
				$options['hiddenLabel'] = $noLabel || $fullWidth;
			}

			$options['class'] = $noLabel || $options['onlyLabel'] ? '' : 'input-row';

			if ($field->getAttribute('lockable') === 'true')
			{
				$options['lockable'] = sprintf(!$field->group ? '%2$s' : '%s.%s', $field->group, $field->fieldname);
			}

			if ($field->getAttribute('lockable') === 'locked')
			{
				$options['locked'] = true;
			}

			echo $field->renderField($options);
		}
	}

	/**
	 * Method to remove multiple fields from the form definition.
	 *
	 * @param   JForm     $form    The form object
	 * @param   string[]  $fields  Name of fields to be removed
	 *
	 * @since   2.4.0
	 */
	public static function removeFields($form, $fields)
	{
		if ($form instanceof JForm && is_array($fields))
		{
			foreach ($fields as $field)
			{
				$form->removeField($field);
			}
		}
	}
}
