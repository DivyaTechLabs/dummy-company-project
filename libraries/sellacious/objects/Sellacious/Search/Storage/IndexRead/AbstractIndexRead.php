<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Storage\IndexRead;

use Exception;
use JText;
use Sellacious\Cache\Reader\ProductsCacheReader;

defined('_JEXEC') or die;

abstract class AbstractIndexRead
{
	/**
	 * Storage table name
	 *
	 * @var    string
	 *
	 * @since   2.4.0
	 */
	protected $tableName;

	/**
	 * Storage table name prefix
	 *
	 * @var    string
	 *
	 * @since   2.4.0
	 */
	protected $tablePrefix;

	/**
	 * Set the storage table name and assign as current working table
	 *
	 * @param   string  $tableName
	 * @param   string  $prefix
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function useTable($tableName, $prefix = 'search_index_')
	{
		$this->tableName   = $tableName;
		$this->tablePrefix = $prefix;
	}

	/**
	 * Method to check whether the search index is available
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	abstract public function isIndexed();

	/**
	 * Create the storage table
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTableName()
	{
		if (!$this->tableName)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_SEARCH_INDEX_READ_TABLE_NOT_INITIALISED'));
		}

		return $this->tablePrefix . $this->tableName;
	}

	/**
	 * Add filter by search index matching to the cache reader
	 *
	 * @param   ProductsCacheReader  $loader
	 * @param   string[]             $words
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function addIndexQuery(ProductsCacheReader $loader, $words);

	/**
	 * Find the records matching the given keywords
	 *
	 * @param   string  $keyword
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function getMatches($keyword);
}
