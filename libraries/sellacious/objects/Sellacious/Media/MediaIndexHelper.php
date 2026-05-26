<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

namespace Sellacious\Media;

use Exception;
use JFactory;
use Sellacious\Media\Management\MediaScope;
use Sellacious\Utilities\Timer;
use stdClass;

/**
 * Media index helper
 *
 * @package Sellacious\Media
 *
 * @since   2.5.2
 */
class MediaIndexHelper
{
	/**
	 * Start all media indexers process
	 *
	 * @param   string  $logfile
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public static function startIndexers($logfile)
	{
		$timer        = Timer::getInstance('media-index', $logfile);
		$indexersTime = [];
		$startedAt    = microtime(true);

		$indexers = MediaIndexerList::getInstance()->getIndexers();

		foreach ($indexers as $key => $indexer)
		{
			$name             = str_replace('_', ' ', ucfirst($key));
			$indexerStartedAt = microtime(true);

			$timer->enqueueMessage(sprintf('Indexing started for %s', $name));

			$indexer->setLogTimer($timer);
			$indexer->index();

			$indexerEndedAt      = microtime(true);
			$indexersTime[$name] = $indexerEndedAt - $indexerStartedAt;

			$timer->enqueueMessage(sprintf('%s indexer processed in %s seconds from total %s seconds', $name, $indexersTime[$name], $indexerEndedAt - $startedAt));
		}

		$timer->enqueueMessage(json_encode($indexersTime));
		$timer->enqueueMessage(sprintf('Total time taken for all indexers is %s sec', microtime(true) - $startedAt));

		$timer->enqueueMessage('Started linking indexed files with its relevant records');

		$linkingStartedAt = microtime(true);
		$linkersTime      = [];

		$scopes = MediaFactory::getScopes();

		foreach ($scopes as $scope)
		{
			if ($scope->canLinkFromPattern())
			{
				$linker          = new MediaLinker($scope);
				$name            = $scope->getLabel();
				$linkerStartedAt = microtime(true);

				$timer->enqueueMessage(sprintf('Linking started for %s', $name));

				$linker->setLogTimer($timer);
				$linker->link();

				$linkerEndedAt      = microtime(true);
				$linkersTime[$name] = $linkerEndedAt - $linkerStartedAt;

				$timer->enqueueMessage(sprintf('%s linker processed in %s seconds from total %s seconds', $name, $linkersTime[$name], $linkerEndedAt - $linkingStartedAt));
			}
		}

		$timer->enqueueMessage(json_encode($linkersTime));
		$timer->enqueueMessage(sprintf('Total time taken for all linkers is %s sec', microtime(true) - $linkingStartedAt));

		$timer->enqueueMessage(sprintf('Total time taken for entire process to run is %s sec', microtime(true) - $startedAt));
	}

	/**
	 * Check whether indexing of media is running or not
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 *
	 * @deprecated  Use {@var  \Sellacious\Process\ProcessLock}
	 */
	public static function isIndexingRunning(): bool
	{
		$tmp = JFactory::getConfig()->get('tmp_path');

		return file_exists($tmp . '/.s-index-media-lock');
	}

	/**
	 * Create an entry in the media table in pending state for given path with given scope
	 *
	 * @param   string      $path
	 * @param   string      $name
	 * @param   MediaScope  $scope
	 * @param   int         $recordId
	 *
	 * @return  int
	 *
	 * @since   2.5.2
	 */
	public static function saveMediaInPending(string $path, string $name, MediaScope $scope, int $recordId): int
	{
		$parser  = $scope->getPatternParser();
		$pattern = $parser->getMatchingPattern($path);

		$record = new stdClass;

		$record->table_name    = $scope->context;
		$record->context       = $scope->field;
		$record->record_id     = $recordId;
		$record->original_name = $name;
		$record->label         = $name;
		$record->group         = '';
		$record->type          = MediaHelper::getMimeType(JPATH_ROOT . '/' . $path);
		$record->size          = filesize(JPATH_ROOT . '/' . $path);
		$record->path          = $path;
		$record->is_external   = 0;
		$record->state         = 0;
		$record->params        = json_encode(['pattern' => $pattern]);

		$dbo = JFactory::getDbo();

		$record->created = JFactory::getDate()->toSql();

		$dbo->insertObject('#__sellacious_media', $record, 'id');

		return $dbo->insertid();
	}
}
