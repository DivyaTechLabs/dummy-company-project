<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access to this file
defined('_JEXEC') or die('Restricted access');

use Sellacious\Cache\CacheHelper;
use Sellacious\Process\ProcessLock;
use Sellacious\SEO\Indexing\UrlIndexHelper;
use Sellacious\Utilities\Timer;

/**
 * Class to handle URL index build
 *
 * @since   2.4.4
 */
class SeoCliControllerUrlindexer extends BaseCliController
{
	/**
	 * Constructor to register tasks
	 *
	 * @param   JApplicationCli  $app  The application instance
	 *
	 * @since   2.4.4
	 */
	public function __construct(JApplicationCli $app)
	{
		parent::__construct($app);

		$this->registerTask('index', 'index');
	}

	/**
	 * Build the URL index.
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   2.4.4
	 *
	 */
	public function index()
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');

		$processLock = new ProcessLock('url-index');

		$force = $this->app->input->getBool('force', false);

		$processLock->unlock($force);

		$processLock->lock();

		// Do the business stuff
		$this->app->out('Initializing index rebuild…');

		$this->app->out('Running index rebuild…');

		$timer = Timer::getInstance('url-index');

		CacheHelper::setTimer($timer);

		$s = microtime(true);

		$indexers = json_decode($this->app->input->getString('indexers', ''));

		try
		{
			$builder = UrlIndexHelper::getInstance();

			if (is_array($indexers) && count($indexers) > 0)
			{
				foreach ($indexers as $indexer)
				{
					$builder->addIndexer($indexer);
				}

				$builder->build(false, true);
			}
			else
			{
				$builder->build(false, false);
			}
		}
		catch (Exception $e)
		{
			$processLock->unlock();

			throw new Exception($e->getMessage(), $e->getCode(), $e);
		}

		$d = microtime(true) - $s;

		$this->app->out('Index rebuild finished in ' . $d . ' seconds.');

		// Only release lock if locked by me, allow other forced job to keep running
		$processLock->unlock();
	}
}
