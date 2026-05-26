<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Search\Storage\IndexWrite;

use Exception;

defined('_JEXEC') or die;

/**
 * Class AbstractIndexWrite
 *
 * @package  Sellacious\Search
 *
 * @since    2.4.0
 */
abstract class AbstractIndexWrite
{
	/**
	 * Whether accessing as a temporary storage
	 *
	 * @var    boolean
	 *
	 * @since  2.4.0
	 */
	protected $temporary;

	/**
	 * Storage table name
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $tableName;

	/**
	 * Storage table name prefix
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $tablePrefix;

	/**
	 * Constructor
	 *
	 * @param   bool  $temporary  Is temporary storage
	 *
	 * @since   2.4.0
	 */
	public function __construct($temporary = false)
	{
		$this->temporary = $temporary;
	}

	/**
	 * Check whether this is accessed as a temporary storage
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isTemporary()
	{
		return $this->temporary;
	}

	/**
	 * Create the storage table and assign as current working table
	 *
	 * @param   string  $tableName  Table Name
	 * @param   string  $prefix     Table Name Prefix
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setupTable($tableName, $prefix = 'search_index_')
	{
		$this->tableName   = $tableName;
		$this->tablePrefix = $prefix;
	}

	/**
	 * Clear the assigned current working table
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function releaseTable()
	{
		$this->tableName   = null;
		$this->tablePrefix = null;
	}

	/**
	 * Create the storage table
	 *
	 * @param   bool  $temporary  Is temporary table
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function getTableName($temporary = null);

	/**
	 * Write the index in the database during full rebuild
	 *
	 * @param   string[][]  $index  Data to store as index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function write(array $index);

	/**
	 * Remove the search indexes for give items
	 *
	 * @param   int[]  $pks   Keys, based on which indexing record will be deleted.
	 *                        This could be productIds/variantIds/sellerIds/categoryIds
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function clearIndex(array $pks);

	/**
	 * Do any table specific finalisation process
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	abstract public function finaliseTable();

	/**
	 * Finalise the entire indexing batch
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	abstract public function finalise();
}
