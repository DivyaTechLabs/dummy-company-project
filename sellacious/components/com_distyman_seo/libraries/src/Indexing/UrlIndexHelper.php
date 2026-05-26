<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Indexing;

use Exception;
use JFactory;
use Sellacious\Process\Cli;
use Sellacious\Process\ProcessLock;

/**Helper class to handle URL index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class UrlIndexHelper
{
	/**
	 * A UrlIndexHelper instance
	 *
	 * @var    UrlIndexHelper
	 *
	 * @since  2.4.4
	 */
	protected static $instance;

	/**
	 * List of indexers queued for build
	 *
	 * @var    string[]
	 *
	 * @since  2.4.4
	 */
	protected $indexerQueue = [];

	/**
	 * Method to get a UrlIndexHelper instance
	 *
	 * @return  UrlIndexHelper
	 *
	 * @since   2.4.4
	 */
	public static function getInstance()
	{
		if (!isset(self::$instance))
		{
			self::$instance = new UrlIndexHelper;
		}

		return self::$instance;
	}

	/**
	 * Method to add an indexer to the queue
	 *
	 * @param   string  $indexer  The indexer name
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function addIndexer($indexer)
	{
		$this->indexerQueue[] = $indexer;
	}

	/**
	 * Method to full build the url index
	 *
	 * @param   bool     $force       Whether to forcefully shutdown existing cache process and restart
	 * @param   boolean  $queuedOnly  Flag to indicate if only queued indexers should be indexed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function build($force, $queuedOnly = false)
	{
		if ($queuedOnly && count($this->indexerQueue) === 0)
		{
			return;
		}

		// Remove the script time limit.
		@set_time_limit(0);

		ini_set('memory_limit', '5G');
		jimport('joomla.filesystem.folder');

		$processLock = new ProcessLock('url-index');

		$processLock->unlock($force);

		$processLock->lock();

		$builder = UrlIndexBuilder::getInstance();

		if ($queuedOnly)
		{
			$builder->build($this->indexerQueue);
		}
		else
		{
			$builder->build();
		}

		$builder->writeLog();

		$processLock->unlock();
	}

	/**
	 *  Method to queue the cli based URL index builder to run in the background
	 *
	 * @param   int      $userId      The masked joomla/sellacious user as which the process will be run
	 * @param   boolean  $queuedOnly  Flag to indicate if only queued indexers should be indexed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function executeCli($userId, $queuedOnly = false)
	{
		if ($queuedOnly && count($this->indexerQueue) === 0)
		{
			return;
		}

		$now        = JFactory::getDate();
		$config     = JFactory::getConfig();
		$logfileDir = $config->get('tmp_path') . '/cache-logs/' . $now->format('Y-m-d');
		$logfile    = 'url-index-' . $now->format('His') . '.log';
		$executable = $config->get('php_executable', 'php');
		$script     = JPATH_SELLACIOUS . '/cli/com_distyman_seo/sellacious_seo.php';

		$executor = new Cli($script, $executable);

		$executor->setOutputLog($logfile, $logfileDir);

		$params = ['task' => 'urlindexer.index'];

		if ($queuedOnly)
		{
			$params['indexers'] = json_encode($this->indexerQueue);
		}

		$executor->execute($userId, $params);
	}
}
