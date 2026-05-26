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

use Exception;

/**
 * Database exporter
 *
 * @package  Distyman\Database\DatabaseExporter
 *
 * @since   2.5.5
 */
class DatabaseExporter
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
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	public function __construct(DatabaseHelper $database, string $folder)
	{
		if (!is_executable(MYSQLDUMP_DIR . "mysqldump"))
		{
			throw new Exception('Unable to find an executable "mysqldump". Please define MYSQLDUMP_DIR constant with correct mysql "bin/" folder.');
		}

		$this->database = $database;
		$this->folder   = $folder;
	}

	/**
	 * Export a specific table
	 *
	 * @param   string  $tableName
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	public function exportTable(string $tableName)
	{
		$table = $this->database->addPrefix($tableName);
		$cfg   = $this->database->getConfig();

		$host = $cfg['host'];
		$user = $cfg['user'];
		$pass = $cfg['pass'];
		$name = $cfg['name'];

		putenv("MYSQL_PWD=$pass");

		exec(MYSQLDUMP_DIR . "mysqldump --user=$user --host=$host $name $table > $this->folder/$table.sql");

		putenv("MYSQL_PWD");
	}
}
