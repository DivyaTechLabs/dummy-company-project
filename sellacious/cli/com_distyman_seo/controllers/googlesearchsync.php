<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access to this file
defined('_JEXEC') or die('Restricted access');

require_once JPATH_BASE . '/../vendor/autoload.php';

use Sellacious\Cache\CacheHelper;
use Sellacious\Process\ProcessLock;
use Sellacious\SEO\Google\GoogleSearchConsole;
use Sellacious\Utilities\Timer;

/**
 * Class to handle Google Search Console Syncing
 *
 * @since   2.5.1
 */
class SeoCliControllerGooglesearchsync extends BaseCliController
{
	/**
	 * Constructor to register tasks
	 *
	 * @param   JApplicationCli  $app  The application instance
	 *
	 * @since   2.5.1
	 */
	public function __construct(JApplicationCli $app)
	{
		parent::__construct($app);

		$this->registerTask('syncSitemapStatus', 'syncSitemapStatus');
	}

	/**
	 * Sync sitemap's status with google search console.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	public function syncSitemapStatus()
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');

		$processLock = new ProcessLock('sync-sitemaps');

		$force = $this->app->input->getBool('force', false);

		$processLock->unlock($force);

		$processLock->lock();

		// Do the business stuff
		$this->app->out('Updating Sitemaps status from Google Search Console');

		$timer = Timer::getInstance('sync-sitemaps');

		CacheHelper::setTimer($timer);

		$s = microtime(true);

		try
		{
			$uri   = rtrim($this->app->input->getString('siteurl', 'http://localhost'), '/');
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select("*")
				->from('#__distyman_seo_sitemap_submissions')
				->where('submitted_status = 1')
				->where('status = 0');

			$sitemaps = $db->setQuery($query)->getIterator();

			$query = $db->getQuery(true);
			$query->update('#__distyman_seo_sitemap_submissions');

			$paths    = array();
			$errors   = array();
			$warnings = array();
			$status   = array();

			foreach ($sitemaps as $sitemap)
			{
				try
				{
					$googleSitemap = GoogleSearchConsole::getInstance()->getSitemap($uri, $uri .'/' . ltrim($sitemap->path, '/'));

					if (!$googleSitemap['isSitemapsIndex'])
					{
						if ($googleSitemap['errors'])
						{
							$errors[] = 'WHEN path = ' . $db->q(str_replace($uri .'/', '', $googleSitemap['path'])) . ' THEN ' . $db->q($googleSitemap['errors']);
						}

						if ($googleSitemap['warnings'])
						{
							$warnings[] = 'WHEN path = ' . $db->q(str_replace($uri .'/', '', $googleSitemap['path'])) . ' THEN ' . $db->q($googleSitemap['warnings']);
						}

						$sitemapStatus = $googleSitemap['isPending'] ? GoogleSearchConsole::VALIDATE_PENDING : (empty($googleSitemap['errors']) ? GoogleSearchConsole::VALIDATE_SUCCESS : GoogleSearchConsole::VALIDATE_FAILED);
						$status[]      = 'WHEN path = ' . $db->q(str_replace($uri .'/', '', $googleSitemap['path'])) . ' THEN ' . $db->q($sitemapStatus);
						$paths[]       = str_replace($uri . '/', '', $googleSitemap['path']);
					}
				}
				catch (Exception $e)
				{
					continue;
				}
			}

			if (count($errors))
			{
				$query->set('errors = CASE ' . implode(' ', $errors) . ' END');
			}

			if (count($warnings))
			{
				$query->set('warnings = CASE ' . implode(' ', $warnings) . ' END');
			}

			if (count($status))
			{
				$query->set('status = CASE ' . implode(' ', $status) . ' END');
			}

			$query->set('last_synced_at = ' . $db->q(JFactory::getDate()));

			if (count($paths))
			{
				$query->where('path IN (' . implode(',', $db->q($paths)) . ')');
			}

			$db->setQuery($query)->execute();

			$d = microtime(true) - $s;

			$this->app->out('Sitemaps status updated in ' . $d . ' seconds.');
		}
		catch (Exception $e)
		{
			$processLock->unlock();

			throw new Exception($e->getMessage(), $e->getCode(), $e);
		}

		// Only release lock if locked by me, allow other forced job to keep running
		$processLock->unlock();
	}
}
