<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\Schema\Builder\SchemaBuilder;

define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__, 2));

require_once JPATH_BASE . '/cli/cli.php';
require_once JPATH_BASE . '/cli/application.php';

/**
 * A command line script to build all components' database schema xml
 *
 * @since   2.6.0
 */
class SchemaBuildCli extends SellaciousCliApplication
{
	/**
	 * Execute the application
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function doExecute()
	{
		$builder = new SchemaBuilder;

		$paths = $builder->generate();
		$files = array_filter($paths);

		$this->out();

		foreach ($files as $path)
		{
			$this->out('Schema path: ' . $path);
		}

		$this->out();

		foreach (array_diff($paths, $files) as $name => $path)
		{
			$this->out('No schema for: ' . $name);
		}

		$this->out();

		$this->out('Total '. count($files) . ' schema manifest files generated.');

		$this->out();
	}
}

$application = JApplicationCli::getInstance('SchemaBuildCli');

JFactory::$application = $application;

$application->execute();
