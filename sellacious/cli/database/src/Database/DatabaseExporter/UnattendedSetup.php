<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Distyman\Database\DatabaseExporter;

use Sellacious\Console\Console;
use Sellacious\Console\Exception\ConsoleInterruptedException;
use Sellacious\Console\Formatter;

/**
 * Class for setting up configuration for future unattended mode exports
 *
 * @package  Distyman\Database\DatabaseExporter
 *
 * @since    2.5.5
 */
class UnattendedSetup
{
	/**
	 * The database helper instance
	 *
	 * @var  DatabaseHelper
	 *
	 * @since   2.5.5
	 */
	private DatabaseHelper $database;

	/**
	 * The config manager instance
	 *
	 * @var  ExportConfiguration
	 *
	 * @since   2.5.5
	 */
	private ExportConfiguration $config;

	/**
	 * Constructor
	 *
	 * @param   DatabaseHelper       $database
	 * @param   ExportConfiguration  $config
	 *
	 * @since   2.5.5
	 */
	public function __construct(DatabaseHelper $database, ExportConfiguration $config)
	{
		$this->database = $database;
		$this->config   = $config;
	}

	/**
	 * Method to configuration setup with all tables to be included
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	public function setupAll()
	{
		$tables      = $this->database->getTables();
		$preferences = array_fill_keys($tables, true);

		$this->config->save($preferences);
	}

	/**
	 * Method to ask the user for confirmation with a prompt message
	 *
	 * @return  void
	 *
	 * @throws  ConsoleInterruptedException
	 *
	 * @since   2.5.5
	 */
	public function setupInteractive()
	{
		$Y = Formatter::format('Y', Formatter::FORMAT_UNDERLINE | Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD) . Formatter::format('es', Formatter::FORMAT_COLOR_BLUE);
		$N = Formatter::format('N', Formatter::FORMAT_UNDERLINE | Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD) . Formatter::format('o', Formatter::FORMAT_COLOR_BLUE);
		$D = Formatter::format('Yes', Formatter::FORMAT_COLOR_YELLOW | Formatter::FORMAT_BOLD);

		$load = Console::confirmEnsure("\nDo you want to load the current saved preferences? $Y / $N: [$D] ");

		$preferences = $load ? $this->config->load() : [];

		$interactive = new InteractivePreferences($this->database);

		$preferences = $interactive->ask($preferences);

		$this->config->save($preferences);
	}
}
