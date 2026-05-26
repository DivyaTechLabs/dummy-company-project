<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Variant;

use JFactory;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Product\ProductIndexUrl;

/**
 * Class to handle a Variant URL in sitemaps
 *
 * @since    2.4.4
 */
class VariantIndexUrl extends ProductIndexUrl
{
	/**
	 * Method to get the last modified date
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	protected function calculateUpdatedAt()
	{
		if (!$this->record)
		{
			return '';
		}

		$lastUpdated = max($this->record->product_created, $this->record->product_modified);

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.created, a.modified')
			->from($db->qn('#__sellacious_variants', 'a'))
			->where('a.id = ' . $this->record->variant_id)
			->where('a.product_id = ' . $this->record->product_id);

		$result = $db->setQuery($query)->loadObject();

		return $result ? max($lastUpdated, $result->created, $result->modified) : $lastUpdated;
	}
}
