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

use Joomla\Utilities\ArrayHelper;
use Sellacious\User\User;

/**
 * Categories list controller class
 *
 * @since   1.0.0
 */
class SellaciousControllerCategories extends SellaciousControllerAdmin
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since   1.0.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_CATEGORIES';

	/**
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerForm
	 *
	 * @since   2.4.1
	 */
	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->registerTask('trashwop', 'publish');
		$this->registerTask('unpublishwop', 'publish');
		$this->registerTask('deletewop', 'delete');
	}

	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  object  The model.
	 *
	 * @since   1.0.0
	 */
	public function getModel($name = 'Category', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Rebuild the nested set tree.
	 *
	 * @return  bool  False on failure or error, true on success.
	 *
	 * @since   1.0.0
	 */
	public function rebuild()
	{
		// Check for request forgeries
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$user    = User::getInstance();
		$allowed = $user->authorise('app.admin');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=categories', false));

		if (!$allowed)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), 'error');

			return false;
		}

		/** @var  SellaciousModelCategory  $model */
		$model = $this->getModel();

		if ($model->rebuild())
		{
			$this->setMessage(JText::_($this->text_prefix . '_REBUILD_SUCCESS'));

			return true;
		}
		else
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_REBUILD_FAILURE', $model->getError()), 'error');

			return false;
		}
	}

	/**
	 * Method to set the default category for a category type.
	 *
	 * @since   1.0.0
	 */
	public function setDefault()
	{
		// Check for request forgeries
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		// Initialise variables.
		$pks = $this->input->post->get('cid', array(), 'array');

		$this->setRedirect('index.php?option=com_sellacious&view=categories');

		try
		{
			$pks = ArrayHelper::toInteger($pks);

			if (empty($pks))
			{
				throw new Exception(500, JText::_('COM_SELLACIOUS_CATEGORIES_NO_ITEM_SELECTED'));
			}

			// Pop off the first element.
			$id    = array_shift($pks);
			$model = $this->getModel();

			$model->setDefault($id);

			$this->setMessage(JText::_('COM_SELLACIOUS_CATEGORIES_DEFAULT_SET'));
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return true;
	}

	/**
	 * Method to set the default category for a category type.
	 *
	 * @return   bool
	 *
	 * @since    1.5.2
	 */
	public function syncMenus()
	{
		// Check for request forgeries
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$allowed = $this->helper->access->check('category.rebuild');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=categories', false));

		if (!$allowed)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), 'error');

			return false;
		}

		try
		{
			$this->helper->category->syncMenu();

			$this->setMessage(JText::_('COM_SELLACIOUS_CATEGORIES_MENU_CREATED_SUCCESS'));

			return true;
		}
		catch (Exception $e)
		{
			$this->setMessage(JText::sprintf('COM_SELLACIOUS_CATEGORIES_MENU_CREATED_FAILURE', $e->getMessage()), 'error');

			return false;
		}
	}

	/**
	 * Method to delete a list of items
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function delete()
	{
		// Check for request forgeries
		JSession::checkToken() or die(JText::_('JINVALID_TOKEN'));

		$cid       = $this->input->get('cid', array(), 'array');
		$data      = array('delete' => false, 'deletewop' => true);
		$task      = $this->getTask();
		$skipItems = ArrayHelper::getValue($data, $task, true, 'boolean');

		if (empty($cid))
		{
			try
			{
				$this->app->enqueueMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), JLog::WARNING, 'jerror');
			}
			catch (RuntimeException $exception)
			{
				$this->app->enqueueMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');
			}
		}
		else
		{
			// Get the model.
			$model = $this->getModel();

			// Make sure the item ids are integers
			$cid = ArrayHelper::toInteger($cid);

			// Delete the items.
			try
			{
				$model->delete($cid, $skipItems);

				$errors      = $model->getErrors();
				$messageType = 'message';

				if ($errors)
				{
					$messageType = 'error';
					$nText       = $this->text_prefix . ($skipItems ? '_N_ITEMS_FAILED_DELETING_WOP' : '_N_ITEMS_FAILED_DELETING');
				}
				else
				{
					$nText = $this->text_prefix . ($skipItems ? '_N_ITEMS_DELETED_WOP' : '_N_ITEMS_DELETED');
				}

				$this->setMessage(JText::plural($nText, count($cid)), $messageType);
			}
			catch (Exception $e)
			{
				$this->setMessage($e->getMessage(), 'error');
			}
		}

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}

	/**
	 * Method to publish a list of items
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function publish()
	{
		// Check for request forgeries
		$this->checkToken();

		// Get items to publish from the request.
		$cid   = $this->input->get('cid', array(), 'array');
		$data  = array('publish' => 1, 'unpublish' => 0, 'archive' => 2, 'trash' => -2, 'trashwop' => -2, 'report' => -3, 'unpublishwop' => 0);
		$task  = $this->getTask();
		$value = ArrayHelper::getValue($data, $task, 0, 'int');

		$opts      = array('trash' => false, 'trashwop' => true, 'unpublish' => false, 'unpublishwop' => true);
		$skipItems = ArrayHelper::getValue($opts, $task, true, 'boolean');

		if (empty($cid))
		{
			JLog::add(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), JLog::WARNING, 'jerror');
		}
		else
		{
			// Get the model.
			$model = $this->getModel();

			// Make sure the item ids are integers
			$cid = ArrayHelper::toInteger($cid);

			// Publish the items.
			try
			{
				$model->publish($cid, $value, $skipItems);

				$errors = $model->getErrors();
				$ntext  = null;

				if ($value === 1)
				{
					if ($errors)
					{
						$msg = JText::plural($this->text_prefix . '_N_ITEMS_FAILED_PUBLISHING', count($cid));

						JFactory::getApplication()->enqueueMessage($msg, 'error');
					}
					else
					{
						$ntext = $this->text_prefix . '_N_ITEMS_PUBLISHED';
					}
				}
				elseif ($value === 0)
				{
					$ntext = $this->text_prefix . ($task == 'unpublishwop' ? '_N_ITEMS_UNPUBLISHED_WOP' : '_N_ITEMS_UNPUBLISHED');
				}
				elseif ($value === 2)
				{
					$ntext = $this->text_prefix . '_N_ITEMS_ARCHIVED';
				}
				else
				{
					$ntext = $this->text_prefix . ($task == 'trashwop' ? '_N_ITEMS_TRASHED_WOP' : '_N_ITEMS_TRASHED');
				}

				if ($ntext !== null)
				{
					$this->setMessage(JText::plural($ntext, count($cid)));
				}
			}
			catch (Exception $e)
			{
				$this->setMessage($e->getMessage(), 'error');
			}
		}

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}
}
