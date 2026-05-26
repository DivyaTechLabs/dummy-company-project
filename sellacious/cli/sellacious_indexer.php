<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Sellacious\Search\IndexHelper;

/**
 * Sellacious Indexer CLI.
 *
 * This is a command-line script to help with sellacious search indexing.
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

ini_set('memory_limit', '2G');

/**
 * A command line cron job to run the Sellacious Indexer
 *
 * @since   2.4.0
 */
class SellaciousIndexerCli extends SellaciousCliApplication
{
	/**
	 * Entry point for Smart Search CLI script
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function doExecute()
	{
		ob_start();

		@set_time_limit(0);

		$tmp = JFactory::getConfig()->get('tmp_path');

		file_put_contents($tmp . '/.index-lock', getmypid());

		try
		{
			IndexHelper::createIndex();

			$message = 'Indexing completed';
		}
		catch (Exception $e)
		{
			$message = $e->getMessage();
		}

		$filename = $this->input->getString('out');

		if ($filename)
		{
			file_put_contents($filename, $message);
		}

		@unlink($tmp . '/.index-lock');
	}
}

$application = JApplicationCli::getInstance('SellaciousIndexerCli');

// Set application instance to not cause loading default application (site) in Cli
JFactory::$application = $application;

$application->execute();
