<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Sync\Patch;

use Countable;
use Sellacious\Schema\Schema\TableSchema;
use Sellacious\Schema\Sync\TableDiff;

/**
 * Class holding the tables patch information
 *
 * @since   2.6.0
 */
class TablePatch implements Countable
{
	/**
	 * The relevant owner extension
	 *
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected string $owner;

	/**
	 * The base schema for this patch object
	 *
	 * @var   TableSchema
	 *
	 * @since   2.6.0
	 */
	protected TableSchema $schema;

	/**
	 * List of diff objects
	 *
	 * @var   TableDiff[]
	 *
	 * @since   2.6.0
	 */
	protected array $changes = [];

	/**
	 * Constructor
	 *
	 * @param   string       $owner
	 * @param   TableSchema  $schema
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $owner, TableSchema $schema)
	{
		$this->owner  = $owner;
		$this->schema = $schema;
	}

	/**
	 * Add a diff object to the patch
	 *
	 * @param   TableDiff  $change
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function add(TableDiff $change)
	{
		$this->changes[] = $change;
	}

	/**
	 * Get diffs by type
	 *
	 * @return  TableDiff[]
	 *
	 * @since   2.6.0
	 */
	public function getDiffs(string $type)
	{
		return array_filter($this->changes, fn($diff) => $diff->type === $type);
	}

	/**
	 * Get list of all diff objects added to this patch
	 *
	 * @return  TableDiff[]
	 *
	 * @since   2.6.0
	 */
	public function getAll()
	{
		return $this->changes;
	}

	/**
	 * Get the owner extension name
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getOwner(): string
	{
		return $this->owner;
	}

	/**
	 * Get the schema definition object
	 *
	 * @return  TableSchema
	 *
	 * @since   2.6.0
	 */
	public function getSchema(): TableSchema
	{
		return $this->schema;
	}

	/**
	 * Count number of changes
	 *
	 * @return  int
	 *
	 * @since   2.6.0
	 */
	public function count()
	{
		return count($this->changes);
	}
}
