<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Builder\Adapter\Product;

use Exception;
use Sellacious\Cache\Builder\AbstractCacheBuilder;
use Sellacious\Cache\Builder\Adapter\AbstractCacheAdapter;

class PhysicalAdapter extends AbstractCacheAdapter
{
	/**
	 * Get the list of cache columns
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getColumns()
	{
		// Type casting would not be necessary as these columns will
		// not be used for filtering records
		return array(
			'length' => 'string',
			'width'  => 'string',
			'height' => 'string',
			'weight' => 'string',
		);
	}

	public function getRecord($productId)
	{
		$t = microtime(true);

		$query = $this->db->getQuery(true);

		$query->select('a.length, a.width, a.height, a.weight')
			->from($this->db->qn('#__sellacious_product_physical', 'a'))
			->where('a.product_id = ' . (int) $productId);

		$obj = $this->db->setQuery($query)->loadObject();

		AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);

		return $obj;
	}
}
