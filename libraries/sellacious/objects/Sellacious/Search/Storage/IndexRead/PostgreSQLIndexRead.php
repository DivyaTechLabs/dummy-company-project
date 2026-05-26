<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Search\Storage\IndexRead;

use Exception;
use JDatabaseQuery;
use JText;
use Sellacious\Cache\Storage\PostgreSQL\PostgreSQLCacheStorageRead;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\PostgreSQL\PostgreSQLDatabaseDriver;
use Sellacious\Search\IndexHelper;
use Sellacious\Search\SearchIndex;

defined('_JEXEC') or die;

/**
 * @package   Sellacious\Search
 *
 * @since     2.4.0
 */
class PostgreSQLIndexRead extends MySQLIndexRead
{
	/**
	 * Internal database connection instance
	 *
	 * @var     PostgreSQLDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * Connect to the storage database
	 *
	 * @return  PostgreSQLDatabaseDriver
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		if (!$this->dbo)
		{
			$dbo   = PostgreSQLCacheStorageRead::getDbo();
			$query = $dbo->getQuery(true);

			$query->select('schema_version')
				->from('schema_version')
				->where('tbl_name = ' . $dbo->q($this->getTableName()));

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

		$where  = array();
		$dbo    = $this->getDbo();
		$query  = $dbo->getQuery(true);
		$config = ConfigHelper::getInstance('com_sellacious');

		$query->select('id')->from($this->getTableName())->group('id');

		if ($config->get('search_partial_word'))
		{
			$query->select('COUNT(*) filter (where i.exact = 1) AS exact_rank, COUNT(*) filter (where i.exact = 0) AS part_rank');
			$query->having('COUNT(*) filter (where i.exact = 1) + COUNT(*) filter (where i.exact = 0) = ' . count($words));
		}
		else
		{
			$query->select('COUNT(1) AS exact_rank, 0 AS part_rank');
			$query->where('i.exact = 1');
			$query->having('COUNT(1) = ' . count($words));
		}

		$query->select('MIN(i.pos) AS pos_rank');

		foreach ($words as $word)
		{
			$where[] = 'i.term = ' . $dbo->q($word);
		}

		$query->where('(' . implode(' OR ', $where) . ')');

		$matches = $dbo->setQuery($query, 0, 200)->loadColumn();

		return $matches;
	}

	/**
	 * Find the records matching the given keywords from the index
	 *
	 * @param   string[]  $words  The List of all words to match against.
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

		$query->select('MIN(i.pos) AS pos_rank');

		foreach ($words as $word)
		{
			$where[] = 'i.term = ' . $db->q($word);
		}

		$query->where('(' . implode(' OR ', $where) . ')');

		if ($partial)
		{
			$query->select('COUNT(*) filter (where i.exact = 1) AS exact_rank, COUNT(*) filter (where i.exact = 0) AS part_rank');
			$query->having('COUNT(*) filter (where i.exact = 1) + COUNT(*) filter (where i.exact = 0) = ' . count($words));
		}
		else
		{
			$query->select('COUNT(1) AS exact_rank, 0 AS part_rank');
			$query->where('i.exact = 1');
			$query->having('COUNT(1) = ' . count($words));
		}

		return $query;
	}
}
