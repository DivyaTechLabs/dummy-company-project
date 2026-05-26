<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Indexer;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use Sellacious\Search\SearchIndex;

/**
 * Indexer class for product sellers search
 *
 * @since   2.4.0
 */
class SellersSearchIndexer extends AbstractSearchIndexer
{
	/**
	 * Perform the index operation by adding keywords to $index object
	 *
	 * @param   int[]  $pks
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function index(array $pks = array())
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.user_id AS store_id, a.title, a.store_name')
			->from($db->qn('#__sellacious_sellers', 'a'))
			->where('a.state = 1');

		if ($pks)
		{
			$query->where('a.id IN (' . implode(', ', $pks) . ')');
		}

		$iterator = $db->setQuery($query)->getIterator();

		if ($iterator)
		{
			foreach ($iterator as $i => $obj)
			{
				$this->index->addWords(SearchIndex::split($obj->title), $obj->store_id);
				$this->index->addWords(SearchIndex::split($obj->store_name), $obj->store_id);

				if ($i > 0 && $i % 200 === 0)
				{
					$this->enqueueMessage('Processed ' . ($i + 1) . ' stores at ' . microtime(true) . ' sec');
				}
			}

			$this->index->flush();

			$this->enqueueMessage('Processed all stores at ' . microtime(true) . ' sec');
		}
	}
}
