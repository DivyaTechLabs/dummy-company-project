<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Builder\Adapter\Product;

use Exception;
use Joomla\Registry\Registry;
use Sellacious\Cache\Builder\AbstractCacheBuilder;
use Sellacious\Cache\Builder\Adapter\AbstractCacheAdapter;
use SellaciousHelper;

class UniqueFieldsAdapter extends AbstractCacheAdapter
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
		static $columns = array();

		$helper       = SellaciousHelper::getInstance();
		$uniqueFields = $helper->product->getAllowedUniqueFields(true);

		foreach ($uniqueFields as $uniqueField)
		{
			$columns[$uniqueField] = 'string';
		}

		return $columns;
	}

	/**
	 * Method to set unique fields to the product object
	 *
	 * @param   Registry  $product  The product object
	 *
	 * @since   2.4.0
	 */
	public static function setUniqueFields(Registry $product)
	{
		$t = microtime(true);

		$helper       = SellaciousHelper::getInstance();
		$uniqueFields = $helper->product->getAllowedUniqueFields();
		$productId    = (int) $product->get('product_id');
		$variantId    = (int) $product->get('variant_id');
		$sellerUid    = (int) $product->get('seller_uid');

		$barcodeProductId = $variantId > 0 ? 0 : $productId;

		// Preload if necessary
		BarcodeAdapter::preloadForProduct($productId);

		foreach ($uniqueFields as $uniqueField)
		{
			$parts = explode('.', $uniqueField);

			if (isset($parts[1]) && $parts[1] == 'barcodes')
			{
				$barcodeType = $parts[2];
				$prefix      = $parts[0] == 'seller' ? $parts[0] : 'product';
				$sUid        = $parts[0] == 'seller' ? $sellerUid : 0;
				$record      = BarcodeAdapter::getRecord($barcodeProductId, $variantId, $sUid);
				$record      = new Registry($record);

				$product->set('x_unique_' . $prefix . '_' . $barcodeType, $record->get($barcodeType, ''));
			}
			elseif ($parts[0] == 'basic')
			{
				$product->set('x_unique_' . $parts[1], $product->get($parts[1]));
			}
		}

		AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);
	}
}
