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

use JDatabaseDriver;
use Joomla\CMS\Factory;
use RuntimeException;
use SimpleXMLElement;

/**
 * Table schema loader
 *
 * @property-read  string  $name
 * @property-read  string  $engine
 * @property-read  string  $charset
 * @property-read  string  $collation
 * @property-read  string  $comment
 * @property-read  array   $columns
 * @property-read  array   $indexes
 *
 * @since   2.6.0
 */
class TableSchema
{
	/**
	 * @var  ?JDatabaseDriver
	 *
	 * @since  2.6.0
	 */
	protected ?JDatabaseDriver $db;

	/**
	 * The table name
	 *
	 * @var  string
	 *
	 * @since  2.6.0
	 */
	protected string $tableName;

	/**
	 * The data store
	 *
	 * @var  array
	 *
	 * @since  2.6.0
	 */
	protected array $data = [];

	/**
	 * Constructor
	 *
	 * @param   string  $tableName
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $tableName)
	{
		$this->db        = Factory::getDbo();
		$this->tableName = $tableName;
	}

	/**
	 * Method to check if this schema exists
	 *
	 * @return  bool
	 *
	 * @since   2.6.0
	 */
	public function exists()
	{
		return count($this->columns) > 0;
	}

	/**
	 * Getter
	 *
	 * @param   string  $key
	 *
	 * @return  mixed
	 *
	 * @since   2.6.0
	 */
	public function __get(string $key)
	{
		return $this->data[$key] ?? null;
	}

	/**
	 * Fetch the full definition of a table from the MySQL database
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since  2.6.0
	 */
	public function readTable()
	{
		$status = $this->loadStatus();

		if ($status)
		{
			$this->data['columns'] = $this->loadColumns();
			$this->data['indexes'] = $this->loadIndexes();
		}
		else
		{
			$this->data['columns'] = [];
			$this->data['indexes'] = [];
		}
	}

	/**
	 * Fetch the full definition of a table from the MySQL database
	 *
	 * @param   SimpleXMLElement  $node
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function readXml(SimpleXMLElement $node)
	{
		$this->data['name']      = (string) $node['name'];
		$this->data['engine']    = (string) $node['engine'];
		$this->data['charset']   = (string) $node['charset'];
		$this->data['collation'] = (string) $node['collation'];
		$this->data['comment']   = (string) $node['comment'] ?: null;
		$this->data['columns']   = [];
		$this->data['indexes']   = [];

		foreach ($node->column as $column)
		{
			$name    = (string) $column['name'];
			$default = isset($column['default']) ? (string) $column['default'] : null;

			$this->data['columns'][$name] = [
				'name'    => $name,
				'type'    => (string) $column['type'],
				'null'    => (string) $column['null'] === 'true',
				'default' => $default === null ? null : $this->processColumnDefault($default),
				'extra'   => (string) $column['extra'] ?: null,
				'comment' => (string) $column['comment'] ?: null,
			];
		}

		foreach ($node->index as $index)
		{
			$name = (string) $index['name'];

			$this->data['indexes'][$name] = [
				'name'    => $name,
				'unique'  => (string) $index['unique'] === 'true',
				'type'    => (string) $index['type'],
				'column'  => array_map('strval', iterator_to_array($index->column, false)),
			];
		}
	}

	/**
	 * Get table status metadata
	 *
	 * @return  ?array  Table status details
	 *
	 * @since   2.6.0
	 */
	protected function loadStatus()
	{
		$tableName = str_replace('#__', $this->db->getPrefix(), $this->tableName);

		$status = $this->db->setQuery('SHOW TABLE STATUS LIKE ' . $this->db->q($tableName))->loadAssoc();

		if ($status)
		{
			$this->data['name']      = $this->tableName;
			$this->data['engine']    = $status['Engine'];
			$this->data['charset']   = preg_replace('/_.*$/', '', $status['Collation']);
			$this->data['collation'] = $status['Collation'];
			$this->data['comment']   = $status['Comment'] ?: null;
		}

		return $status;
	}

	/**
	 * Get column definitions using DESCRIBE
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	protected function loadColumns()
	{
		$items   = [];
		$columns = $this->db->setQuery('DESCRIBE ' . $this->db->qn($this->tableName))->loadAssocList() ?: [];

		foreach ($columns as $column)
		{
			$name = $column['Field'];

			$items[$name] = [
				'name'    => $name,
				'type'    => $this->processColumnType($column['Type']),
				'null'    => $column['Null'] !== 'NO',
				'default' => isset($column['Default']) ? $this->processColumnDefault($column['Default']) : null,
				'extra'   => $column['Extra'] ? $this->processColumnExtra($column): null,
				'comment' => $column['Comment'] ?? null,
			];
		}

		return $items;
	}

	/**
	 * Get indexes for the table using SHOW INDEX
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	protected function loadIndexes()
	{
		$items   = [];
		$indexes = $this->db->setQuery('SHOW INDEX FROM ' . $this->db->qn($this->tableName))->loadAssocList() ?: [];

		foreach ($indexes as $index)
		{
			$name = $index['Key_name'];

			if (!isset($items[$name]))
			{
				$items[$name] = [
					'name'   => $index['Key_name'],
					'unique' => $index['Non_unique'] == 0,
					'type'   => $index['Index_type'],
					'column' => [],
				];
			}

			$items[$name]['column'][] = $index['Column_name'];
		}

		return $items;
	}

	/**
	 * Get attributes as an array
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	public function toArray()
	{
		return $this->data;
	}

	/**
	 * Process the 'type' attribute from column definition
	 *
	 * @param   string  $type
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function processColumnType($type)
	{
		if (preg_match('/^int\(\d+\)$/', $type))
		{
			$type = 'int';
		}

		return $type;
	}

	/**
	 * Process the 'extra' attribute from column definition
	 *
	 * @param   array  $column
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function processColumnExtra(array $column)
	{
		$extra = $column['Extra'];

		if (strtoupper($extra) === 'AUTO_INCREMENT')
		{
			$extra = 'AUTO_INCREMENT';
		}
		elseif (stripos($extra, 'on update CURRENT_TIMESTAMP') !== false)
		{
			$extra = 'ON UPDATE CURRENT_TIMESTAMP';
		}
		elseif (stripos($column['Default'], 'CURRENT_TIMESTAMP') !== false)
		{
			$extra = null;
		}

		return $extra;
	}

	/**
	 * Process the 'default' attribute from column definition
	 *
	 * @param   string  $value
	 *
	 * @return  ?string
	 *
	 * @since   __VERSION__
	 */
	protected function processColumnDefault(string $value)
	{
		return $value === 'NULL' ? null : (stripos($value, 'CURRENT_TIMESTAMP') !== false ? 'CURRENT_TIMESTAMP' : $value);
	}
}
