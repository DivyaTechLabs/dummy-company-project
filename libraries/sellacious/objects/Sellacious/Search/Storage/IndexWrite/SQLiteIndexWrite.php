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
use JFactory;
use JFile;
use JFolder;
use JPath;
use JText;
use PDO;
use Sellacious\Search\IndexHelper;

defined('_JEXEC') or die;

/**
 * Class SQLiteIndexWrite
 *
 * @package  Sellacious\Search
 *
 * @since    2.4.0
 */
class SQLiteIndexWrite extends AbstractIndexWrite
{
	/**
	 * Internal database connection instance
	 *
	 * @var   PDO
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * Internal database connection instance for cache db
	 *
	 * @var   PDO
	 *
	 * @since   2.4.0
	 */
	protected $cache;

	/**
	 * Connect to the storage database
	 *
	 * @return  PDO
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function connect()
	{
		$filename = static::getFilename('search');
		$version  = IndexHelper::getSchemaVersion();

		// If we need a temporary storage, start from an empty file
		if ($this->isTemporary())
		{
			$filename .= '.tmp';

			if (file_exists($filename))
			{
				JFile::delete($filename);
			}
		}

		if (!JFolder::exists(dirname($filename)))
		{
			JFolder::create(dirname($filename));
		}

		$dbo = new PDO('sqlite:' . $filename);

		$dbo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$dbo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

		$dbo->exec('PRAGMA user_version = ' . $version);

		return $dbo;
	}

	/**
	 * Connect to the storage database
	 *
	 * @return  PDO
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		if (!$this->dbo)
		{
			$this->dbo = $this->connect();
		}

		return $this->dbo;
	}

	/**
	 * Create the storage table
	 *
	 * @param   string  $tableName  Table name
	 * @param   string  $prefix     Table name prefix
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setupTable($tableName, $prefix = 'search_index_')
	{
		parent::setupTable($tableName, $prefix);

		if ($this->isTemporary())
		{
			$this->initialiseTable($this->getDbo());
		}
	}

	/**
	 * Initialise the index table
	 *
	 * @param   PDO  $dbo  SQLite index database driver
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function initialiseTable($dbo)
	{
		$tableName = $this->getTableName(false);

		$dbo->exec(sprintf('DROP TABLE IF EXISTS %1$s', $tableName));

		$dbo->exec(sprintf('CREATE TABLE IF NOT EXISTS %1$s (term VARCHAR, id INT, pos INT, exact INT)', $tableName));

		$dbo->exec(sprintf('CREATE UNIQUE INDEX idx_%1$s_terms ON %2$s (term, id)', $this->tableName, $tableName));
		$dbo->exec(sprintf('CREATE UNIQUE INDEX idx_%1$s_term_pos ON %2$s (term, id, pos)', $this->tableName, $tableName));
		$dbo->exec(sprintf('CREATE UNIQUE INDEX idx_%1$s_term_pos_exact ON %2$s (term, id, pos, exact)', $this->tableName, $tableName));
	}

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
	public function write(array $index)
	{
		if (count($index) === 0)
		{
			return;
		}

		$dbo = $this->getDbo();

		try
		{
			// Table name is used original, the db file itself is temporary
			$tableName = $this->getTableName(false);
			$query     = sprintf('REPLACE INTO %s (term, id, pos, exact) VALUES (:term, :id, :pos, :exact);', $tableName);
			$statement = $dbo->prepare($query);

			$dbo->beginTransaction();

			foreach ($index as $row)
			{
				$statement->execute($row);
			}

			$dbo->commit();
		}
		catch (Exception $e)
		{
			if ($dbo->inTransaction())
			{
				$dbo->rollBack();
			}

			throw $e;
		}
	}

	/**
	 * Remove the search indexes for give items
	 *
	 * @param   int[]  $pks  Keys, based on which indexing record will be deleted.
	 *                       This could be productIds/variantIds/sellerIds/categoryIds
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function clearIndex(array $pks)
	{
		if ($pks)
		{
			// Table name is used original, the db file itself is temporary
			$tableName = $this->getTableName(false);

			$this->getDbo()->exec(sprintf('DELETE FROM %s WHERE id IN (%s)', $tableName, implode(', ', $pks)));
		}
	}

	/**
	 * Do any table specific finalisation process
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function finaliseTable()
	{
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
	public function getTableName($temporary = null)
	{
		if (!$this->tableName)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_SEARCH_INDEX_WRITE_TABLE_NOT_INITIALISED'));
		}

		return $this->tablePrefix . $this->tableName;
	}

	/**
	 * Replace the existing database with the newly created temporary storage
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function finalise()
	{
		if ($this->isTemporary())
		{
			$filename = static::getFilename('search');

			JFile::delete($filename);

			if (IS_WIN)
			{
				// File lock is not released at this point, so just copy! Fixes for later.
				JFile::copy($filename . '.tmp', $filename);
			}
			else
			{
				JFile::move($filename . '.tmp', $filename);
			}
		}
	}

	/**
	 * Method to get the file name for the index database for given object type
	 *
	 * @param   string  $element  The item type being indexed
	 * @param   string  $secret   The secret key to encode filename, uses JConfig->secret if omitted
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function getFilename($element, $secret = null)
	{
		$secret   = $secret ?: (string) JFactory::getConfig()->get('secret');
		$filename = JPath::clean($element . '-' . md5($element . $secret));

		return JPATH_SELLACIOUS . '/cache/sellacious/' . $filename . '.ssi';
	}
}
