<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

namespace Sellacious\Media;

use Exception;
use Sellacious\Event\EventHelper;

defined('_JEXEC') or die;

/**
 * Registry class to handle all media indexers
 *
 * @since   2.5.2
 */
class MediaIndexerList
{
	/**
	 * @var   MediaIndexer[]
	 *
	 * @since   2.5.2
	 */
	protected array $indexers = [];

	/**
	 * @var   static
	 *
	 * @since   2.5.2
	 */
	protected static $instance;

	/**
	 * @since   2.5.2
	 */
	private function __construct()
	{
		$this->indexers = [];
	}

	/**
	 * Get singleton instance of media indexer
	 *
	 * @return  static
	 *
	 * @since   2.5.2
	 */
	public static function getInstance(): self
	{
		if (static::$instance)
		{
			return static::$instance;
		}

		$indexer = new static;

		EventHelper::trigger('onMediaIndexerLoaded', ['context' => 'sellacious.media.index', 'indexer' => $indexer]);

		return static::$instance = $indexer;
	}

	/**
	 * Register a media indexer
	 *
	 * @param   string        $key
	 * @param   MediaIndexer  $indexer
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public function register(string $key, MediaIndexer $indexer)
	{
		if (isset($this->indexers[$key]))
		{
			throw new Exception('Media indexer with same key is already registered');
		}

		$this->indexers[$key] = $indexer;
	}

	/**
	 * Get list of all media indexers instances which are registered
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	public function getIndexers(): array
	{
		return $this->indexers;
	}
}
