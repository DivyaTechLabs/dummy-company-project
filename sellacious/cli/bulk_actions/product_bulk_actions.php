<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

/**
 * Sellacious Product Bulk Actions CLI
 *
 * This is a command-line script to help with performing operations on products in bulk
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(dirname(__DIR__)));

require_once JPATH_BASE . '/cli/cli.php';
require_once JPATH_BASE . '/cli/application.php';

JLoader::registerPrefix('ProductBulkActionsCliController', __DIR__ . '/controllers');

/**
 * A command line cron job to change state of products.
 *
 * @since   2.6.0
 */
class ProductBulkActionsCli extends SellaciousCliApplication
{
	/**
	 * Entry point for CLI script
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function doExecute()
	{
		try
		{
			$siteUrl  = $this->input->getString('siteurl');
			$segments = parse_url($siteUrl);
			$host     = $segments['host'] . (isset($segments['port']) ? ':' . $segments['port'] : '');
			$path     = $segments['path'] ?? '';

			$_SERVER['HTTP_HOST'] = $host;

			JUri::root(true, $path);

			$controller = BaseCliController::getInstance('ProductBulkActionsCli', $this);

			$task = $this->input->getCmd('task');

			$controller->execute($task);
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
	}
}


$application = JApplicationCli::getInstance('ProductBulkActionsCli');

// Set application instance to not cause loading default application (site) in Cli
JFactory::$application = $application;

$application->execute();

