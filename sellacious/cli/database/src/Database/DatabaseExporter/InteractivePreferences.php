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
use stdClass;

/**
 * Class for asking table selection for each database table export
 *
 * @package  Distyman\Database\DatabaseExporter
 *
 * @since    2.5.5
 */
class InteractivePreferences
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
	 * Constructor
	 *
	 * @param   DatabaseHelper  $database
	 *
	 * @since   2.5.5
	 */
	public function __construct(DatabaseHelper $database)
	{
		$this->database = $database;
	}

	/**
	 * Method to ask the user for confirmation for each table
	 *
	 * @param   array  $preferences  The previously entered or saved preferences
	 *
	 * @return  array
	 *
	 * @since   2.5.5
	 */
	public function ask(array $preferences = []): array
	{
		$finalized = null;

		Console::out("\nLooking up for tables in database, please wait…\n");

		$tables = $this->loadTables();

		Console::out("\nTotal " . count($tables) . " tables found.");

		while (!$finalized)
		{
			$this->hint();

			$preferences = $this->askPreferences($tables, $preferences);

			$this->showSummary($preferences);

			$finalized = null;

			// Must wait for a strict explicit boolean response
			while ($finalized === null)
			{
				$finalized = Console::confirmEnsure(Formatter::format("\nDo you want to finalize the choices? Y = Finalise, N = Edit : ", Formatter::FORMAT_COLOR_BLUE));
			}
		}

		return $preferences;
	}

	/**
	 * Method to show hint for how to respond to confirmation prompts
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	private function hint()
	{
		$Y = Formatter::format('Y', Formatter::FORMAT_UNDERLINE | Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD) . Formatter::format('es', Formatter::FORMAT_COLOR_BLUE);
		$N = Formatter::format('N', Formatter::FORMAT_UNDERLINE | Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD) . Formatter::format('o', Formatter::FORMAT_COLOR_BLUE);
		$X = Formatter::format('E', Formatter::FORMAT_COLOR_BLUE) . Formatter::format('x', Formatter::FORMAT_UNDERLINE | Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD) . Formatter::format('it', Formatter::FORMAT_COLOR_BLUE);

		Console::out("\n\n");
		Console::out(Formatter::format('You can enter ', Formatter::FORMAT_COLOR_BLUE));
		Console::out("$Y / $N / $X");
		Console::out(Formatter::format(' for each table below.', Formatter::FORMAT_COLOR_BLUE));
		Console::out(PHP_EOL);
		Console::out(Formatter::format('If you enter nothing, the current value will be retained as shown within [brackets].', Formatter::FORMAT_COLOR_BLUE));
		Console::out("\n\n");
	}

	/**
	 * Method to load the database table along with their row column statistics
	 *
	 * @return  array
	 *
	 * @since   2.5.5
	 */
	private function loadTables()
	{
		$tables = [];
		$names  = $this->database->getTables();

		foreach ($names as $name)
		{
			$tables[$name] = (object) [
				'name'    => $name,
				'rows'    => $this->database->getRowCount($name),
				'columns' => $this->database->getColumnCount($name),
			];
		}

		return $tables;
	}

	/**
	 * Method to ask the user for confirmation with a prompt message
	 *
	 * @param   stdClass[]  $tables       The list of tables
	 * @param   array       $preferences  Previous response array for each table
	 *
	 * @return  array
	 *
	 * @throws  ConsoleInterruptedException
	 *
	 * @since   2.5.5
	 */
	private function askPreferences(array $tables, array $preferences = []): array
	{
		$total   = count($tables);
		$current = 0;

		foreach ($tables as $table)
		{
			$current++;

			$answer = null;

			while ($answer === null)
			{
				$answer = $this->askTable($table, $current, $total, $preferences[$table->name] ?? true);
			}

			$preferences[$table->name] = $answer;
		}

		return $preferences;
	}

	/**
	 * Method to show the summary of entered preferences
	 *
	 * @param   array  $preferences  Previous response array for each table
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	private function showSummary(array $preferences)
	{
		Console::out(Formatter::format("\n\nSummary of Export Preferences:\n\n", Formatter::FORMAT_COLOR_RED));

		$yes = Formatter::format(" \u{2713} Yes ", Formatter::FORMAT_BG_WHITE | Formatter::FORMAT_COLOR_BLUE);
		$no  = Formatter::format(" \u{2717} No  ", Formatter::FORMAT_BG_WHITE | Formatter::FORMAT_COLOR_RED);

		foreach (array_filter($preferences, fn($value) => $value === true) as $table => $choice)
		{
			Console::out($yes . ' ' . $table . PHP_EOL);
		}

		Console::out(PHP_EOL);

		foreach (array_filter($preferences, fn($value) => $value !== true) as $table => $choice)
		{
			Console::out($no . ' ' . $table . PHP_EOL);
		}

		Console::out(PHP_EOL);
	}

	/**
	 * Ask the user for a specific table
	 *
	 * @param   stdClass  $table    The table info object
	 * @param   int       $current  Table index in the list of tables
	 * @param   int       $total    Total number of tables listed
	 * @param   bool      $default  Default choice, if user enters nothing
	 *
	 * @return  ?bool
	 *
	 * @throws  ConsoleInterruptedException
	 *
	 * @since   2.5.5
	 */
	private function askTable(stdClass $table, int $current, int $total, bool $default = true): ?bool
	{
		$value = $default ? 'Yes' : 'No';

		$message = Formatter::format("Export [$current/$total] ", Formatter::FORMAT_COLOR_BLUE);
		$message .= Formatter::format($table->name, Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD);
		$message .= Formatter::format(" - $table->columns columns, $table->rows rows", Formatter::FORMAT_COLOR_BLUE);
		$message .= ' – [';
		$message .= Formatter::format("$value", ($default ? Formatter::FORMAT_COLOR_YELLOW : Formatter::FORMAT_COLOR_RED) | Formatter::FORMAT_BOLD);
		$message .= '] : ';

		return Console::confirmEnsure($message, $default);
	}
}
