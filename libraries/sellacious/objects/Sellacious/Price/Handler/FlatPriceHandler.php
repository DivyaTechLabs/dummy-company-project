<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Price\Handler;

use Exception;
use JFactory;
use Joomla\Registry\Registry;
use stdClass;

defined('_JEXEC') or die;

/**
 * Handler class for flat pricing
 *
 * @since   2.4.0
 */
class FlatPriceHandler extends BasicPriceHandler
{
	/**
	 * Get the full layout name for a given sub-path
	 *
	 * @param   string  $layout  The layout file sub-path
	 * @param   string  $client  The active cms application name for the layout
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getLayout($layout, $client = null)
	{
		if (!$client)
		{
			try
			{
				$app    = JFactory::getApplication();
				$client = $app->getName();
			}
			catch (Exception $e)
			{
				$client = 'site';
			}
		}

		return sprintf('sellacious.pricing-type.%s.%s.%s', 'basic', $client, $layout);
	}

	/**
	 * Get the price records for given product-variant-seller that will be stored in the cache.
	 * The original prices without shoprules should be stored aside as well, it will be used in {@see  processCacheProduct()}
	 * Must also set: `list_price`, `basic_price`, `sales_price` properties. These will be used for sorting and filtering.
	 *
	 * @param   int         $productId  Product id
	 * @param   Registry[]  $items      The registry object with all attributes populated for cache record
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setPricesForCache($productId, array &$items)
	{
		foreach ($items as $item)
		{
			if ($item->get('pricing_type') === $this->getName())
			{
				$this->processPricesForCache($item);

				$b = abs($item->get('sales_price')) >= CURRENCY_PRECISION;

				$item->set('price_valid', $b ? 1 : 0);
				$item->set('show_buy_now', $b ? 1 : 0);
			}
		}
	}
}
