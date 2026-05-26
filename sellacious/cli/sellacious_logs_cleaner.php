<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see http://www.sellacious.com/spl.html
 */
use Sellacious\Logs\LogsCleanerRegistry;

/**
 * Sellacious Cache CLI.
 *
 * This is a command-line script to help with sellacious products/prices cache building.
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__));

require_once __DIR__ . '/cli.php';
require_once __DIR__ . '/application.php';

/**
 * A command line cron job to run the Sellacious cache.
 *
 * @since   2.4.0
 */
class SellaciousLogsCleanerCli extends SellaciousCliApplication
{
	/**
	 * Entry point for Logs Cleaner CLI script
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function doExecute()
	{
		ob_start();

		$this->out();
		$this->out(JText::_('Sellacious Logs Cleaner Cli'));
		$this->out('============================');

		// Setting HTTP_HOST as empty because it won't be available for CLI
		if (!isset($_SERVER['HTTP_HOST']))
		{
			$_SERVER['HTTP_HOST'] = '';
		}

		// Set root url for CLI
		JUri::root(false, $this->input->get('siteurl', '', 'raw'));

		$this->purgeLogs();

		$extra = ob_get_contents();
		$this->out($extra);
		$this->out('Purge finished.');
		$this->out('EOF');

		$this->out();
	}

	/**
	 * Run the registered cleaning methods
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function purgeLogs()
	{
		$registry = LogsCleanerRegistry::getInstance();
		$cleaners = $registry->getRegisteredCleaners();

		try
		{
			foreach ($cleaners as $cleaner)
			{
				$cleaner->purge();
			}
		}
		catch (Exception $e)
		{
			$this->out($e->getMessage());
		}
	}
}

$application = JApplicationCli::getInstance('SellaciousLogsCleanerCli');

JFactory::$application = $application;

$application->execute();
