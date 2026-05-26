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

use JDatabaseDriverMysqli;
use Joomla\CMS\Factory;

/**
 * Database export helper
 *
 * @package  Distyman\Database\DatabaseExporter
 *
 * @since   2.5.5
 */
class DatabaseHelper
{
	/**
	 * Get a list of tables in the database
	 *
	 * @param   bool  $withPrefix  Whether to keep the original prefix or replace with `#__` placeholder
	 *
	 * @return  string[]
	 *
	 * @since   2.5.5
	 */
	public function getTables(bool $withPrefix = false): array
	{
		$prefix = $this->getDbo()->getPrefix();
		$tables = $this->getDbo()->setQuery('SHOW TABLES')->loadColumn();
		$tables = array_filter($tables, fn($table) => strpos($table, $prefix) === 0);

		if (!$withPrefix)
		{
			return array_map(fn($table) => $this->removePrefix($table), $tables);
		}

		return $tables;
	}

	/**
	 * Get count of columns from the given db table
	 *
	 * @param   string  $tableName
	 *
	 * @return  int
	 *
	 * @since   2.5.5
	 */
	public function getColumnCount(string $tableName): int
	{
		$query = 'SHOW COLUMNS FROM ' . $this->getDbo()->quoteName($tableName);

		$items = $this->getDbo()->setQuery($query)->loadObjectList();

		return count($items);
	}

	/**
	 * Get count of rows from the given db table
	 *
	 * @param   string  $tableName
	 *
	 * @return  int
	 *
	 * @since   2.5.5
	 */
	public function getRowCount(string $tableName): int
	{
		$query = 'SELECT SUM(1) FROM ' . $this->getDbo()->quoteName($tableName);

		return (int) $this->getDbo()->setQuery($query)->loadResult();
	}

	/**
	 * Add the real prefix to the table name removing the placeholder
	 *
	 * @param   string  $tableName
	 *
	 * @return  string
	 *
	 * @since   2.5.5
	 */
	public function addPrefix(string $tableName): string
	{
		$prefix = $this->getDbo()->getPrefix();

		if (strpos($tableName, $prefix) === 0)
		{
			return $tableName;
		}

		if (strpos($tableName, '#__') === 0)
		{
			return str_replace('#__', $prefix, $tableName);
		}

		return $tableName;
	}

	/**
	 * Remove the real prefix from the table name and put the placeholder
	 *
	 * @param   string  $tableName
	 *
	 * @return  string
	 *
	 * @since   2.5.5
	 */
	public function removePrefix(string $tableName): string
	{
		if (strpos($tableName, '#__') === 0)
		{
			return $tableName;
		}

		$prefix = $this->getDbo()->getPrefix();

		if (strpos($tableName, $prefix) === 0)
		{
			return str_replace($prefix, '#__', $tableName);
		}

		return $tableName;
	}

	/**
	 * Get the database configurations
	 *
	 * @return  array
	 *
	 * @since   2.5.5
	 */
	public function getConfig(): array
	{
		$cfg = Factory::getConfig();

		$host = $cfg->get('host');
		$port = $cfg->get('port');
		$user = $cfg->get('user');
		$pass = $cfg->get('password');
		$name = $cfg->get('db');

		return [
			'host' => $host,
			'port' => $port,
			'user' => $user,
			'pass' => $pass,
			'name' => $name,
		];
	}

	/**
	 * Get the database driver instance (mysql only)
	 *
	 * @return  JDatabaseDriverMysqli
	 *
	 * @since   2.5.5
	 */
	private function getDbo(): JDatabaseDriverMysqli
	{
		/** @var  JDatabaseDriverMysqli $dbo */
		$dbo = Factory::getDbo();

		return $dbo;
	}
}
