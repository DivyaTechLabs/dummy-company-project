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

use Sellacious\Cache\Builder\FieldsCacheBuilder;
use Sellacious\Cache\CacheHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Management\BulkAction\CustomField\CustomFieldBulkActionAlphaNumSort as AlphaNumSort;
use Sellacious\Process\Cli;
use Sellacious\Process\ProcessLock;
use Sellacious\User\User;
use Sellacious\Utilities\Timer;

/**
 * Fields list controller class.
 */
class SellaciousControllerFields extends SellaciousControllerAdmin
{
	/**
	 * @var string
	 */
	protected $text_prefix = 'COM_SELLACIOUS_FIELDS';

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerAdmin
	 *
	 * @since   1.6.0
	 */
	public function __construct(array $config)
	{
		parent::__construct($config);

		$this->registerTask('setNotRequired', 'setRequired');
		$this->registerTask('setNotFilterable', 'setFilterable');
		$this->registerTask('setNotSortable', 'setSortable');
		$this->registerTask('setNotGlobal', 'setGlobal');
		$this->registerTask('setNotUnique', 'setUnique');
		$this->registerTask('enableAlphaNumSorting', 'setAlphaNumSorting');
		$this->registerTask('disableAlphaNumSorting', 'setAlphaNumSorting');
	}

	/**
	 * Proxy for getModel.
	 *
	 * @param  string  $name
	 * @param  string  $prefix
	 * @param  array   $config
	 *
	 * @return object
	 */
	public function getModel($name = 'Field', $prefix = 'SellaciousModel', $config = Array())
	{
		return parent::getModel($name, $prefix, array('ignore_request' => false));
	}

	/**
	 * Rebuild the nested set tree.
	 *
	 * @return  bool  False on failure or error, true on success.
	 *
	 * @since   1.6
	 */
	public function rebuild()
	{
		// Check for request forgeries
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$user    = User::getInstance();
		$allowed = $user->authorise('app.admin');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=fields', false));

		if (!$allowed)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'), 'error');

			return false;
		}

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
	 * Method to set required to the field.
	 *
	 * @return  boolean
	 *
	 * @since   1.6.0
	 */
	public function setRequired()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) == strtolower('setNotRequired') ? 'false' : 'true';

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		/** @var  SellaciousModelField  $model */
		$model = $this->getModel();
		$pks   = $model->setRequired($cid, $value);

		if (count($pks))
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_REQUIRED_SET_N_' . strtoupper($value), count($pks)));
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_REQUIRED_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Method to set global to the field.
	 *
	 * @return  boolean
	 *
	 * @since  2.4.0
	 */
	public function setGlobal()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) == strtolower('setNotGlobal') ? 0 : 1;
		$text  = strtolower($this->getTask()) == strtolower('setNotGlobal') ? 'false' : 'true';

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		/** @var  SellaciousModelField  $model */
		$model = $this->getModel();
		$pks   = $model->setGlobal($cid, $value);

		if (count($pks))
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_GLOBAL_SET_N_' . strtoupper($text), count($pks)));
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_GLOBAL_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Method to set field as unique.
	 *
	 * @return  boolean
	 *
	 * @since  2.4.0
	 */
	public function setUnique()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) == strtolower('setNotUnique') ? 0 : 1;
		$text  = strtolower($this->getTask()) == strtolower('setNotUnique') ? 'false' : 'true';

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		/** @var  SellaciousModelField  $model */
		$model = $this->getModel();
		$pks   = $model->setUnique($cid, $value);

		if (count($pks))
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_UNIQUE_SET_N_' . strtoupper($text), count($pks)));
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_UNIQUE_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Method to set filterable to the field.
	 *
	 * @return  boolean
	 *
	 * @since   1.6.0
	 */
	public function setFilterable()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) == strtolower('setNotFilterable') ? 0 : 1;

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		/** @var  SellaciousModelField  $model */
		$model = $this->getModel();
		$pks   = $model->setFilterable($cid, $value);

		if (count($pks))
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_FILTERABLE_SET_N_' . $value, count($pks)));
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_FILTERABLE_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Method to set sortable to the field.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function setSortable()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) == strtolower('setNotSortable') ? 0 : 1;

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		/** @var  SellaciousModelField  $model */
		$model = $this->getModel();
		$pks   = $model->setSortable($cid, $value);

		if (count($pks))
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_SORTABLE_SET_N_' . $value, count($pks)));
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_SORTABLE_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Enable/Disable alphanumeric sorting for values of Text type fields
	 *
	 * @return  boolean
	 *
	 * @since   2.5.2
	 */
	public function setAlphaNumSorting(): bool
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid   = $this->input->post->get('cid', array(), 'array');
		$value = strtolower($this->getTask()) === strtolower('disableAlphaNumSorting') ? 0 : 1;

		if (count($cid) === 0)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');

			return false;
		}

		$alphaSort      = new AlphaNumSort;
		$totalProcessed = $alphaSort->execute($cid, $value);

		if ($totalProcessed)
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_ALPHANUMERIC_SORTING_SET_N_' . $value, $totalProcessed));
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_ALPHANUMERIC_SORTING_SET_NONE'), 'warning');
		}

		return true;
	}

	/**
	 * Update the fields choice cache
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public function refreshCache()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		try
		{
			$lock = new ProcessLock('fields-cache');

			if ($lock->check())
			{
				throw new Exception('The process in already running');
			}

			$now     = JFactory::getDate();
			$config  = JFactory::getConfig();
			$path    = $config->get('tmp_path');
			$logDir  = "$path/fields-cache-logs/{$now->format('Y-m-d')}";
			$logfile = "sf-cache-{$now->format('His')}.log";

			if (!ConfigHelper::hasCli() || !ConfigHelper::hasExec())
			{
				$this->buildCache($lock, $logDir . '/' . $logfile);

				$this->setMessage(JText::_('COM_SELLACIOUS_FIELDS_CACHE_REBUILD_SUCCESS'));
			}
			else
			{
				$user     = JFactory::getUser();
				$executor = new Cli(JPATH_SELLACIOUS . '/cli/sellacious_fields_cache.php', $config->get('php_executable', 'php'));

				$executor->setOutputLog($logfile, $logDir);

				$pid = $executor->execute($user->id);

				$row = ['TS' => $now->format('Ymd-His'), 'PID' => $pid, 'LOG' => $logfile];

				file_put_contents($path . '/fields-cache.log', json_encode($row) . PHP_EOL, FILE_APPEND);

				$this->setMessage(JText::_('COM_SELLACIOUS_FIELDS_CACHE_STARTED'));
			}

			return true;
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}
	}

	/**
	 * Build the cache for all cache handlers.
	 * We'd soon load the handlers dynamically instead of hard-coding here
	 *
	 * @param   ProcessLock  $lock
	 * @param   string       $logPath
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	protected function buildCache($lock, $logPath)
	{
		// Remove the script time limit.
		@set_time_limit(0);

		ini_set('memory_limit', '5G');

		$lock->unlock(true)->lock();

		if ($logPath)
		{
			$timer = Timer::getInstance('fields-cache', $logPath);

			CacheHelper::setTimer($timer);
		}

		$builder = new FieldsCacheBuilder;

		$builder->build();

		$lock->unlock();
	}

	/**
	 * Check whether the cache process is running in the background
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	public function checkCacheAjax()
	{
		$lock = new ProcessLock('fields-cache');

		echo new JResponseJson($lock->check());

		jexit();
	}
}
