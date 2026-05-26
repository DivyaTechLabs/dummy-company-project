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

class PsxElectronicAdapter extends AbstractCacheAdapter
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
		// No typecasting required as not used in filtering
		static $columns = array(
			'delivery_mode'   => 'string',
			'download_limit'  => 'int',
			'download_period' => 'string',
			'preview_mode'    => 'string',
			'preview_url'     => 'string',
		);

		return $columns;
	}

	public function getRecord($psxId)
	{
		$t = microtime(true);

		$query = $this->getQuery();

		$query->where('psx_id = ' . (int) $psxId);

		$obj = $this->db->setQuery($query)->loadObject();

		AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);

		return $obj;
	}

	protected function getQuery()
	{
		static $query;

		if (!$query)
		{
			$query = $this->db->getQuery(true);

			$query->select('delivery_mode, download_limit, download_period, preview_mode, preview_url');
			$query->from($this->db->quoteName('#__sellacious_eproduct_sellers'));
		}

		return clone $query;
	}
}
