<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigForm\FrequentBuyerProgramme;
use Sellacious\Config\ConfigHelper;

/**
 * Sellacious model.
 *
 * @since   2.4.4
 */
class SellaciousModelAccountRequest extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.4
	 */
	protected function canDelete($record)
	{
		return false;
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.4
	 */
	protected function canEditState($record)
	{
		return false;
	}

	/**
	 * Returns a reference to the Table object, always creating it.
	 *
	 * @param   string  $type    Table name
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for table. Optional.
	 *
	 * @return  JTable
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function getTable($type = 'AccountRequest', $prefix = 'SellaciousTable', $config = array())
	{
		return parent::getTable($type, $prefix, $config);
	}

	/**
	 * Method to preprocess the form.
	 *
	 * @param   JForm   $form   A JForm object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception if there is an error in the form event.
	 *
	 * @see     JFormField
	 *
	 * @since   2.4.4
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		parent::preprocessForm($form, $data, $group);

		$this->loadFields($form);
	}

	/**
	 * Hide or show fields according to config
	 *
	 * @param   JForm  $form  The form object
	 *
	 * @return  void
	 *
	 * @since   __DEPOY_VERSION__
	 */
	protected function loadFields(&$form)
	{
		$config        = new FrequentBuyerProgramme;
		$fields        = new Registry($config->getFieldsConfig());
		$defaultFields = $config->getDefaultFields();

		foreach ($defaultFields as $field => $defaultState)
		{
			$state = $fields->get($field . '.show', $defaultState);

			if ($state == FrequentBuyerProgramme::FBP_FIELD_HIDE)
			{
				$form->removeField($field);
			}
			elseif ($state == FrequentBuyerProgramme::FBP_FIELD_REQUIRED)
			{
				$form->setFieldAttribute($field, 'required', "true");
			}
			else
			{
				$form->setFieldAttribute($field, 'required', "false");
			}
		}

		$termsTitle = $config->getConfig('fbp_terms_title', JText::_('COM_SELLACIOUS_REGISTER_TERMS_AGREEMENT_AGREE'));

		$form->setFieldAttribute('terms', 'tnc_title', $termsTitle);

		// Mobile field pattern
		$config = ConfigHelper::getInstance('com_sellacious');
		$regex  = $config->get('address_mobile_regex', '^\+?[\d]{8,12}$');

		$form->setFieldAttribute('phone', 'pattern', $regex);
	}
}
