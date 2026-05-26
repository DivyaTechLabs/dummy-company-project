<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search;

use Exception;
use Joomla\String\StringHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Search\Indexer\AbstractSearchIndexer;
use Sellacious\Search\Storage\IndexWrite\AbstractIndexWrite;

defined('_JEXEC') or die;

/**
 * Class for search indexing and lookup
 *
 * @since   2.4.0
 */
class SearchIndex
{
	/**
	 * Name of the instance
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $name;

	/**
	 * List of entries to be written to index db
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $index = array();

	/**
	 * Counter to track pending writes
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $cursor = 0;

	/**
	 * Number of records to hold before writing out data to the index table. Zero value means no auto writing.
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $implicitFlush;

	/**
	 * Storage object
	 *
	 * @var   AbstractIndexWrite
	 *
	 * @since   2.4.0
	 */
	protected $storage;

	/**
	 * The indexer instance
	 *
	 * @var  AbstractSearchIndexer
	 *
	 * @since   2.4.0
	 */
	protected $indexer;

	/**
	 * Whether partial keyword indexing is enabled
	 *
	 * @var  bool
	 *
	 * @since   2.4.0
	 */
	protected $partial = false;

	/**
	 * Minimum number of characters for each term
	 *
	 * @var int
	 *
	 * @since   2.4.0
	 */
	protected $minChars = 3;

	/**
	 * SearchIndexer constructor
	 *
	 * @param   AbstractSearchIndexer  $indexer
	 * @param   AbstractIndexWrite     $storage
	 * @param   int                    $implicitFlush
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractSearchIndexer $indexer, AbstractIndexWrite $storage, $implicitFlush = 10000)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		$this->partial       = (bool) $config->get('search_partial_word');
		$this->indexer       = $indexer;
		$this->storage       = $storage;
		$this->implicitFlush = $implicitFlush;
		$this->minChars      = (int) $config->get('search_keyword_min_chars');
	}

	/**
	 * Create individual keywords from given string / word list
	 *
	 * @param   string  $text
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function split($text)
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$iChars = $config->getString('search_ignore_chars');
		$sChars = $config->getString('search_space_chars');

		if ($sChars !== '')
		{
			$text = str_ireplace(str_split($sChars), ' ', $text);
		}

		if ($iChars !== '')
		{
			$text = str_ireplace(str_split($iChars), '', $text);
		}

		return array_values(array_filter(preg_split('/[ ]+/', StringHelper::strtolower($text))));
	}

	/**
	 * Register the keywords and document id map
	 *
	 * @param   string[]  $words
	 * @param   int       $id
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function addWords(array $words, $id)
	{
		foreach ($words as $i => $word)
		{
			$this->append($word, $id, $i + 1, 1);

			if ($this->partial)
			{
				while (strlen($word) > $this->minChars)
				{
					$word = StringHelper::substr($word, 0, -1);

					$this->append($word, $id, $i + 1);
				}
			}
		}
	}

	/**
	 * Append a new record to the index,
	 * It will be written to the storage automatically if implicit flush is enabled and threshold reached
	 * Otherwise you need to call <var>flush()</var> when needed
	 *
	 * @param   string  $term   The keyword to insert
	 * @param   int     $id     The record id
	 * @param   int     $pos    The position of the word in the text
	 * @param   int     $exact  Whether this is a full word or partial word
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function append($term, $id, $pos, $exact = 0)
	{
		$this->index[] = array('term' => $term, 'id' => $id, 'pos' => $pos, 'exact' => $exact);

		$this->cursor++;

		if ($this->implicitFlush > 0 && $this->cursor >= $this->implicitFlush)
		{
			$this->flush();
		}
	}

	/**
	 * Write-off the collected mappings to index database
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function flush()
	{
		static $count = 0;

		$count += $this->cursor;

		$this->storage->write($this->index);

		$this->indexer->enqueueMessage('Flush: ' . $count . ' ' . $this->indexer->getName() . ' at ' . microtime(true) . ' sec');

		$this->index  = array();
		$this->cursor = 0;
	}
}
