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

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\CacheHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Management\BulkAction\Products\ProductsBulkActionStatusChange;
use Sellacious\Management\BulkAction\Products\ProductsBulkActionTrashCleanup;
use Sellacious\Utilities\Timer;

/**
 * Products list controller class.
 *
 * @since   1.0.0
 */
class SellaciousControllerProducts extends SellaciousControllerAdmin
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since   1.0.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_PRODUCTS';

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerAdmin
	 *
	 * @since   1.0.0
	 */
	public function __construct(array $config)
	{
		parent::__construct($config);

		$this->registerTask('pending','publish');
		$this->registerTask('disapprove', 'publish');
		$this->registerTask('unlinkTrashedCategories', 'unlinkCategories');
		$this->registerTask('unlinkDeletedCategories', 'unlinkCategories');
		$this->registerTask('unpublishToTrash', 'changeState');
	}

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name
	 * @param   string  $prefix
	 * @param   null    $config
	 *
	 * @return  object
	 *
	 * @since   1.0.0
	 */
	public function getModel($name = 'Product', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Duplicate selected products
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	public function duplicate()
	{
		$this->checkToken('request');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=products', false));

		try
		{
			/** @var  SellaciousModelProduct  $model */
			$cid   = $this->input->get('cid', array(), 'array');
			$cid   = ArrayHelper::toInteger($cid);
			$model = $this->getModel();
			$canDo = AccessHelper::getAllowed('com_sellacious');

			if (!$canDo->some(array('product.create', 'product.create.own')))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$new = array();

			foreach ($cid as $id)
			{
				$new[$id] = $model->duplicate($id);
			}

			$this->setMessage(JText::plural('COM_SELLACIOUS_PRODUCT_DUPLICATE_SUCCESS', count($new)));
		}
		catch (Exception $e)
		{
			$this->setMessage(JText::sprintf('COM_SELLACIOUS_PRODUCT_DUPLICATE_FAILURE_ERROR', $e->getMessage()), 'error');

			return false;
		}

		return true;
	}

	/**
	 * Update the products cache
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function refreshCache()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		try
		{
			if (CacheHelper::isRunning())
			{
				throw new Exception('Indexing process in already running');
			}

			$now     = JFactory::getDate();
			$ts      = $now->format('Ymd-His');
			$config  = JFactory::getConfig();
			$logfile = $config->get('tmp_path') . '/cache-logs/' . $now->format('Y-m-d') . '/s-cache-' . $now->format('His') . '.log';
			$history = $config->get('tmp_path') . '/s-cache.log';

			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$user = JFactory::getUser();
				$pid  = CacheHelper::executeCli($logfile, (int) $user->id);

				if ($pid)
				{
					$entry = array('TS' => $ts, 'PID' => $pid, 'LOG' => basename($logfile));

					file_put_contents($history, json_encode($entry) . PHP_EOL, FILE_APPEND);

					$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_CACHE_STARTED'));

					return true;
				}
				else
				{
					$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_CACHE_START_FAILED'));

					return false;
				}
			}
			else
			{
				set_time_limit(0);

				CacheHelper::setTimer(Timer::getInstance('s-cache', $logfile));

				CacheHelper::buildCache(true);

				$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_CACHE_REBUILD_SUCCESS'));

				return true;
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}
	}

	/**
	 * AJAX method to refresh a part of products cache
	 *
	 * @since   1.7.0
	 */
	public function refreshCacheAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$key = $this->input->get('key');

			if (!$key)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTS_REFRESH_KEY_MISSING'));
			}

			// Todo: refresh ratings cache for all products

			echo new JResponseJson('');
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Update the products jcache
	 *
	 * @since   2.6.2
	 */
	public function refreshJCache()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$this->helper->product->getCachedCounts(true);

		$this->getModel('Products')->getItems(true);

		$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_PRODUCTS_JCACHE_REBUILD_SUCCESS'));
	}

	/**
	 * Method to publish a list of items
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function publish()
	{
		// Check for request forgeries
		JSession::checkToken() or die(JText::_('JINVALID_TOKEN'));

		// Get items to publish from the request.
		$cid = $this->input->get('cid', array(), 'array');
		$data = array('publish' => 1, 'unpublish' => 0, 'archive' => 2, 'trash' => -2, 'pending' => -1, 'disapprove' => -3);
		$task = $this->getTask();
		$value = ArrayHelper::getValue($data, $task, 0, 'int');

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
				$result = $model->publish($cid, $value);
				$errors = $model->getErrors();
				$nText  = null;

				if ($result)
				{
					if ($value === 1)
					{
						if ($errors)
						{
							$this->app->enqueueMessage(JText::plural($this->text_prefix . '_N_ITEMS_FAILED_PUBLISHING', count($cid)), 'error');
						}
						else
						{
							$nText = $this->text_prefix . '_N_ITEMS_PUBLISHED';
						}
					}
					elseif ($value === 0)
					{
						$nText = $this->text_prefix . '_N_ITEMS_UNPUBLISHED';
					}
					elseif ($value === 2)
					{
						$nText = $this->text_prefix . '_N_ITEMS_ARCHIVED';
					}
					elseif ($value === -1)
					{
						$nText = $this->text_prefix . '_N_ITEMS_PENDING_APPROVAL';
					}
					elseif ($value === -3)
					{
						$nText = $this->text_prefix . '_N_ITEMS_DISAPPROVED';
					}
					else
					{
						$nText = $this->text_prefix . '_N_ITEMS_TRASHED';
					}

					if ($nText !== null)
					{
						$this->setMessage(JText::plural($nText, count($cid)));
					}
				}

			}
			catch (Exception $e)
			{
				$this->setMessage($e->getMessage(), 'error');
			}
		}

		$extension = $this->input->get('extension');
		$extensionURL = $extension ? '&extension=' . $extension : '';
		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list . $extensionURL, false));
	}

	/**
	 * Unlink deleted categories from products
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function unlinkCategories()
	{
		// Check for request forgeries
		JSession::checkToken() or die(JText::_('JINVALID_TOKEN'));

		// Get items to publish from the request.
		$cid    = $this->input->get('cid', array(), 'array');
		$values = array('unlinkDeletedCategories' => null, 'unlinkTrashedCategories' => -2);
		$task   = $this->getTask();
		$value  = ArrayHelper::getValue($values, $task, null, 'int');

		if (empty($cid))
		{
			JLog::add(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), JLog::WARNING, 'jerror');
		}
		else
		{
			/** @var SellaciousModelProduct $model */
			$model = $this->getModel();

			// Make sure the item ids are integers
			$cid = ArrayHelper::toInteger($cid);

			// Attempt unlink.
			try
			{
				$result = $model->unlinkCategories($cid, $value);
				$errors = $model->getErrors();

				if ($result)
				{
					if ($errors)
					{
						$this->app->enqueueMessage(JText::plural($this->text_prefix . '_N_ITEMS_FAILED_UNLINKING_CATEGORIES', count($cid)), 'error');
					}
					else
					{
						$this->app->enqueueMessage(JText::plural($this->text_prefix . '_N_ITEMS_UNLINKED_CATEGORIES', count($cid)));
					}
				}
			}
			catch (Exception $e)
			{
				$this->setMessage($e->getMessage(), 'error');
			}
		}

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}

	/**
	 * Method to delete products that are in trash
	 *
	 * @return  void
	 *
	 * @since  2.5.2
	 */
	public function trashCleanup()
	{
		try
		{
			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				ProductsBulkActionTrashCleanup::executeCli(JFactory::getUser()->id);
			}
			else
			{
				ProductsBulkActionTrashCleanup::executeProcess(false);
			}
		}
		catch (Exception $e)
		{
			$this->setMessage(JText::sprintf('COM_SELLACIOUS_PRODUCTS_BULK_ACTIONS_TRASH_CLEANUP_ERROR', $e->getMessage()), 'error');
		}

		$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_BULK_ACTIONS_TRASH_CLEANUP_SUCCESS'));

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}

	/**
	 * Method to change state of products from one to another
	 *
	 * @return  void
	 *
	 * @since  2.5.2
	 */
	public function changeState()
	{
		$fromStatus = 0;
		$toStatus   = 0;
		$task       = $this->getTask();

		if ($task === 'unpublishToTrash')
		{
			$toStatus = -2;
		}

		if ($fromStatus === $toStatus)
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_PRODUCTS_BULK_ACTIONS_CHANGE_STATUS_ERROR'));
		}

		try
		{
			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				ProductsBulkActionStatusChange::executeCli(JFactory::getUser()->id, $fromStatus, $toStatus);
			}
			else
			{
				ProductsBulkActionStatusChange::executeProcess(false, $fromStatus, $toStatus);
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
		}

		$this->setMessage(JText::_('COM_SELLACIOUS_PRODUCTS_BULK_ACTIONS_CHANGE_STATUS_SUCCESS'));

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}
}
