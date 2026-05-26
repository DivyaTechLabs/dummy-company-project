<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Schema;

use Sellacious\Schema\SchemaHelper;
use SimpleXMLElement;

/**
 * Class to get the table and schema list for an installed extension
 *
 * @since   2.6.0
 */
abstract class AbstractSchemaReader
{
	/**
	 * The extension name
	 *
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected string $name;

	/**
	 * @var   TableSchema[]
	 *
	 * @since   2.6.0
	 */
	protected array $schema = [];

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $name)
	{
		$this->name = $name;
	}

	/**
	 * Read schema data from the respective extension's schema XML file
	 *
	 * @return  static
	 *
	 * @since   2.6.0
	 */
	public function readXml()
	{
		$this->schema = [];

		$path = $this->getSchemaPath();

		if (file_exists($path))
		{
			$xml = simplexml_load_file($path);

			if ($xml instanceof SimpleXMLElement)
			{
				foreach ($xml->table as $element)
				{
					$name = (string) $element['name'];

					if ($name)
					{
						$schema = new TableSchema($name);

						$schema->readXml($element);

						$this->schema[$name] = $schema;
					}
				}
			}
		}

		return $this;
	}

	/**
	 * Method to get table schema list for the loaded extension
	 *
	 * @return  static
	 *
	 * @since   2.6.0
	 */
	public function readInstalled()
	{
		$this->schema = [];

		$tables = $this->getTables();

		foreach ($tables as $table)
		{
			$schema = new TableSchema($table);

			$schema->readTable();

			if ($schema->exists())
			{
				$this->schema[$schema->name] = $schema;
			}
		}

		return $this;
	}

	/**
	 * Get all the found table schema definitions
	 * NOTE: Call readXml() or readInstalled() before calling this method
	 *
	 * @return  TableSchema[]  Parsed schema data
	 *
	 * @since   2.6.0
	 */
	public function getSchema(): array
	{
		return $this->schema;
	}

	/**
	 * Get the path to schema file for current extension
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	abstract public function getSchemaPath(): string;

	/**
	 * Get the installation sql file path for auto-detection
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	abstract public function getInstallSqlPath(): string;

	/**
	 * Get list of table names for this extension
	 *
	 * @return  string[]
	 *
	 * @since   2.6.0
	 */
	public function getTables(): array
	{
		$path = $this->getSchemaPath();

		if (!file_exists($path))
		{
			$sqlPath = $this->getInstallSqlPath();

			return SchemaHelper::getTablesFromInstallSql($sqlPath);
		}

		$xml    = simplexml_load_file($path);
		$tables = [];

		if ($xml instanceof SimpleXMLElement)
		{
			foreach ($xml->table as $element)
			{
				if ((string) $element['name'])
				{
					$tables[] = (string) $element['name'];
				}
			}
		}

		return $tables;
	}
}
