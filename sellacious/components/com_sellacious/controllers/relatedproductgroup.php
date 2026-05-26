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

use Sellacious\Access\AccessHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroup;
use Sellacious\Marketplace\CrossReference\RelatedGroupMigration;

/**
 * Controller class.
 *
 * @since   2.4.0
 */
class SellaciousControllerRelatedProductGroup extends SellaciousControllerForm
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since  2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_RELATEDPRODUCTGROUP';

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array $data An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function allowAdd($data = array())
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		return $canDo->get('relatedproductgroup.create');
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array   $data  An array of input data.
	 * @param   string  $key   The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($canDo->get('relatedproductgroup.edit'))
		{
			return true;
		}

		$group      = RelatedGroup::getInstance($data[$key]);
		$created_by = $group->created_by;

		return $canDo->get('relatedproductgroup.edit.own') && JFactory::getUser()->id == $created_by;
	}

	/**
	 * Method to cancel an edit.
	 *
	 * @param   string  $key  The name of the primary key of the URL variable.
	 *
	 * @return  boolean  True if access level checks pass, false otherwise.
	 *
	 * @since   2.4.0
	 */
	public function cancel($key = null)
	{
		if (parent::cancel($key))
		{
			$url = 'index.php?option=' . $this->option . '&view=' . $this->view_item . '&layout=close';
			$this->setRedirect($url);

			return true;
		}

		return false;
	}

	/**
	 * Migrate old related groups and their products into new tables
	 *
	 * @return   bool
	 *
	 * @since   2.4.0
	 */
	public function migrate()
	{
		$url = 'index.php?option=' . $this->option . '&view=' . $this->view_list . $this->getRedirectToListAppend();

		if (!AccessHelper::allow('core.admin'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUPS_MIGRATE_ERROR_ACCESS'), 'error');
			$this->setRedirect(JRoute::_($url, false));

			return false;
		}

		$migratedCount = RelatedGroupMigration::execute();
		$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_RELATEDPRODUCTGROUPS_MIGRATE_SUCCESS_COUNT', $migratedCount));

		if (!RelatedGroupMigration::isMigrationDue())
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUPS_MIGRATION_COMPLETE'));
		}

		$this->setRedirect(JRoute::_($url, false));

		return true;
	}

	/**
	 * Function that allows child controller access to model data
	 * after the data has been saved.
	 *
	 * @param   JModelLegacy  $model      The data model object
	 * @param   array         $validData  The validated data
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function postSaveHook(JModelLegacy $model, $validData = array())
	{
		$task = $this->getTask();
		$id   = $model->getState('relatedproductgroup.id');

		if ($task == 'apply')
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=relatedproductgroup&layout=apply&id=' . $id, false));
		}
		elseif ($task != 'save2copy')
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=relatedproductgroup&layout=close&id=' . $id, false));
		}

		parent::postSaveHook($model, $validData);
	}
}
