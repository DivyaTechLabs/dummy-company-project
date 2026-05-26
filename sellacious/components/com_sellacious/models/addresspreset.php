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
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 *
 * @since   2.4.0
 */
class SellaciousModelAddresspreset extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param object $record A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.0
	 */
	protected function canDelete($record)
	{
		return $this->helper->access->check('addresspreset.delete') ||
		       ($this->helper->access->check('addresspreset.delete.own') && $record->created_by == JFactory::getUser()->id);
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.0
	 */
	protected function canEditState($record)
	{
		return $this->helper->access->check('addresspreset.edit.state');
	}

	/**
	 * Method to preprocess the data.
	 *
	 * @param   string  $context  The context identifier.
	 * @param   mixed   &$data    The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		parent::preprocessData($context, $data, $group);

		if (is_object($data) && $data->id > 0)
		{
			$countries         = $this->helper->addressPreset->getCountries($data->id);
			$data->country_ids = is_array($countries) ? implode(',', $countries) : '';
		}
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
	 * @since   2.4.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		parent::preprocessForm($form, $data, $group);

		$registry = new Registry($data);
		$id       = $registry->get('id', 0);

		if ($excludeCountries = $this->helper->addressPreset->getCountries($id, true))
		{
			$form->setFieldAttribute('country_ids', 'exclude_ids', implode(',', $excludeCountries));
		}
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  The form data.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		// Initialise variables
		$dispatcher = JEventDispatcher::getInstance();
		JPluginHelper::importPlugin('sellacious');

		$table = $this->getTable();
		$pk    = !empty($data['id']) ? $data['id'] : (int) $this->getState($this->getName() . '.id');
		$isNew = $pk == 0;

		try
		{
			if ($isNew)
			{
				// New record is published by default
				$data['state'] = 1;
			}

			$countryIds = explode(',', ArrayHelper::getValue($data, 'country_ids', ''));
			unset($data['country_ids']);

			if ($exists = $this->helper->addressPreset->getPresetCountryNames($countryIds, array($pk)))
			{
				$this->setError(JText::sprintf('COM_SELLACIOUS_ADDRESS_PRESET_EXISTS', $exists));
				return false;
			}

			$table->bind($data);
			$table->check();

			// Trigger the onBeforeSave event.
			$dispatcher->trigger($this->event_before_save, array($this->option . '.' . $this->name, &$table, $isNew));

			// Store the data.
			$table->store();

			if ($this->app->input->get('task') != 'save2copy')
			{
				// Assign countries to preset
				$this->helper->addressPreset->setCountries($table->get('id'), $countryIds);
			}

			// Trigger the onAfterSave event.
			$dispatcher->trigger($this->event_after_save, array($this->option . '.' . $this->name, &$table, $isNew));
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		$this->setState($this->getName() . '.id', $table->get('id'));

		return true;
	}

	/**
	 * Method to delete one or more records.
	 *
	 * @param   array  &$pks  An array of record primary keys.
	 *
	 * @return  boolean  True if successful, false if an error occurs.

	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function delete(&$pks)
	{
		if (!parent::delete($pks))
		{
			return false;
		}

		// Delete countries assigned to presets
		foreach ($pks as $pk)
		{
			$query = $this->_db->getQuery(true);
			$query->delete('#__sellacious_address_preset_countries')
				->where('preset_id = ' . $this->_db->q($pk));

			$this->_db->setQuery($query)->execute();
		}

		return true;
	}
}
