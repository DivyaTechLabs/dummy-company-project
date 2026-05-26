<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access.
namespace Sellacious\Media;

use DateTime;
use DateTimeZone;
use Exception;
use JFactory;
use JPath;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Sellacious\Utilities\Timer;
use stdClass;

defined('_JEXEC') or die;

/**
 * Index media for given pattern so that it can be loaded for records directly
 *
 * @since   2.5.2
 */
class MediaIndexer
{
	const EXPIRED = 0;

	const INDEXED = 1;

	use HasLogger;

	/**
	 * @var  array
	 *
	 * @since   2.5.2
	 */
	protected array $patterns;

	/**
	 * @var   int
	 *
	 * @since   2.5.2
	 */
	protected int $totalProcessed = 0;

	/**
	 * @var  stdClass[]
	 *
	 * @since   2.5.2
	 */
	protected array $queue = [];

	/**
	 * @param   array  $patterns
	 *
	 * @since   2.5.2
	 */
	public function __construct(array $patterns)
	{
		$this->patterns = $patterns;
	}

	/**
	 * Index all media from provided pattern directory
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public function index()
	{
		$t1 = microtime(true);

		$this->log(sprintf('Started indexing for %s', implode(',', $this->patterns)));

		$this->createTemporaryTable();

		$this->log('Populating file paths in temporary table');

		$this->populateTemporaryTable();

		$this->log(sprintf('Finished populating file paths in temporary table in %s sec', microtime(true) - $t1));

		$this->log('Merging temporary table changes with original table');

		$this->mergeTemporaryTableWithOriginal();

		$this->dropTemporaryTable();

		$this->log(sprintf('Indexing of %s files completed in %s sec', $this->totalProcessed, microtime(true) - $t1));
	}

	/**
	 * Create a temporary table which can be used to store newly indexed/re-indexed paths
	 *
	 * @since   2.5.2
	 */
	protected function createTemporaryTable()
	{
		$dbo = JFactory::getDbo();

		$dbo->dropTable('#__tmp_sellacious_files_index');

		$query = $dbo->getTableCreate('#__sellacious_files_index');
		$query = str_replace('sellacious_files_index', 'tmp_sellacious_files_index', array_shift($query));

		return $dbo->setQuery($query)->execute();
	}

	/**
	 * Collect all paths in a temporary table
	 *
	 * @since   2.5.2
	 */
	public function populateTemporaryTable()
	{
		$this->queue = [];

		foreach ($this->patterns as $pattern)
		{
			$t = microtime(true);

			$this->log(sprintf('Populating file paths for %s', $pattern));

			$this->addPathsToQueueFor($pattern);

			$this->addTimeTaken($pattern, microtime(true) - $t);
		}

		if (count($this->queue))
		{
			$this->flush();
		}

		$this->log(json_encode($this->timeTaken));
	}

	/**
	 * Add paths of given pattern to queue for inserting in table
	 *
	 * @param   string  $pattern
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function addPathsToQueueFor(string $pattern)
	{
		$path  = strpos($pattern, '%') === false ? $pattern : substr($pattern, 0, strpos($pattern, '%'));
		$path  = str_replace(DIRECTORY_SEPARATOR, '/', $path);
		$path  = JPath::clean(rtrim($path, '/'));
		$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(JPATH_SITE . DIRECTORY_SEPARATOR . $path, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);

		foreach ($files as $file)
		{
			if ($file->isFile())
			{
				$record  = new stdClass;
				$relPath = str_replace(JPATH_SITE, '', $file->getRealPath());
				$utcTime = new DateTime('@' . $file->getMTime(), new DateTimeZone('UTC'));

				$record->path    = ltrim(str_replace('\\', '/', $relPath), '/');
				$record->created = $utcTime->format('Y-m-d H:i:s');
				$record->pattern = $pattern;

				$this->queue[] = $record;

				if (count($this->queue) > 1000)
				{
					$this->flush();

					$this->queue = [];
				}
			}
		}
	}

	/**
	 * Insert queued files paths to index table
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function flush()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->insert('#__tmp_sellacious_files_index')
			->columns($db->quoteName(['path', 'path_cs', 'state', 'modified', 'ref_pattern']));

		foreach ($this->queue as $record)
		{
			$query->values(implode(',', [$db->q($record->path), $db->q($record->path), $db->q(static::INDEXED), $db->q($record->created), $db->q($record->pattern)]));
		}

		$db->setQuery($query . ' ON DUPLICATE KEY UPDATE modified = modified')->execute();

		$this->totalProcessed += count ($this->queue);

		$this->log(sprintf('Flushed %s file paths in temporary table', $this->totalProcessed));
	}

	/**
	 * Merge populated temporary table with original table
	 *
	 * @since   2.5.2
	 */
	protected function mergeTemporaryTableWithOriginal()
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->update('#__sellacious_files_index');

		foreach ($this->patterns as $pattern)
		{
			$query->where('ref_pattern = ' . $dbo->q($pattern), 'OR');
		}

		$query->set('state = ' . (int) static::EXPIRED);
		$dbo->setQuery($query)->execute();

		$cols  = implode(',', $dbo->qn(['path', 'path_cs', 'state', 'modified', 'ref_pattern']));
		$query = sprintf(
			'INSERT INTO %s (%s) SELECT %s FROM %s ON DUPLICATE KEY UPDATE %s',
			$dbo->qn('#__sellacious_files_index'),
			$cols,
			$cols,
			$dbo->qn('#__tmp_sellacious_files_index', 'tmp_sfi'),
			'path = VALUES(path), path_cs = VALUES(path_cs), state = VALUES(state), modified = VALUES(modified), ref_pattern = VALUES(ref_pattern)'
		);

		$dbo->setQuery($query)->execute();
	}

	/**
	 * Delete temporary table after merge process completes
	 *
	 * @since   2.5.2
	 */
	protected function dropTemporaryTable()
	{
		$dbo = JFactory::getDbo();

		$dbo->dropTable('#__tmp_sellacious_files_index');
	}
}
