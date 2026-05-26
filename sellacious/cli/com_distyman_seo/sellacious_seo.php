<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

/**
 * Sellacious Cache CLI.
 *
 * This is a command-line script to help with sellacious products/prices cache building.
 */
define('_JEXEC', 1);

define('JPATH_BASE', dirname(dirname(__DIR__)));

require_once JPATH_BASE . '/cli/cli.php';
require_once JPATH_BASE . '/cli/application.php';

JLoader::registerNamespace('Sellacious\Component\ComSellacious', JPATH_SITE . '/components/com_sellacious/src', false, false, 'psr4');
JLoader::registerPrefix('SeoCliController', __DIR__ . '/controllers');
JLoader::registerNamespace('Sellacious\SEO', JPATH_SELLACIOUS . '/components/com_distyman_seo/libraries/src', false, false, 'psr4');


/**
 * A command line cron job to run the Distyman media related job routines.
 *
 * @since   2.4.4
 */
class SeoCli extends SellaciousCliApplication
{
	/**
	 * Entry point for Smart Search CLI script
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function doExecute()
	{
		try
		{
			$siteUrl  = $this->input->getString('siteurl');
			$segments = parse_url($siteUrl);
			$host     = $segments['host'] . (isset($segments['port']) ? ':' . $segments['port'] : '');
			$path     = isset($segments['path']) ? $segments['path'] : '';

			$_SERVER['HTTP_HOST'] = $host;

			JUri::root(true, $path);

			$controller = BaseCliController::getInstance('SeoCli', $this);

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

	/**
	 * Returns the application \JMenu object.
	 * This is required because Sp pagebuilder component calls Factory::getApplication()->getMenu()
	 *
	 * @return  JMenu|null
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function getMenu()
	{
		return JMenu::getInstance('site');
	}
}

$application = JApplicationCli::getInstance('SeoCli');

JFactory::$application = $application;

$application->execute();
