<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Distyman\Database\DatabaseExporter\DatabaseHelper;
use Distyman\Database\DatabaseExporter\ExportConfiguration;
use Distyman\Database\DatabaseExporter\ExportManager;
use Distyman\Database\DatabaseExporter\UnattendedSetup;
use Joomla\CMS\Factory;
use Sellacious\Console\Formatter;

define('_JEXEC', 1);

define('JPATH_BASE', dirname(__DIR__, 2));

require_once JPATH_BASE . '/cli/cli.php';
require_once JPATH_BASE . '/cli/application.php';

JLoader::registerNamespace('Distyman', __DIR__ . '/src', false, false, 'psr4');

const MYSQLDUMP_DIR = '/usr/local/mysql/bin/';

/**
 * A command line script for site's database export
 *
 * @since   2.5.5
 */
class DatabaseExportCli extends SellaciousCliApplication
{
	private string $configFile;

	private string $backupDir;

	public function __construct()
	{
		parent::__construct();

		$this->configFile = JPATH_ROOT . '/__database/config.json';
		$this->backupDir  = JPATH_ROOT . '/__database/backup-' . Factory::getDate()->format('Y-m-d_H-i-s');
	}

	public function doExecute()
	{
		$help       = $this->input->getBool('help', false);
		$setup      = $this->input->getBool('setup', false);
		$all        = $this->input->getBool('all', false);
		$unattended = $this->input->getBool('unattended', false);

		if ($help)
		{
			// --help
			$this->helpMenu();
		}
		elseif ($setup)
		{
			// --setup
			// --setup --all
			$this->runUnattendedSetup($all);
		}
		elseif ($all || $unattended)
		{
			// --all
			// --unattended
			// --all --unattended (same as --all)
			$this->runUnattendedExport($all);
		}
		else
		{
			// No argument
			$this->runInteractiveExport();
		}
	}

	private function helpMenu(): void
	{
		$this->out(
			Formatter::format("\nUsage: ", Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD) .
			Formatter::format("php ", Formatter::FORMAT_COLOR_CYAN | Formatter::FORMAT_BOLD) .
			Formatter::format("script.php ", Formatter::FORMAT_COLOR_MAGENTA | Formatter::FORMAT_BOLD) .
			Formatter::format("[options]\n", Formatter::FORMAT_COLOR_YELLOW)
		);

		$this->out(Formatter::format("If no options are provided, the export runs in interactive mode.\n", Formatter::FORMAT_COLOR_RED));

		$this->out(Formatter::format("Options:\n", Formatter::FORMAT_COLOR_YELLOW | Formatter::FORMAT_BOLD));

		$this->out(Formatter::format("  --help         ", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD) .
			"Display this help menu.");
		$this->out(Formatter::format("  --all          ", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD) .
			"Export all tables.");
		$this->out(Formatter::format("  --setup        ", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD) .
			"Run the setup process, ask for each table export to enable or disable.");
		$this->out(Formatter::format("  --setup --all  ", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD) .
			"Run the setup process, silently enable all tables for export.");
		$this->out(Formatter::format("  --unattended   ", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD) .
			"Run the export in unattended mode (non-interactive). Use saved settings, default to all tables.");

		$this->out(Formatter::format("\nExamples:\n", Formatter::FORMAT_COLOR_YELLOW | Formatter::FORMAT_BOLD));

		$this->out(
			Formatter::format("  php ", Formatter::FORMAT_COLOR_CYAN) .
			Formatter::format("database_export.php ", Formatter::FORMAT_COLOR_MAGENTA), false
		);

		$this->out("                  Runs the export in interactive mode, asking for each table individually.\n");

		$this->out(
			Formatter::format("  php ", Formatter::FORMAT_COLOR_CYAN) .
			Formatter::format("database_export.php ", Formatter::FORMAT_COLOR_MAGENTA) .
			Formatter::format("--help", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD)
		);

		$this->out(
			Formatter::format("  php ", Formatter::FORMAT_COLOR_CYAN) .
			Formatter::format("database_export.php ", Formatter::FORMAT_COLOR_MAGENTA) .
			Formatter::format("--all", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD)
		);

		$this->out(
			Formatter::format("  php ", Formatter::FORMAT_COLOR_CYAN) .
			Formatter::format("database_export.php ", Formatter::FORMAT_COLOR_MAGENTA) .
			Formatter::format("--setup", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD)
		);

		$this->out(
			Formatter::format("  php ", Formatter::FORMAT_COLOR_CYAN) .
			Formatter::format("database_export.php ", Formatter::FORMAT_COLOR_MAGENTA) .
			Formatter::format("--setup --all", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD)
		);

		$this->out(
			Formatter::format("  php ", Formatter::FORMAT_COLOR_CYAN) .
			Formatter::format("database_export.php ", Formatter::FORMAT_COLOR_MAGENTA) .
			Formatter::format("--unattended", Formatter::FORMAT_COLOR_GREEN | Formatter::FORMAT_BOLD)
		);

		$this->out();
	}

	private function runUnattendedSetup(bool $all = false)
	{
		$database = new DatabaseHelper;
		$config   = new ExportConfiguration($this->configFile);

		try
		{
			$setup = new UnattendedSetup($database, $config);

			if ($all)
			{
				$setup->setupAll();
			}
			else
			{
				$setup->setupInteractive();
			}

			$this->out(Formatter::format("\nUnattended setup complete.\n", Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD));
		}
		catch (Exception $e)
		{
			$this->out(Formatter::format("\n" . $e->getMessage() . "\n", Formatter::FORMAT_COLOR_RED));

			$this->out(Formatter::format("\nUnattended setup aborted. Configurations were not updated.\n", Formatter::FORMAT_COLOR_RED | Formatter::FORMAT_BOLD));
		}
	}

	private function runUnattendedExport(bool $all = false)
	{
		$database = new DatabaseHelper;

		try
		{
			$manager = new ExportManager($database, $this->backupDir);

			if ($all)
			{
				$manager->exportAll();
			}
			else
			{
				$config = new ExportConfiguration($this->configFile);

				$manager->exportUnattended($config);
			}

			$this->out(Formatter::format("\nUnattended export complete.\n", Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD));
		}
		catch (Exception $e)
		{
			$this->out(Formatter::format("\n" . $e->getMessage() . "\n", Formatter::FORMAT_COLOR_RED));

			$this->out(Formatter::format("\nUnattended export aborted.\n", Formatter::FORMAT_COLOR_RED | Formatter::FORMAT_BOLD));
		}
	}

	private function runInteractiveExport()
	{
		$database = new DatabaseHelper;

		try
		{
			$manager = new ExportManager($database, $this->backupDir);

			$manager->exportInteractive();

			$this->out(Formatter::format("\nInteractive export complete.\n", Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD));
		}
		catch (Exception $e)
		{
			$this->out(Formatter::format("\n" . $e->getMessage() . "\n", Formatter::FORMAT_COLOR_RED));

			$this->out(Formatter::format("\nInteractive export aborted.\n", Formatter::FORMAT_COLOR_RED | Formatter::FORMAT_BOLD));
		}
	}
}

$application = JApplicationCli::getInstance('DatabaseExportCli');

JFactory::$application = $application;

$application->execute();
