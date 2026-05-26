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

use Distyman\Html\AsciiTable;
use Exception;
use JHtml;
use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\Folder;
use Sellacious\Console\Console;
use Sellacious\Console\Formatter;
use ZipArchive;

/**
 * Export management class
 *
 * @package  Distyman\Database\DatabaseExporter
 *
 * @since   2.5.5
 */
class ExportManager
{
	const EXPORT_MODE_ALL = 1 << 1;

	const EXPORT_MODE_INTERACTIVE = 1 << 2;

	const EXPORT_MODE_UNATTENDED = 1 << 3;

	/**
	 * The database helper instance
	 *
	 * @var  DatabaseHelper
	 *
	 * @since   2.5.5
	 */
	private DatabaseHelper $database;

	/**
	 * The export destination folder
	 *
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	private string $folder;

	/**
	 * Constructor
	 *
	 * @param   DatabaseHelper  $database
	 * @param   string          $folder
	 *
	 * @since   2.5.5
	 */
	public function __construct(DatabaseHelper $database, string $folder)
	{
		$this->database = $database;
		$this->folder   = $folder;
	}

	/**
	 * Export all tables as .sql files in the specified folder
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	public function exportAll()
	{
		$tables      = $this->database->getTables();
		$preferences = array_fill_keys($tables, true);

		$time = $this->export($preferences);

		$this->createReport($preferences, self::EXPORT_MODE_ALL, $time);

		$this->compress($preferences);
	}

	/**
	 * Export tables as .sql files in the specified folder with interactive confirmation
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	public function exportInteractive()
	{
		$interactive = new InteractivePreferences($this->database);
		$preferences = $interactive->ask();

		$time = $this->export($preferences);

		$this->createReport($preferences, self::EXPORT_MODE_INTERACTIVE, $time);

		$this->compress($preferences);
	}

	/**
	 * Export tables as .sql files in the specified folder with saved preferences
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	public function exportUnattended(ExportConfiguration $config)
	{
		$preferences = $config->load();

		if ($preferences)
		{
			$time = $this->export($preferences);

			$this->createReport($preferences, self::EXPORT_MODE_UNATTENDED, $time);

			$this->compress($preferences);
		}
		else
		{
			$this->exportAll();
		}
	}

	/**
	 * Export the selected tables as .sql files in the specified folder
	 *
	 * @param   array  $preferences
	 *
	 * @return  float
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	private function export(array $preferences): float
	{
		$start = microtime(true);

		if (!is_dir($this->folder) && !Folder::create($this->folder))
		{
			throw new Exception('Failed to create output folder: ' . $this->folder);
		}

		$exporter = new DatabaseExporter($this->database, $this->folder);

		$includes = array_filter($preferences, fn($value) => $value === true);

		$total   = count($includes);
		$current = 0;

		foreach ($includes as $table => $_)
		{
			$current++;

			$lap = microtime(true);

			Console::out("Exporting [$current/$total] - ");
			Console::out(Formatter::format("$table", Formatter::FORMAT_COLOR_RED));
			Console::out('… ');

			$exporter->exportTable($table);

			Console::out(Formatter::format("Done in " . round(microtime(true) - $lap, 2) . ' sec.', Formatter::FORMAT_COLOR_BLUE) . PHP_EOL);
		}

		return microtime(true) - $start;
	}

	/**
	 * Generate the export summary
	 *
	 * @param   array  $preferences  The export preferences list of tables
	 * @param   int    $mode         The export mode
	 * @param   float  $time         Total time taken for export of selected tables
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	private function createReport(array $preferences, int $mode, float $time): void
	{
		$includes = array_keys(array_filter($preferences, fn($value) => $value === true));
		$excludes = array_keys(array_filter($preferences, fn($value) => $value !== true));

		$content  = '';
		$filename = $this->folder . '/summary.txt';

		$content .= 'Website     : ' . Factory::getConfig()->get('sitename') . PHP_EOL;
		$content .= 'Export Date : ' . Factory::getDate()->format('F d, Y H:i:s T') . PHP_EOL;
		$content .= 'Time Taken  : ' . gmdate('H:i:s', $time) . ' hours.' . PHP_EOL;

		switch ($mode)
		{
			case self::EXPORT_MODE_ALL:
				$content .= 'Export Type : All Tables' . PHP_EOL;
				break;
			case self::EXPORT_MODE_INTERACTIVE:
				$content .= 'Export Type : Interactive Selection' . PHP_EOL;
				break;
			case self::EXPORT_MODE_UNATTENDED:
				$content .= 'Export Type : Unattended' . PHP_EOL;
				break;
		}

		$content .= 'Included    : ' . count($includes) . ' tables.' . PHP_EOL;
		$content .= 'Excluded    : ' . count($excludes) . ' tables.' . PHP_EOL . PHP_EOL;

		$table = new AsciiTable(['Table Name' => 'L', 'Exported' => 'C', 'File Name' => 'L', 'File Size' => 'R']);

		try
		{
			if ($includes || $excludes)
			{
				$table->setRows($this->processTables(array_merge($includes, $excludes)));

				$content .= $table->generate() . PHP_EOL;
			}
		}
		catch (Exception $e)
		{
			if ($includes)
			{
				$content .= '================' . PHP_EOL;
				$content .= 'Tables Exported:' . PHP_EOL;
				$content .= '================' . PHP_EOL;

				$content .= implode(PHP_EOL, $includes) . PHP_EOL;
			}

			if ($excludes)
			{
				$content .= '================' . PHP_EOL;
				$content .= 'Tables Excluded:' . PHP_EOL;
				$content .= '================' . PHP_EOL;

				$content .= implode(PHP_EOL, $excludes) . PHP_EOL;
			}
		}

		file_put_contents($filename, $content);
	}

	/**
	 * Load the summary for each exported table and populate the relevant data for the summary
	 *
	 * @param   string[]  $tables  The list of tables
	 *
	 * @return  string[][]
	 *
	 * @since   2.5.5
	 */
	private function processTables(array $tables): array
	{
		$rows = [];

		foreach ($tables as $table)
		{
			$tableName = $this->database->addPrefix($table);
			$filename  = "$this->folder/$tableName.sql";

			if (file_exists($filename))
			{
				$rows[] = [$table, 'Y', "$tableName.sql", JHtml::_('number.bytes', filesize($filename))];
			}
			else
			{
				$rows[] = [$table, 'N', '', ''];
			}

		}

		return $rows;
	}

	/**
	 * Compress all the files into a ZIP archive
	 *
	 * @param   array  $preferences
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	private function compress(array $preferences)
	{
		Console::out(Formatter::format("\nCompressing output SQL files into a ZIP archive... ", Formatter::FORMAT_COLOR_BLUE));

		$filename = $this->folder . '/database-tables.zip';

		$zip = new ZipArchive;

		if ($zip->open($filename, ZipArchive::CREATE) !== true)
		{
			throw new Exception('Could not create a compressed zip file for the SQL files.');
		}

		$lap = microtime(true);

		foreach ($preferences as $table => $_)
		{
			$tableName = $this->database->addPrefix($table);

			$zip->addFile("$this->folder/$tableName.sql", "$tableName.sql");
		}

		$zip->addFile("$this->folder/summary.text", 'summary.txt');

		$zip->close();

		Console::out(Formatter::format("Done in " . round(microtime(true) - $lap, 2) . ' sec.' . PHP_EOL, Formatter::FORMAT_COLOR_BLUE) . PHP_EOL);
	}
}
