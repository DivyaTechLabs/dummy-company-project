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
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 *
 * @since  2.4.0
 */
class SellaciousModelListingType extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.0
	 */
	protected function canDelete($record)
	{
		$canD = $this->helper->access->check('listingtype.delete') ||
		        ($this->helper->access->check('listingtype.delete.own') && $record->created_by == JFactory::getUser()->id);

		if (!$canD)
		{
			return false;
		}

		// Do not delete if its used in any listing
		if (isset($record->id))
		{
			$field = $record->type == 'listing' ? 'listing_type' : 'item_condition';

			$db    = $this->_db;
			$query = $db->getQuery(true);

			// Physical product listing
			$query->select('a.id')
				->from($db->qn('#__sellacious_physical_sellers', 'a'))
				->join('inner', $db->qn('#__sellacious_product_sellers', 'b') . ' ON b.id = a.psx_id')
				->join('inner', $db->qn('#__sellacious_products', 'c') . ' ON c.id = b.product_id')
				->where('a.' . $field . ' = ' . (int) $record->id);

			$db->setQuery($query);

			$found = $db->loadResult();

			if ($found)
			{
				$this->setError(JText::_('COM_SELLACIOUS_LISTING_TYPES_USED_IN_PRODUCT_ERROR'));
				return false;
			}

			// Package product listing
			$query->clear()->select('a.id')
				->from($db->qn('#__sellacious_package_sellers', 'a'))
				->join('inner', $db->qn('#__sellacious_product_sellers', 'b') . ' ON b.id = a.psx_id')
				->join('inner', $db->qn('#__sellacious_products', 'c') . ' ON c.id = b.product_id')
				->where('a.' . $field . ' = ' . (int) $record->id);

			$db->setQuery($query);

			$found = $db->loadResult();

			if ($found)
			{
				$this->setError(JText::_('COM_SELLACIOUS_LISTING_TYPES_USED_IN_PRODUCT_ERROR'));
				return false;
			}
		}

		return true;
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
		return $this->helper->access->check('listingtype.edit.state') ||
		       ($this->helper->access->check('listingtype.edit.state.own') && $record->created_by == JFactory::getUser()->id);
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		/** @var SellaciousTableListingType $table */
		$pk = (!empty($data['id'])) ? $data['id'] : (int) $this->getState($this->getName() . '.id');

		$itemConditions = (array) ArrayHelper::getValue($data, 'item_conditions', array());
		$itemConditions = array_filter($itemConditions);
		unset($data['item_conditions']);

		// Include the plugins for the save events.
		JPluginHelper::importPlugin('sellacious');

		// Only Super admin can edit usergroups
		$isAdmin = AccessHelper::allow('app.admin');

		if (!isset($data['usergroups']) && $isAdmin)
		{
			$data['usergroups'] = '';
		}

		$data['type'] = 'listing';

		$id = $this->saveListingType($data, $pk);

		if (!$id)
		{
			return false;
		}

		$itemCids     = array_filter(ArrayHelper::getColumn($itemConditions, 'id'));
		$existingCids = $this->helper->listingtype->getItemConditions($id, true);
		$cidsToDelete  = array_values(array_diff($existingCids, $itemCids));

		// Save Item conditions
		foreach ($itemConditions as $itemCondition)
		{
			$itemCondition['parent_id'] = $id;
			$itemCondition['type']      = 'item_condition';

			if ($isAdmin)
			{
				$itemCondition['usergroups'] = $data['usergroups'];
			}

			if (!$this->saveListingType($itemCondition, $itemCondition['id']))
			{
				return false;
			}
		}

		// Delete item conditions
		if ($cidsToDelete)
		{
			if (!$this->delete($cidsToDelete))
			{
				return false;
			}
		}

		$this->setState($this->getName() . '.id', $id);

		return true;
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function saveListingType($data, $pk)
	{
		// Initialise variables
		$dispatcher = JEventDispatcher::getInstance();
		$lang       = JFactory::getLanguage()->getTag();
		$context    = $this->option . '.' . $this->name;
		$isNew      = true;

		$translations = isset($data['translations']) ? array_filter($data['translations']) : array();

		/** @var SellaciousTableListingType $table */
		$table = $this->getTable();

		// Load the row if saving an existing record.
		if ($pk > 0)
		{
			$table->load($pk);
			$isNew = false;
		}

		// Set the new parent id if parent id not matched OR while New/Save as Copy .
		if ($table->parent_id != $data['parent_id'] || $data['id'] == 0)
		{
			$table->setLocation($data['parent_id'], 'last-child');
		}

		// Alter the title for save as copy
		if ($this->app->input->get('task') == 'save2copy')
		{
			list($title, $alias) = $this->generateNewTitle($data['parent_id'], $data['alias'], $data['title']);
			$data['title'] = $title;
			$data['alias'] = $alias;
		}

		$title = $data['title'];

		if ($lang != 'en-GB')
		{
			// If there's no English translation, save the title from default language
			if (!isset($translations['en-GB']['title']) || empty($translations['en-GB']['title']))
			{
				$translations['en-GB'] = array('title' => $title);
			}
			else
			{
				// Save only English translation on main table
				$data['title'] = $translations['en-GB']['title'];
			}
		}

		// Bind the data.
		if (!$table->bind($data))
		{
			$this->setError($table->getError());

			return false;
		}

		// Check the data.
		if (!$table->check())
		{
			$this->setError($table->getError());

			return false;
		}

		// Trigger the before save event.
		$result = $dispatcher->trigger($this->event_before_save, array($context, $table, $isNew));

		if (in_array(false, $result, true))
		{
			$this->setError($table->getError());

			return false;
		}

		// Store the data.
		if (!$table->store())
		{
			$this->setError($table->getError());

			return false;
		}

		// Include current language translation, if not already included
		if (!isset($translations[$lang]))
		{
			$translations[$lang] = array('title' => $title, 'description' => $data['description']);
		}

		// Save Translations if any
		$this->helper->translation->saveTranslations($translations, $table->get('id'), 'sellacious_listing_types');

		// Clean the cache.
		$this->cleanCache();

		// Trigger the after save event.
		$dispatcher->trigger($this->event_after_save, array($context, $table, $isNew));

		// Rebuild the path for the category:
		if (!$table->rebuildPath($table->get('id')))
		{
			$this->setError($table->getError());

			return false;
		}

		// Rebuild the paths of the children:
		if (!$table->rebuild($table->get('id'), $table->lft, $table->level, $table->get('path')))
		{
			$this->setError($table->getError());

			return false;
		}

		return $table->get('id');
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

		$table = $this->getTable();

		foreach ($pks as $pk)
		{
			if ($table->load($pk) && $table->get('type') == 'listing')
			{
				// Delete item conditions
				$cids = $this->helper->listingtype->getItemConditions($pk, true);

				if (parent::delete($cids))
				{
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Method to allow derived classes to preprocess the data.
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
		// Modify only initial data and not form submitted data
		if (is_object($data) && isset($data->id))
		{
			// Load Translations to form
			$data->translations = $this->helper->translation->getTranslations($data->id, 'sellacious_listing_types');

			$usergroups = $data->usergroups;

			if ($usergroups instanceof JObject)
			{
				$data->usergroups = $usergroups->getProperties(1);
			}

			// Item conditions
			$data->item_conditions = $this->helper->listingtype->getItemConditions($data->id, false, true);

			foreach ($data->item_conditions as $itemCondition)
			{
				$itemCondition->translations = $this->helper->translation->getTranslations($itemCondition->id, 'sellacious_listing_types');
			}

			$this->helper->translation->translateRecord($data, 'sellacious_listing_types');
		}

		parent::preprocessData($context, $data, $group);
	}

	/**
	 * Method to preprocess the form
	 *
	 * @param   JForm   $form   A form object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 *
	 * @throws  Exception if there is an error loading the form.
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		// Show Translation fields
		$this->setTranslationFields($form);

		// Only Super user can edit usergroups
		if (!AccessHelper::allow('app.admin'))
		{
			$form->removeField('usergroups');
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to change the published state of one or more records.
	 *
	 * @param   array    &$pks   A list of the primary keys to change.
	 * @param   integer  $value  The value of the published state.
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.4.0
	 */
	public function publish(&$pks, $value = 1)
	{
		if ($value <= 0)
		{
			$totalTypes = count($this->helper->listingtype->getListingTypes());

			if ($totalTypes <= count($pks))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_LISTING_TYPES_NONE_PUBLISHED_ERROR'));
			}
		}

		return parent::publish($pks, $value);
	}

	/**
	 * Method to translations fields to form
	 *
	 * @param   \JForm  $form  The category form
	 *
	 * @return  void
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setTranslationFields(&$form)
	{
		$defLanguage = JFactory::getLanguage();
		$tag         = $defLanguage->getTag();
		$languages   = JLanguageHelper::getContentLanguages();

		$languages = array_filter($languages, function ($item) use ($tag){
			return ($item->lang_code != $tag);
		});

		if (!empty($languages))
		{
			// Language Tabs
			$spacer = htmlentities('<div class="container">');

			foreach ($languages as $language)
			{
				$spacer .= htmlentities('<a class="btn btn-primary margin-right-5" href="#jform_translations_' . str_replace('-', '_', $language->lang_code) . '_language_title-lbl">' . '<img src="' . JUri::root() . 'media/mod_languages/images/'. $language->image . '.gif" alt="'. $language->image . '"> ') . $language->title . htmlentities('</a>');
			}

			$spacer .= htmlentities('</div>');

			$spacerElement = new SimpleXMLElement('
				<field type="spacer" name="language_tab" label="' . $spacer . '" />
			');

			$form->setField($spacerElement, 'translations', true, 'translations');

			// Language Translation fields
			foreach ($languages as $language)
			{
				$spacer = htmlentities('<b>') . $language->title . htmlentities('</b>');

				$element = new SimpleXMLElement('
				<fields name="' . $language->lang_code . '">
					<field type="spacer" name="language_title" label="' . $spacer . '" />
					<field
						name="title"
						type="text"
						label="COM_SELLACIOUS_LISTING_TYPE_FIELD_NAME_LABEL"
						description="COM_SELLACIOUS_LISTING_TYPE_FIELD_NAME_DESC"
						class="inputbox"
					/>
				</fields>');

				$form->setField($element, 'translations', true, 'translations');
			}
		}
		else
		{
			$form->removeGroup('translations');
		}
	}
}
