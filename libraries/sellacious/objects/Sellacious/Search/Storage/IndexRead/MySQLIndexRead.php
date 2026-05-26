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
use JDatabaseQuery;
use JText;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Cache\Storage\MySQL\MySQLCacheStorageRead;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\MySQL\MySQLDatabaseDriver;
use Sellacious\Search\IndexHelper;
use Sellacious\Search\SearchIndex;

defined('_JEXEC') or die;

/**
 * Index read class for MySQL search
 *
 * @since   2.4.0
 */
class MySQLIndexRead extends AbstractIndexRead
{
	/**
	 * Internal database connection instance
	 *
	 * @var   MySQLDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * Connect to the storage database
	 *
	 * @return  MySQLDatabaseDriver
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		if (!$this->dbo)
		{
			$dbo   = MySQLCacheStorageRead::getDbo();
			$query = $dbo->getQuery(true);

			$query->select('schema_version')->from('schema_version')->where('tbl_name = ' . $dbo->q($this->getTableName()));

			try
			{
				$ver     = $dbo->setQuery($query)->loadResult();
				$version = IndexHelper::getSchemaVersion();
				$match   = version_compare($version, $ver, '==');
			}
			catch (Exception $e)
			{
				$match = false;
			}

			if (!$match)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ERROR_SEARCH_INDEX_OUTDATED_VERSION'));
			}

			$this->dbo = $dbo;
		}

		return $this->dbo;
	}

	/**
	 * Set the storage table name and assign as current working table
	 *
	 * @param   string  $tableName  Table Name
	 * @param   string  $prefix     Table Prefix
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function useTable($tableName, $prefix = 'search_index_')
	{
		parent::useTable($tableName, $prefix);

		$this->dbo = null;
	}

	/**
	 * Method to check whether the search index is available
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isIndexed()
	{
		try
		{
			// Version mismatch will error out
			$dbo = $this->getDbo();

			// Call to un-exising table will error out
			return (bool) $dbo->setQuery('SELECT 1 FROM ' . $dbo->qn($this->getTableName()), 0, 1)->loadResult();
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Find the records matching the given keywords
	 *
	 * @param   string  $keyword  Search keyword
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getMatches($keyword)
	{
		$words = SearchIndex::split($keyword);

		if (count($words) === 0)
		{
			return array();
		}

		$where = array();
		$dbo   = $this->getDbo();
		$query = $dbo->getQuery(true);

		$query->select('id')->from($this->getTableName())->group('id');

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('search_partial_word'))
		{
			$query->order('SUM(exact = 1) DESC');
			$query->order('SUM(exact = 0) DESC');
		}
		else
		{
			$query->where('exact = 1');
			$query->order('SUM(1) DESC');
		}

		foreach ($words as $word)
		{
			$where[] = 'term = ' . $dbo->q($word);
		}

		$query->where('(' . implode(' OR ', $where) . ')');

		$matches = $dbo->setQuery($query, 0, 200)->loadColumn();

		return $matches;
	}

	/**
	 * Add filter by search index matching to the cache reader
	 *
	 * @param   ProductsCacheReader  $loader  Cache Reader
	 * @param   string[]             $words   Search Keywords
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function addIndexQuery(ProductsCacheReader $loader, $words)
	{
		$sub   = $this->getIndexQuery($words);
		$query = $loader->getQuery();

		$query->join('inner',  '(' . $sub . ') AS sub ON ((sub.index_doc_id = product_id AND variant_id = 0) OR sub.index_doc_id = (-variant_id))');

		// Any cache specific orderings will be added at a later stage,
		// so those can't override this. Hence, safe for now!
		$query->order('sub.exact_rank DESC, sub.part_rank DESC');
	}

	/**
	 * Find the records matching the given keywords from the index
	 *
	 * @param   string[]  $words  Search Keywords
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getIndexQuery($words)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);
		$where = array();

		$query->select('i.id AS index_doc_id')
			->from($db->qn($this->getTableName(), 'i'))
			->group('i.id');

		$config  = ConfigHelper::getInstance('com_sellacious');
		$partial = (int) $config->get('search_partial_word');

		if ($partial)
		{
			$query->select('SUM(i.exact = 1) AS exact_rank, SUM(i.exact = 0) AS part_rank');
		}
		else
		{
			$query->select('COUNT(1) AS exact_rank, 0 AS part_rank');
			$query->where('i.exact = 1');
		}

		$query->select('MIN(i.pos) AS pos_rank');

		foreach ($words as $word)
		{
			$where[] = 'i.term = ' . $db->q($word);
		}

		$query->where('(' . implode(' OR ', $where) . ')')->having('exact_rank + part_rank = ' . count($words));

		return $query;
	}
}
