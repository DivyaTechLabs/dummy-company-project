<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Sellacious\Cache\Builder\CategoryProductsCacheBuilder;
use Sellacious\Cache\Builder\ProductsCacheBuilder;
use Sellacious\Cache\CacheHelper;
use Sellacious\Exception\ProcessAbortedException;
use Sellacious\Media\MediaCleanup;
use Sellacious\Process\ProcessLock;
use Sellacious\Utilities\Timer;

/**
 * Sellacious Cache CLI.
 *
 * This is a command-line script to help with sellacious products cache building.
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

/**
 * A command line cron job to run the Sellacious products cache.
 *
 * @since   1.6.1
 */
class SellaciousCacheCli extends SellaciousCliApplication
{
	/**
	 * Process lock instance
	 *
	 * @var   ?ProcessLock
	 *
	 * @since   2.5.4
	 */
	protected ?ProcessLock $lock = null;

	/**
	 * Category ID for category-specific caching
	 *
	 * @var   int|string|null
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected $category_id = null;

	/**
	 * Entry point for CLI script
	 *
	 * @return  void
	 *
	 * @since   1.6.1
	 */
	public function doExecute()
	{
		$this->out();
		$this->out('Sellacious Products Cache Cli');
		$this->out('=============================');

		$this->category_id = (int) $this->input->get('category_id', 0) ?: null;

		if ($this->category_id)
		{
			$this->out("Processing products for category_id: $this->category_id");
		}
		else
		{
			$this->out('Processing all products');
		}

		$this->out();
		$this->out('Initializing products cache rebuild…');

		$this->lock = new ProcessLock('s-cache');

		if ($this->initialiseCache())
		{
			$this->out('Running products cache rebuild…');

			$this->buildCache();
		}
		else
		{
			$this->out('Could not acquire system lock for products cache rebuild. Another process is already running.');
		}

		$this->lock->unlock();

		$this->out('EOF');
		$this->out();
	}

	/**
	 * Initialise and prepare environment for cache build
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	protected function initialiseCache(): bool
	{
		@set_time_limit(0);
		ini_set('memory_limit', '10G');

		$force   = $this->input->get('force');
		$logfile = $this->input->get('log', '', 'raw');
		$siteUrl = $this->input->get('siteurl', '', 'raw');

		if (!$logfile)
		{
			$now    = JFactory::getDate();
			$config = JFactory::getConfig();
			$path   = $config->get('tmp_path');
			$suffix = '';

			if ($this->category_id)
			{
				$suffix = "-category-$this->category_id";
			}

			$logfile = "$path/cache-logs/{$now->format('Y-m-d')}/s-cache$suffix-{$now->format('His')}.log";
		}

		// Setting HTTP_HOST as empty because it won't be available for CLI
		if (!isset($_SERVER['HTTP_HOST']))
		{
			$_SERVER['HTTP_HOST'] = '';
		}

		// Set root url for CLI
		JUri::root(false, $siteUrl);

		try
		{
			$this->lock->unlock($force)->lock($logfile);

			CacheHelper::setTimer(Timer::getInstance('s-cache', $logfile));

			return true;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Build the cache for all cache handlers.
	 * We'd soon load the handlers dynamically instead of hard-coding here
	 *
	 * @see   CacheHelper::buildCache()
	 *
	 * @since  2.5.4
	 */
	public function buildCache(): void
	{
		try
		{
			$start = microtime(true);

			if ($this->category_id)
			{
				$builder   = new CategoryProductsCacheBuilder($this->category_id);
				$cacheType = 'Category products';
			}
			else
			{
				$builder   = new ProductsCacheBuilder;
				$cacheType = 'Products';
			}

			$builder->setLock($this->lock);

			$builder->build();

			$this->out("$cacheType cache rebuild finished in " . (microtime(true) - $start) . ' seconds.');

			$this->out('Running discovery and cleanup of media files from filesystem…');

			$start = microtime(true);

			$cleanup = new MediaCleanup;
			$cleanup->execute();

			$this->out('Discovery and cleanup of media files from filesystem finished in ' . (microtime(true) - $start) . ' seconds.');

			$start = microtime(true);

			$jCache = JCache::getInstance('output', array('caching' => true, 'cachebase' => JPATH_SITE . '/cache'));

			@$jCache->clean('product_cache', 'group');
			@$jCache->clean('categories_cache', 'group');

			$this->out('JCache cleanup finished in ' . (microtime(true) - $start) . ' seconds.');

			$this->out('Cache finished.');
		}
		catch (ProcessAbortedException $e)
		{
			$this->out($e->getMessage());
		}
		catch (Exception $e)
		{
			$this->renderException($e);

			if ($this->category_id)
			{
				$cacheType = 'Category Products';
			}
			else
			{
				$cacheType = 'Products';
			}

			$this->out('$cacheType Cache rebuild encountered an error.');
		}
	}

	/**
	 * Render an exception encountered in CLI
	 *
	 * @param   Exception  $exception
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	protected function renderException(Exception $exception): void
	{
		$this->out('========= ERROR ===================');

		$this->out($exception->getMessage());
		$this->out(PHP_EOL);
		$this->out($exception->getFile() . ' : ' . $exception->getLine());
		$this->out(PHP_EOL);
		$this->out($exception->getTraceAsString());

		$this->out('========= ERROR ==================');
	}
}

$application = JApplicationCli::getInstance('SellaciousCacheCli');

$application->execute();
