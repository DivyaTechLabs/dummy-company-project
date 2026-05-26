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
use Sellacious\Access\AccessHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroup;

/**
 * Sellacious model
 *
 * @since  2.4.0
 */
class SellaciousModelRelatedProductGroup extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   JTable  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.0
	 */
	protected function canDelete($record)
	{
		$groupId = $record->get('id');
		$group   = RelatedGroup::getInstance($groupId);
		$allowed = AccessHelper::getAllowed('com_sellacious');

		$canDelete = $allowed->get('relatedproductgroup.delete') || ($allowed->get('relatedproductgroup.delete.own') && $group->created_by == JFactory::getUser()->id);
		$canDelete = !$group->protected && $canDelete;

		if ($canDelete && $group->isAssigned())
		{
			$this->setError(JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_ASSIGNED_DELETE_ERROR'));
			return false;
		}

		return $canDelete;
	}

	/**
	 * Method to test whether a record can be edited.
	 *
	 * @param   object $record A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since  2.4.0
	 */
	protected function canEditState($record)
	{
		$allowed = AccessHelper::getAllowed('com_sellacious');

		return $allowed->get('relatedproductgroup.edit.state');
	}

	/**
	 * Method to get the data that should be injected in the form.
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
		if (is_object($data) && !$data->id)
		{
			$me    = JFactory::getUser();
			$canDo = AccessHelper::getAllowed('com_sellacious');

			if (!$canDo->get('relatedproductgroup.edit'))
			{
				// If its a seller then automatically set the scope to that seller, otherwise it will be global
				$isSeller         = $this->helper->seller->is($me->id);
				$data->seller_uid = $isSeller ? $me->id : 0;
			}
		}

		parent::preprocessData($context, $data, $group);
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
	 * @since   2.4.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		parent::preprocessForm($form, $data, $group);

		$registry = new Registry($data);
		$canDo    = AccessHelper::getAllowed('com_sellacious');

		if ($registry->get('protected') == 1)
		{
			$form->setFieldAttribute('is_collection', 'readonly', true);
			$form->setFieldAttribute('seller_uid', 'disabled', true);
		}

		if (!$canDo->get('relatedproductgroup.edit'))
		{
			$form->setFieldAttribute('seller_uid', 'type', 'hidden');
			$form->setFieldAttribute('seller_uid', 'readonly', true);
		}
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array $data  The form data.
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		$dispatcher = JEventDispatcher::getInstance();

		/** @var SellaciousTableShopRule $table */
		$table = $this->getTable();
		$pk    = (!empty($data['id'])) ? $data['id'] : (int) $this->getState($this->getName() . '.id');
		$isNew = true;

		// Include the plugins for the on save events.
		JPluginHelper::importPlugin('sellacious');

		// Load the row if saving an existing category.
		if ($pk > 0)
		{
			$table->load($pk);
			$isNew = false;
		}

		// Alter the title for save as copy
		$task = $this->app->input->get('task');

		if ($task == 'save2copy')
		{
			list($title, $alias) = $this->generateNewTitle($data['parent_id'], $data['alias'], $data['title']);
			$data['title'] = $title;
			$data['alias'] = $alias;
		}
		elseif (!$isNew && isset($data['seller_uid']))
		{
			$group      = RelatedGroup::getInstance($pk);
			$isAssigned = $group->isAssigned();

			// Scope cannot be changed if the group has assignations
			if ($data['seller_uid'] != $group->seller_uid && $isAssigned)
			{
				$this->setError(JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_ASSIGNED_SCOPE_CHANGE_ERROR'));
				return false;
			}

			// Group cannot be set/unset as collection if it has assignations
			if ((bool) $data['is_collection'] !== $group->is_collection && $isAssigned)
			{
				$this->setError(JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_ASSIGNED_IS_COLLECTION_SET_ERROR'));
				return false;
			}
		}

		// Bind the data.
		$table->bind($data);

		// Check the data.
		$table->check();

		// Trigger the onBeforeSave event.
		$context = $this->option . '.' . $this->name;
		$dispatcher->trigger($this->event_before_save, array($context, &$table, $isNew));

		// Store the data.
		$table->store();

		// Trigger the onAfterSave event.
		$dispatcher->trigger($this->event_after_save, array($context, &$table, $isNew, $data));

		$this->setState($this->getName() . '.id', $table->get('id'));

		return true;
	}

	/**
	 * Method to return a single record. Joomla model doesn't use caching, we use.
	 *
	 * @param   int  $pk  (optional) The record id of desired item.
	 *
	 * @return  JObject
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItem($pk = null)
	{
		$me      = JFactory::getUser();
		$allowed = AccessHelper::getAllowed('com_sellacious');

		if ($item = parent::getItem($pk))
		{
			if (!$item->get('id'))
			{
				$canEdit = $allowed->get('relatedproductgroup.create');
			}
			else
			{
				$canEdit = $allowed->get('relatedproductgroup.edit') || ($allowed->get('relatedproductgroup.edit.own') && $item->get('created_by') == $me->id);
			}

			$item->set('can_edit', $canEdit);
		}

		return $item;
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
		$table = $this->getTable();

		foreach ($pks as $pk)
		{
			$table->reset();

			if ($table->load($pk))
			{
				if ($value == -2 && $table->get('protected') == 1)
				{
					throw new Exception(JText::sprintf('COM_SELLACIOUS_PROTECTED_RECORD_TRASH_ERROR', $table->get('title')));
				}
			}
		}

		return parent::publish($pks, $value);
	}
}
