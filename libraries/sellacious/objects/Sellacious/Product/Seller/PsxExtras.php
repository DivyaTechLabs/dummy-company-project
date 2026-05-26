<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Product\Seller;

// No direct access.
defined('_JEXEC') or die;

use JDatabaseQuery;
use Joomla\CMS\Factory;
use stdClass;

/**
 * Save and retrieve product-seller (PSX) extra information
 *
 * @since   2.6.2
 */
class PsxExtras
{
	const TABLE_NAME = '#__sellacious_psx_extras';

	/**
	 * Get Additional information for product-seller combo
	 *
	 * @param   integer  $productId  ID of the product
	 * @param   integer  $sellerUid  User ID of the seller
	 *
	 * @return  stdClass|null
	 *
	 * @since   2.6.2
	 */
	public static function getByProductSeller(int $productId, int $sellerUid): ?stdClass
	{
		$db    = Factory::getDbo();
		$query = self::getQuery()
			->join('left', $db->qn('#__sellacious_product_sellers', 'psx') . ' ON psx.id = a.psx_id')
			->where('psx.product_id = ' . $productId)
			->where('psx.seller_uid = ' . $sellerUid);

		$data = $db->setQuery($query)->loadObject();

		if ($data)
		{
			self::processData($data);
		}

		return $data;
	}

	/**
	 * Get Additional information for product-seller combo
	 *
	 * @param   integer  $psxId  Product-seller record ID
	 *
	 * @return  stdClass|null
	 *
	 * @since   2.6.2
	 */
	public static function getByPsxId(int $psxId): ?stdClass
	{
		$db    = Factory::getDbo();
		$query = self::getQuery()->where('a.psx_id = ' . $psxId);

		$data = $db->setQuery($query)->loadObject();

		if ($data)
		{
			self::processData($data);
		}

		return $data;
	}

	/**
	 * Save additional information for PSX
	 *
	 * @param   integer   $psxId  PSX ID
	 * @param   stdClass  $data   Data to save
	 *
	 * @return  boolean
	 *
	 * @since   2.6.2
	 */
	public static function save(int $psxId, stdClass $data): bool
	{
		$db   = Factory::getDbo();
		$info = static::getByPsxId($psxId);

		$data->psx_id = $psxId;

		if ($info)
		{
			return $db->updateObject(self::TABLE_NAME, $data, ['psx_id']);
		}
		else
		{
			return $db->insertObject(self::TABLE_NAME, $data, 'id');
		}
	}

	/**
	 * Get base query
	 *
	 * @return  JDatabaseQuery|string
	 *
	 * @since   2.6.2
	 */
	protected static function getQuery()
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.package, a.date_code, a.on_order_qty, a.on_order_delivery')
			->from($db->qn(self::TABLE_NAME, 'a'));

		return $query;
	}

	/**
	 * @param   stdClass  $data  PSX extra data
	 *
	 * @return  void
	 *
	 * @since  2.6.2
	 */
	protected static function processData(stdClass $data): void
	{
		$db = Factory::getDbo();

		if ($data->date_code && $data->date_code !== $db->getNullDate())
		{
			$data->date_code = Factory::getDate($data->date_code)->format('m/d/Y');
		}

		if ($data->on_order_delivery && $data->on_order_delivery !== $db->getNullDate())
		{
			$data->on_order_delivery = Factory::getDate($data->on_order_delivery)->format('m/d/Y');
		}
	}
}
