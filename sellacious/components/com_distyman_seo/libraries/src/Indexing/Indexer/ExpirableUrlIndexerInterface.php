<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Indexing\Indexer;

use Exception;

/**
 * Interface for URL Indexers which can have expired urls
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
interface ExpirableUrlIndexerInterface
{
	/**
	 * Method to expire the url when the record is deleted
	 *
	 * @param   array  $pks  The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function expire($pks);

	/**
	 * Method to reindex specific items with new last modified date
	 *
	 * @param   int[]  $pks  The primary keys of items
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function reindex($pks);
}
