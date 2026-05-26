<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Sellacious Log Stats
 *
 * This is a command-line script to help with logging of cur stats from last updated date
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

/**
 * A command line cron job to run the Sellacious log.
 *
 * @since   2.5.0
 */
class SellaciousLogStatsCli extends SellaciousCliApplication
{
	/**
	 * Entry point for Smart Search CLI script
	 *
	 * @return  void
	 *
	 * @since   2.5.0
	 */
	public function doExecute()
	{
		ob_start();

		$this->out();
		$this->out(JText::_('Sellacious Log Stats Cli'));
		$this->out('============================');

		$force   = $this->input->get('force');
		$logfile = $this->input->get('log', '', 'raw');

		$this->logCurStats($force, $logfile);

		$extra = ob_get_contents();
		$this->out($extra);
		$this->out('Logging finished.');
		$this->out('EOF');

		$this->out();
	}

	/**
	 * Log current stats of products, variants and listings
	 *
	 * @param   bool    $force
	 * @param   string  $logfile
	 *
	 * @since   2.5.0
	 */
	public function logCurStats($force, $logfile)
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');
		jimport('joomla.filesystem.folder');

		$tmp  = JFactory::getConfig()->get('tmp_path');
		$lock = $tmp . '/.s-stats-log-lock';

		try
		{
			if ($force && is_dir($lock))
			{
				JFolder::delete($lock);
			}

			if (!@mkdir($lock))
			{
				$this->out('Could not acquire system lock for logging. Another logging process is already running.');
			}
			else
			{
				file_put_contents($lock . '/pid', getmypid());
				file_put_contents($lock . '/log', $logfile);

				$helper = SellaciousHelper::getInstance();
				$db     = JFactory::getDbo();
				$query  = $db->getQuery(true);

				$query->select('*')
					->from('#__sellacious_stats_logs')
					->order('id DESC');

				$res = $db->setQuery($query)->loadObject();
				$now = $helper->core->fixDate('now', null, null)->format('Y-m-d H:i:s');

				$curTotalProducts = $helper->product->count(array('list.where' => 'a.created < ' . $db->q($now)));
				$curTotalVariants = $helper->variant->count(array('list.where' => 'a.created < ' . $db->q($now)));

				$query = $db->getQuery(true);

				$query->select('COUNT(*)')
					->from('#__sellacious_product_sellers')
					->where('created < ' . $db->q($now));

				$curTotalListings = $db->setQuery($query)->loadResult();

				if ($res)
				{
					$changedProducts = $curTotalProducts - $res->total_products;
					$changedVariants = $curTotalVariants - $res->total_variants;
					$changedListings = $curTotalListings - $res->total_listings;

					if (abs($changedProducts) > 0 || abs($changedVariants) > 0 || abs($changedListings) > 0)
					{
						$query = $db->getQuery(true);

						$query->insert('#__sellacious_stats_logs')
							->columns(array('changed_products', 'total_products', 'changed_variants', 'total_variants', 'changed_listings', 'total_listings', 'created'))
							->values(implode(',', $db->q(array($changedProducts, $curTotalProducts, $changedVariants, $curTotalVariants, $changedListings, $curTotalListings, $now))));

						$db->setQuery($query)->execute();
					}
				}
				else
				{
					$query = $db->getQuery(true);

					$query->insert('#__sellacious_stats_logs')
						->columns(array('changed_products', 'total_products', 'changed_variants', 'total_variants', 'changed_listings', 'total_listings', 'created'))
						->values(implode(',', $db->q(array(0, $curTotalProducts, 0, $curTotalVariants, 0, $curTotalListings, $now))));

					$db->setQuery($query)->execute();
				}
			}
		}
		catch (Exception $e)
		{
			$this->out('========= ERROR ===================');

			$this->out($e->getMessage());
			$this->out(PHP_EOL);
			$this->out($e->getFile() . ' : ' . $e->getLine());
			$this->out(PHP_EOL);
			$this->out($e->getTraceAsString());

			$this->out('========= ERROR ==================');
		}

		// Only release lock if locked by me, allow other forced job to keep running
		if (trim(@file_get_contents($lock . '/pid')) == getmypid())
		{
			JFolder::delete($lock);
		}
	}
}

$application = JApplicationCli::getInstance('SellaciousLogStatsCli');

JFactory::$application = $application;

$application->execute();
