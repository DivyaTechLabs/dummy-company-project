<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

/**
 * Sellacious model.
 */
class SellaciousModelField extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canDelete($record)
	{
		return !$record->is_protected && $this->helper->access->check('field.delete');
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canEditState($record)
	{
		return $this->helper->access->check('field.edit.state');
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
	 * @since   1.6
	 */
	public function save($data)
	{
		// Initialise variables
		$dispatcher = JEventDispatcher::getInstance();
		$context    = $this->option . '.' . $this->name;

		/** @var SellaciousTableField $table */
		$table = $this->getTable();
		$pk    = (!empty($data['id'])) ? $data['id'] : (int) $this->getState($this->getName() . '.id');
		$isNew = true;

		// Include the plugins for the save events.
		JPluginHelper::importPlugin('sellacious');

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

		// Extract tags
		$tags = isset($data['tags']) ? $data['tags'] : array();

		$willRemoveValues = !$isNew && $table->type != $data['type'] && $data['type'] == 'number';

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

		// Reset xml cache if the record is modified
		$table->set('xml_cache', '');

		// Store the data.
		if (!$table->store())
		{
			$this->setError($table->getError());

			return false;
		}

		if ($willRemoveValues)
		{
			$db = JFactory::getDbo();

			$this->helper->field->deleteRecords(array(
				'list.from'  => '#__sellacious_field_values',
				'field_id'   => $table->id,
				'list.where' => ['field_value NOT REGEXP ' . $db->q('^[-+]?[0-9]*\.?[0-9]+([eE][-+]?[0-9]+)?$')], // Non-numeric values
			));
		}

		$this->helper->field->setTags($table->get('id'), $tags);

		// Save Translations if any
		$translations = isset($data['translations']) ? $data['translations'] : array();
		$this->helper->translation->saveTranslations($translations, $table->get('id'), 'sellacious_fields');

		// If a group's context is changed we need to update all fields downward.
		$this->inheritFrom($table);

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

		$this->setState($this->getName() . '.id', $table->get('id'));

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
	 * @since   3.1
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		// Modify only initial data and not form submitted data
		if (is_object($data))
		{
			if (isset($data->id))
			{
				$data->tags = $this->helper->field->getTags($data->id, true);

				// Load Translations to form
				$data->translations = $this->helper->translation->getTranslations($data->id, 'sellacious_fields');
			}
			else
			{
				$fieldContext = SellaciousModel::getInstance('Fields', 'SellaciousModel')->getState('filter.context', '');

				if ($fieldContext)
				{
					$data->context = $fieldContext;
				}
			}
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
	 * @since   1.6
	 * @throws  Exception if there is an error loading the form.
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$obj    = is_array($data) ? ArrayHelper::toObject($data) : $data;
		$params = new Registry(isset($obj->params) ? $obj->params : array());

		$form->setFieldAttribute('tags', 'group', 'product/physical;product/electronic');

		// Extend form for non-group type items.
		if (empty($obj->type) || $obj->type == 'fieldgroup')
		{
			$form->loadFile('field_group', false);

			if (empty($obj->context) || $obj->context != 'product')
			{
				$form->removeField('tags');
			}
		}
		else
		{
			$form->loadFile('field_fields', false);

			if ($obj->context == 'product')
			{
				if (!isset($obj->global) || !$obj->global)
				{
					$form->loadFile('field/product_categories', false);
					$form->setFieldAttribute('product_categories', 'field_id', $obj->id);
				}
			}
			else
			{
				$form->removeField('filterable');
				$form->removeField('sortable');
				$form->removeField('unique_within_context');
			}

			if (in_array($obj->context,  array('return', 'exchange', 'cancellation', 'shippingmethod')))
			{
				$form->loadFile('field/' . $obj->context, false);
			}

			if (isset($obj->is_protected) && $obj->is_protected)
			{
				$form->setValue('is_protected', 'basic', $obj->is_protected);
				$form->setFieldAttribute('alias', 'readonly', true);
				$form->setFieldAttribute('global', 'readonly', true);
			}
		}

		if ($obj->context != '')
		{
			$fieldContext = SellaciousModel::getInstance('Fields', 'SellaciousModel')->getState('filter.context', '');

			if ($obj->context == $fieldContext)
			{
				$form->setFieldAttribute('context', 'readonly', true);
			}

			$form->setFieldAttribute('parent_id', 'context', $obj->context);
		}

		// Prevent root item's parent change.
		if (isset($obj->parent_id) && $obj->parent_id == 0 && $obj->id > 0)
		{
			$form->setFieldAttribute('parent_id', 'type', 'hidden');
			$form->setFieldAttribute('parent_id', 'hidden', 'true');
		}

		// Show Translation fields
		$this->setTranslationFields($form);

		parent::preprocessForm($form, $data, $group);

		// Display prefix/suffix options at the end for product fields
		$allowedTypes = array('number', 'text', 'radio', 'list');

		if ($obj->context == 'product' && in_array($obj->type, $allowedTypes) && $params->get('multiple') != 'true')
		{
			$form->loadFile('field/product', false);
		}
	}

	/**
	 * Method to perform batch operations on an item or a set of items.
	 *
	 * @param   array  $commands  An array of commands to perform.
	 * @param   array  $pks       An array of item ids.
	 * @param   array  $contexts  An array of item contexts.
	 *
	 * @return  boolean  Returns true on success, false on failure.
	 *
	 * @since   12.2
	 */
	public function batch($commands, $pks, $contexts)
	{
		$pks = array_unique($pks);
		$pks = ArrayHelper::toInteger($pks);

		// Remove any values of zero.
		if ($null = array_search(0, $pks, true))
		{
			unset($pks[$null]);
		}

		if (empty($pks))
		{
			$this->setError(JText::_('JGLOBAL_NO_ITEM_SELECTED'));

			return false;
		}

		if (!empty($commands['fieldgroup']) && $group_id = intval($commands['fieldgroup']))
		{
			// Check that the item  exists and is a group.
			/** @var SellaciousTableField $table */
			$table = $this->getTable();

			if (!$table->load($group_id))
			{
				if ($error = $table->getError())
				{
					$this->setError($error);
				}
				else
				{
					$this->setError(JText::_('COM_SELLACIOUS_FIELD_ERROR_BATCH_MOVE_GROUP_NOT_FOUND'));
				}

				return false;
			}
			elseif ($table->get('type') != 'fieldgroup')
			{
				$this->setError(JText::_('COM_SELLACIOUS_FIELD_ERROR_BATCH_MOVE_GROUP_NOT_VALID'));

				return false;
			}

			$cmd = ArrayHelper::getValue($commands, 'move_copy', 'c');

			if ($cmd == 'c')
			{
				if (!$this->helper->access->check('field.create'))
				{
					$this->setError(JText::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_CREATE'));

					return false;
				}

				$result = $this->batchCopy($group_id, $pks, $contexts);

				if (is_array($result))
				{
					$pks = $result;
				}
				else
				{
					return false;
				}
			}
			elseif ($cmd == 'm')
			{

				if (!$this->helper->access->check('field.edit'))
				{
					$this->setError(JText::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_EDIT'));

					return false;
				}

				return $this->batchMove($group_id, $pks, $contexts);
			}
		}
		else
		{
			$this->setError(JText::_('JLIB_APPLICATION_ERROR_INSUFFICIENT_BATCH_INFORMATION'));

			return false;
		}

		// Rebuild the nested structure.
		$table->rebuild();

		// Clear the cache
		$this->cleanCache();

		return true;
	}

	/**
	 * Batch move fields to a new group or current.
	 *
	 * @param   integer  $value     The new category.
	 * @param   array    $pks       An array of row IDs.
	 * @param   array    $contexts  An array of item contexts.
	 *
	 * @return  mixed  An array of new IDs on success, boolean false on failure.
	 *
	 * @since   11.1
	 */
	protected function batchMove($value, $pks, $contexts)
	{
		while (!empty($pks))
		{
			/** @var SellaciousTableField $table */
			$table = $this->getTable();

			// Pop the next ID off the stack
			$pk = array_shift($pks);

			// Check that the row actually exists
			if (!$table->load($pk))
			{
				if ($error = $table->getError())
				{
					$this->setError($error);

					return false;
				}
				else
				{
					$this->setError(JText::sprintf('COM_SELLACIOUS_FIELD_ERROR_BATCH_MOVE_FIELD_NOT_FOUND', $pk));
					continue;
				}
			}
			elseif ($table->get('type') == 'fieldgroup')
			{
				$this->setError(JText::_('COM_SELLACIOUS_FIELD_ERROR_BATCH_MOVE_CANT_MOVE_GROUP'));
				continue;
			}

			// Alter the title & alias
			$data         = $this->generateNewTitle($value, $table->alias, $table->get('name'));
			$table->title = $data[0];
			$table->alias = $data[1];

			// New category ID
			$table->parent_id = $value;

			// Set the new location in the tree for the node.
			$table->setLocation($value, 'last-child');

			// Check the row.
			if (!$table->check())
			{
				$this->setError($table->getError());

				return false;
			}

			// Store the row.
			if (!$table->store())
			{
				$this->setError($table->getError());

				return false;
			}
		}

		// Clean the cache
		$this->cleanCache();

		return true;
	}

	/**
	 * Batch copy items to a new category or current.
	 *
	 * @param   integer  $value     The new category.
	 * @param   array    $pks       An array of row IDs.
	 * @param   array    $contexts  An array of item contexts.
	 *
	 * @return  mixed  An array of new IDs on success, boolean false on failure.
	 *
	 * @since   11.1
	 */
	protected function batchCopy($value, $pks, $contexts)
	{
		if (!$this->helper->access->check('field.create'))
		{
			$this->setError(JText::_('JLIB_APPLICATION_ERROR_BATCH_CANNOT_CREATE'));

			return false;
		}

		$newIds = array();

		// Parent exists so we let's proceed
		while (!empty($pks))
		{
			/** @var SellaciousTableField $table */
			$table = $this->getTable();

			// Pop the first ID off the stack
			$pk = array_shift($pks);

			// Check that the row actually exists
			if (!$table->load($pk))
			{
				if ($error = $table->getError())
				{
					// Fatal error
					$this->setError($error);

					return false;
				}
				else
				{
					// Not fatal error
					$this->setError(JText::sprintf('COM_SELLACIOUS_FIELD_ERROR_BATCH_MOVE_FIELD_NOT_FOUND', $pk));

					continue;
				}
			}
			elseif ($table->get('type') == 'fieldgroup')
			{
				$this->setError(JText::_('COM_SELLACIOUS_FIELD_ERROR_BATCH_MOVE_CANT_MOVE_GROUP'));

				continue;
			}

			// Alter the title & alias
			$data         = $this->generateNewTitle($value, $table->alias, $table->get('title'));
			$table->title = $data[0];
			$table->alias = $data[1];

			// Reset the ID because we are making a copy
			$table->id = 0;

			// New category ID
			$table->parent_id = $value;

			// Set the new location in the tree for the node.
			$table->setLocation($value, 'last-child');

			// Check the row.
			if (!$table->check())
			{
				$this->setError($table->getError());

				return false;
			}

			// Store the row.
			if (!$table->store())
			{
				$this->setError($table->getError());

				return false;
			}

			// Get the new item ID
			$newId = $table->get('id');

			// Add the new ID to the array
			$newIds[] = $newId;
		}

		// Clean the cache
		$this->cleanCache();

		return $newIds;
	}

	/**
	 * Inherit field context value from the selected group
	 *
	 * @param  SellaciousTableField $table
	 *
	 * @return  void
	 */
	private function inheritFrom($table)
	{
		if ($table->get('type') == 'fieldgroup')
		{
			$db    = $this->_db;
			$query = $db->getQuery(true);

			$query->update($table->getTableName())
				->set('context = ' . $db->q($table->get('context')))
				->where('parent_id = ' . $db->q($table->get('id')));

			$db->setQuery($query);
			$db->execute();
		}
	}

	/**
	 * Set required state for field
	 *
	 * @param   array  $pks  An array of row IDs.
	 * @param   int    $value
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function setRequired($pks, $value)
	{
		$pkIds = array();

		foreach ($pks as $i => $pk)
		{
			try
			{
				if (!$this->helper->field->count(array('id' => $pk)))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_FIELD_NOT_FOUND'));
				}
				/** @var SellaciousTableField $table */
				$table = $this->getTable();

				$data  = array('id' => $pk);

				$table->load($data);
				$table->bind($data);
				$table->set('required', $value);
				$table->store();

				$pkIds[] = $table->get('id');
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return $pkIds;
	}

	/**
	 * Set global state for field
	 *
	 * @param   array  $pks  An array of row IDs.
	 * @param   int    $value
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setGlobal($pks, $value)
	{
		$pkIds = array();

		foreach ($pks as $i => $pk)
		{
			try
			{
				if (!$this->helper->field->count(array('id' => $pk)))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_FIELD_NOT_FOUND'));
				}
				/** @var SellaciousTableField $table */
				$table = $this->getTable();

				$data  = array('id' => $pk);

				$table->load($data);
				$table->bind($data);
				$table->set('global', $value);
				$table->store();

				$pkIds[] = $table->get('id');
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return $pkIds;
	}

	/**
	 * Set unique state for field
	 *
	 * @param   array  $pks  An array of row IDs.
	 * @param   int    $value
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setUnique($pks, $value)
	{
		$pkIds = array();

		foreach ($pks as $i => $pk)
		{
			try
			{
				if (!$this->helper->field->count(array('id' => $pk)))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_FIELD_NOT_FOUND'));
				}
				/** @var SellaciousTableField $table */
				$table = $this->getTable();

				$data  = array('id' => $pk);

				$table->load($data);
				$table->bind($data);
				$table->set('unique_within_context', $value);
				$table->store();

				$pkIds[] = $table->get('id');
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return $pkIds;
	}

	/**
	 * Set filterable state for field
	 *
	 * @param   array  $pks  An array of row IDs.
	 * @param   int    $value
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function setFilterable($pks, $value)
	{
		$pkIds      = array();
		$dispatcher = $this->helper->core->loadPlugins('sellacious');
		$context    = $this->option . '.' . $this->name;
		
		$dispatcher->trigger('onBeforeSetFilterable', array($context, &$pks));

		foreach ($pks as $i => $pk)
		{
			try
			{
				if (!$this->helper->field->count(array('id' => $pk)))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_FIELD_NOT_FOUND'));
				}
				/** @var SellaciousTableField $table */
				$table = $this->getTable();

				$data  = array('id' => $pk);

				$table->load($data);
				$table->bind($data);
				$table->set('filterable', $value);
				$table->store();

				$pkIds[] = $table->get('id');
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return $pkIds;
	}

	/**
	 * Set sortable state for field
	 *
	 * @param   array  $pks  An array of row IDs.
	 * @param   int    $value
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.1
	 */
	public function setSortable($pks, $value)
	{
		$pkIds      = array();
		$dispatcher = $this->helper->core->loadPlugins('sellacious');
		$context    = $this->option . '.' . $this->name;

		$dispatcher->trigger('onBeforeSetSortable', array($context, &$pks));

		foreach ($pks as $i => $pk)
		{
			try
			{
				if (!$this->helper->field->count(array('id' => $pk)))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_FIELD_NOT_FOUND'));
				}
				/** @var SellaciousTableField $table */
				$table = $this->getTable();

				$data  = array('id' => $pk);

				$table->load($data);
				$table->bind($data);
				$table->set('sortable', $value);
				$table->store();

				$pkIds[] = $table->get('id');
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return $pkIds;
	}

	/**
	 * Method to translations fields to form
	 *
	 * @param   \JForm  $form  The category form
	 *
	 * @return  void
	 * @throws  Exception
	 *
	 * @since   1.6.0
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
						label="COM_SELLACIOUS_FIELD_FIELD_NAME_LABEL"
						description="COM_SELLACIOUS_FIELD_FIELD_NAME_DESC"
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

	/**
	 * Ajax query suggestion list
	 *
	 * @param   string  $key      Searched key
	 * @param   array   $ids      The preselected Ids
	 * @param   array   $offset   Search result list offset and Max number of result items to return
	 * @param   array   $options  Array of options
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function suggest($key, $ids = null, $offset = null, $options = array())
	{
		// Options
		$showAll  = ArrayHelper::getValue($options, 'show_all', false);
		$tags     = ArrayHelper::getValue($options, 'tags', false);
		$contexts = ArrayHelper::getValue($options, 'contexts', array());
		$global   = ArrayHelper::getValue($options, 'global', false);
		$filledBy = ArrayHelper::getValue($options, 'filled_by', '');
		$lang     = JFactory::getLanguage()->getTag();

		$filters = array(
			'list.select' => 'a.id, a.title, a.required, a.filterable, a.sortable, a.type, a.params, g.title as group_title',
			'list.join'   => array(
				array('left', '#__sellacious_fields g ON g.id = a.parent_id AND a.parent_id > 1')
			),
			'list.where'  => array( 'a.level > 0'),
			'list.group'  => 'a.id',
			'list.order'  => 'g.title, a.title',
		);

		if ($offset && is_array($offset) && isset($offset[1]))
		{
			$filters['list.start'] = (int) $offset[0];
			$filters['list.limit'] = (int) $offset[1];
		}

		if ($ids)
		{
			$filters['id'] = $ids;
		}

		if (strlen($key))
		{
			$match = $this->_db->q('%' . $this->_db->escape($key) . '%', false);

			$filters['list.where'][] = 'a.title LIKE ' . $match;
		}

		if (!$showAll)
		{
			$filters['list.where'][] = 'a.state = 1';
		}

		if (count($contexts))
		{
			$where = '((';

			if (!$showAll)
			{
				$where .= 'g.state = 1 AND ';
			}

			$where .= ' g.context IN (' . implode(', ', $this->_db->q($contexts)) . ')) ';
			$where .= 'OR (a.type != ' . $this->_db->q('fieldgroup') . ' AND a.context IN (' . implode(', ', $this->_db->q($contexts)) . ')))';

			$filters['list.where'][] = $where;
		}

		$filters['list.where'][] = 'a.global = ' . (int) $global;

		try
		{
			$items   = array();
			$results = $this->helper->field->loadObjectList($filters, 'id');

			foreach ($results as $key => $result)
			{
				$this->helper->translation->translateValue($result->id, 'sellacious_fields', 'title', $result->title, $lang);

				$option              = new stdClass;
				$option->id          = $result->id;
				$option->field_title = $result->title;
				$option->required    = $result->required;
				$option->filterable  = $result->filterable;
				$option->sortable    = $result->sortable;
				$option->type        = $result->type;
				$option->params      = json_decode($result->params, true);

				if ($result->group_title)
				{
					$format        = '%s / %s (%s)';
					$option->title = sprintf($format, $result->group_title, $result->title, $result->type);
				}
				else
				{
					$format        = '%s (%s)';
					$option->title = sprintf($format, $result->title, $result->type);
				}

				if ($tags)
				{
					$tags_o = $this->helper->field->getTags($result->id);

					if (count($tags_o))
					{
						$titles = ArrayHelper::getColumn($tags_o, 'tag_title');

						$option->title = sprintf('%s : %s', implode(', ', $titles), $option->text);
					}
				}

				$params = new Registry($result->params);

				if (!$filledBy || $params->get('filled_by', 'customer') == $filledBy)
				{
					$items[$key] = $option;
				}
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			$items = array();
		}

		return $items;
	}

	/**
	 * Method to change the published state of one or more records.
	 *
	 * @param   array    &$pks    A list of the primary keys to change.
	 * @param   integer   $value  The value of the published state.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function publish(&$pks, $value = 1)
	{
		if ($value == -2)
		{
			$is_protected = $this->helper->field->loadColumn(array('list.select' => 'a.is_protected', 'id' => $pks));

			if (in_array(1, $is_protected))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_FIELD_FIELD_IS_PROTECTED_TRASH_ERROR'));
			}
		}

		return parent::publish($pks, $value);
	}
}
