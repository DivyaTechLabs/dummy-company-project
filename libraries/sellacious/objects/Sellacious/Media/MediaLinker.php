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

use Exception;
use JFactory;
use JFile;
use JFolder;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Media\Management\MediaScope;
use stdClass;

defined('_JEXEC') or die;

/**
 * Link indexed media of given context so that it can be attached with records directly
 *
 * @since   2.5.2
 */
class MediaLinker
{
	use HasLogger;

	/**
	 * @var  MediaScope
	 *
	 * @since   2.5.2
	 */
	protected MediaScope $scope;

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
	 * @param   MediaScope  $scope
	 *
	 * @since   2.5.2
	 */
	public function __construct(MediaScope $scope)
	{
		$this->scope = $scope;
	}

	/**
	 * Attach media records and copy item to standard directory
	 *
	 * @since   2.5.2
	 */
	public function link()
	{
		$t1 = microtime(true);

		$this->log('Reading data in batch of 100000');

		$this->queue = [];

		$total     = 0;
		$batchSize = 100000;

		do
		{
			$parser  = $this->scope->getPatternParser();
			$records = $parser->getRecords($total, $batchSize);

			foreach ($records as $record)
			{
				$t2 = microtime(true);

				$paths = $parser->parse($record);

				$this->addTimeTaken('parsing', microtime(true) - $t2);

				if (count($paths))
				{
					$t3 = microtime(true);

					$this->linkToRecord($paths, $record);

					$this->addTimeTaken('linking', microtime(true) - $t3);
				}
			}

			$iterated = $records->count();
			$total   += $iterated;

			$this->log(json_encode($this->timeTaken));
			$this->log(sprintf('Processed linking for total %s records in %s sec', $total, microtime(true) - $t1));

			// We need to batch read to avoid database buffered query limits
		} while ($iterated == $batchSize);

		$this->removeDeadEntries();

		$this->log(json_encode($this->timeTaken));
		$this->log(sprintf('%s File paths are associated in %s sec', $this->totalProcessed, microtime(true) - $t1));
	}

	/**
	 * Copy media which are indexed in lookup table to their standard directory and link with media record
	 *
	 * @param   array     $paths
	 * @param   stdClass  $record
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	protected function linkToRecord(array $paths, stdClass $record)
	{
		$t1 = microtime(true);

		$matches = $this->ilookup($paths);

		if (count($matches))
		{
			$linked = $this->getAlreadyLinked($matches, $record);
		}

		$this->addTimeTaken('lookup', microtime(true) - $t1);

		foreach ($matches as $path)
		{
			if (isset($linked[$path->id]) && strtotime($linked[$path->id]->modified) < strtotime($path->modified))
			{
				$this->queue[$path->id] = $this->replaceMedia($linked[$path->id], $path);
			}
			elseif (!isset($linked[$path->id]))
			{
				// We will consider reattaching in case of deleted as well
				$this->queue[$path->id] = $this->copyMedia($path, $record);
			}

			if (count($this->queue) > 1000)
			{
				$this->flush();
			}
		}

		if (count($this->queue))
		{
			$this->flush();
		}
	}

	/**
	 * Search for matching given paths to attach in lookup table in case-insensitive manner
	 *
	 * @param   array  $paths
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.5.2
	 */
	protected function ilookup(array $paths): array
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('*')
			->from('#__sellacious_files_index');

		foreach ($paths as $path)
		{
			$query->where('(state = ' . (int) MediaIndexer::INDEXED . ' AND path LIKE ' . $db->q(str_replace(DIRECTORY_SEPARATOR, '/', $path) . '%') . ')', 'OR');
		}

		return $db->setQuery($query)->loadObjectList();
	}

	/**
	 * Get matching paths which are already linked in past linking or recently in same linking with given record
	 *
	 * @param   stdClass[]  $paths
	 * @param   stdClass    $record
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.5.2
	 */
	protected function getAlreadyLinked(array $paths, stdClass $record): array
	{
		$ids   = ArrayHelper::getColumn($paths, 'id');
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->select('a.media_id, a.path_id, a.modified, m.record_id as m_record_id, m.created as m_created, m.modified as m_modified')
			->from('#__sellacious_files_index_linked as a')
			->leftJoin('#__sellacious_media as m ON a.media_id = m.id AND m.table_name = ' . $dbo->q($this->scope->context) . ' AND m.context = ' . $dbo->q($this->scope->field) . ' AND m.record_id = ' . (int) $record->id)
			->where('a.path_id IN (' . implode(',', $dbo->q($ids)) . ')')
			->where('m.id IS NOT NULL');

		$res = $dbo->setQuery($query)->loadObjectList();

		$linked = [];

		foreach ($res as $item)
		{
			$item->modified = strtotime($item->m_modified) < strtotime($item->m_created) ? $item->m_created : $item->m_modified;

			$linked[$item->path_id] = $item;
		}

		return $linked;
	}

	/**
	 * Replace given file on linked media
	 *
	 * @param   stdClass  $linkedMedia  The already attached media
	 * @param   stdClass  $indexedPath  The indexed path of file which will be replaced with
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	protected function replaceMedia(stdClass $linkedMedia, stdClass $indexedPath): int
	{
		$ext      = pathinfo($indexedPath->path, PATHINFO_EXTENSION);
		$toDir    = $this->scope->getPath($linkedMedia->m_record_id);
		$destPath = MediaHelper::generateFilename('@@-*', $indexedPath->path, $ext, $toDir);

		if (!JFolder::exists(JPATH_ROOT . '/' . dirname($destPath)))
		{
			JFolder::create(JPATH_ROOT . '/' . dirname($destPath), 0755);
		}

		if (!JFile::copy($indexedPath->path, $destPath, JPATH_ROOT))
		{
			throw new Exception('File copy failed: ' . $indexedPath->path . ' => ' . $destPath);
		}

		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->select('*')
			->from('#__sellacious_media')
			->where('id = ' . (int) $linkedMedia->media_id);

		$media = $dbo->setQuery($query)->loadObject();

		if ($media)
		{
			$query = $dbo->getQuery(true);

			$query->update('#__sellacious_media')
				->set('path = ' . $dbo->q($destPath))
				->set('state = 0')
				->set('modified = ' . $dbo->q(JFactory::getDate()->toSql()))
				->where('id = ' . (int) $linkedMedia->media_id);

			$dbo->setQuery($query)->execute();

			return $linkedMedia->media_id;
		}
		else
		{
			return MediaIndexHelper::saveMediaInPending($destPath, basename($indexedPath->path), $this->scope, $linkedMedia->m_record_id);
		}
	}

	/**
	 * Copy new file to given record
	 *
	 * @param   stdClass  $path
	 * @param   stdClass  $record
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	protected function copyMedia(stdClass $path, stdClass $record): int
	{
		$ext      = pathinfo($path->path, PATHINFO_EXTENSION);
		$toDir    = $this->scope->getPath($record->id);
		$destPath = MediaHelper::generateFilename('@@-*', $path->path, $ext, $toDir);

		if (!JFolder::exists(JPATH_ROOT . '/' . dirname($destPath)))
		{
			JFolder::create(JPATH_ROOT . '/' . dirname($destPath), 0755);
		}

		if (!JFile::copy($path->path, $destPath, JPATH_ROOT))
		{
			throw new Exception('File copy failed: ' . $path->path . ' => ' . $destPath);
		}

		return MediaIndexHelper::saveMediaInPending($destPath, basename($path->path), $this->scope, $record->id);
	}

	/**
	 * Flush queue and update linker's table and media table
	 *
	 * @since   2.5.2
	 */
	protected function flush()
	{
		$now   = JFactory::getDate()->toSql();
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->insert('#__sellacious_files_index_linked')
			->columns($dbo->qn(['path_id', 'media_id', 'modified']));

		foreach ($this->queue as $pathId => $mediaId)
		{
			$query->values(implode(',', $dbo->q([$pathId, $mediaId, $now])));
		}

		$query = sprintf($query . ' ON DUPLICATE KEY UPDATE modified = %s', $dbo->q($now));

		$dbo->setQuery($query)->execute();

		$query = $dbo->getQuery(true);

		$query->update('#__sellacious_media')
			->set('state = 1')
			->where('id IN (' . implode(',', $dbo->q(array_values($this->queue))) . ')');

		$dbo->setQuery($query)->execute();

		$this->totalProcessed += count($this->queue);

		$this->log(sprintf('Added entries for %s media for their records', $this->totalProcessed));

		$this->queue = [];
	}

	/**
	 * Remove those linked entries whose media items are no longer available
	 *
	 * @since   2.5.2
	 */
	protected function removeDeadEntries()
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$idsQuery = $dbo->getQuery(true);

		$idsQuery->select('id')
			->from('#__sellacious_media');

		$query->delete('#__sellacious_files_index_linked')
			->where('media_id NOT IN (' . $idsQuery .')');

		return $dbo->setQuery($query)->execute();
	}
}
