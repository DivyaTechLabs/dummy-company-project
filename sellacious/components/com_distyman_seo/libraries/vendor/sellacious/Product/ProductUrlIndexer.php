<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Product;

use Exception;
use JFactory;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Cache\Record\ProductCacheRecord;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Indexing\Indexer\ExpirableUrlIndexerInterface;
use Sellacious\SEO\Indexing\UrlIndexHelper;

/**
 * Class to handle the product URL and add them to index
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class ProductUrlIndexer extends AbstractUrlIndexer implements ExpirableUrlIndexerInterface
{
	/**
	 * Constructor method
	 *
	 * @param   string  $key
	 *
	 * @since   2.4.4
	 */
	public function __construct($key)
	{
		parent::__construct($key, 'product');
	}

	/**
	 * Method to build the url index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function index()
	{
		$iterated  = 0;
		$batchSize = 100000;
		$loader    = new ProductsCacheReader;

		$loader->filterValue('variant_id', '0');

		$total = $loader->getTotal();

		// We need to batch read to avoid database cursor's buffer limits
		while($iterated < $total)
		{
			$loader = new ProductsCacheReader;

			$loader->filterValue('variant_id', '0');

			$iterator = $loader->getIterator($iterated, $batchSize);

			foreach ($iterator as $product)
			{
				$indexUrl = new ProductIndexUrl($this, $product->code);

				$indexUrl->bind($product);

				$this->builder->addUrl($indexUrl);
			}

			$iterated += $batchSize;
		}

		$this->builder->flush();
	}

	/**
	 * Method to reindex specific items
	 *
	 * @param   int[]  $pks  The primary keys of items
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function reindex($pks)
	{
		$config      = ConfigHelper::getInstance('com_sellacious');
		$multiSeller = $config->getBool('multi_seller');
		$now         = JFactory::getDate()->toSql();

		foreach ($pks as $productId)
		{
			$processor = new ProductCacheRecord($productId);
			$records   = $processor->getRecords();

			foreach ($records as $record)
			{
				$product = $record->toObject();

				if ($product->variant_id > 0)
				{
					continue;
				}

				$indexUrl = new ProductIndexUrl($this, $product->code);

				$indexUrl->bind($product);
				$indexUrl->setUpdatedAt($now);

				$this->builder->addUrl($indexUrl);

				if ($multiSeller && $product->seller_uid > 0)
				{
					$code = 'P' . $product->product_id . 'V' . $product->variant_id . 'S0';

					$indexUrl = new ProductIndexUrl($this, $code);

					$indexUrl->bind($product);
					$indexUrl->setUpdatedAt($now);

					$this->builder->addUrl($indexUrl);
				}
			}
		}

		$this->builder->flush();
	}

	/**
	 * Method to expire the url when the record is deleted
	 *
	 * @param   array   $pks  The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function expire($pks)
	{
		$keys = $this->getKeys($pks);

		$this->builder->setExpired($this->getKey(), $keys, 'start');
	}

	/**
	 * Method to change the updated date of urls when any associated record of different context is changed
	 *
	 * @param   string  $event    The update event type
	 * @param   string  $context  The associated record
	 * @param   array   $pks      The list of primary keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function onUpdate($event, $context, $pks)
	{
		$db = JFactory::getDbo();

		if ($context === 'com_sellacious.product')
		{
			if (in_array($event, ['save', 'publish', 'unpublish']))
			{
				$this->reindex($pks);
			}
			elseif ($event === 'delete')
			{
				$this->expire($pks);
			}
		}
		elseif ($context === 'com_sellacious.variant')
		{
			$query = $db->getQuery(true);

			$query->select('DISTINCT a.product_id')
				->from($db->qn('#__sellacious_variants', 'a'))
				->where(sprintf('a.id IN (%s)', implode(',',  $pks)));

			$productIds = $db->setQuery($query)->loadColumn();

			$keys = $this->getKeys($productIds);

			$this->builder->setUpdate($this->getKey(), $keys, 'start');
		}
		elseif ($context === 'com_sellacious.category' || $context === 'com_sellacious.category.product')
		{
			$query = $db->getQuery(true);

			$query->select('DISTINCT a.product_id')
				->from($db->qn('#__sellacious_product_categories', 'a'))
				->where(sprintf('a.category_id IN (%s)', implode(',',  $pks)));

			$productIds = $db->setQuery($query)->loadColumn();

			$keys = $this->getKeys($productIds);

			$this->builder->setUpdate($this->getKey(), $keys, 'start');
		}
		elseif ($context === 'com_sellacious.user')
		{
			$query = $db->getQuery(true);

			$query->select('DISTINCT a.id')
				->from($db->qn('#__sellacious_products', 'a'))
				->where(sprintf('a.manufacturer_id IN (%s)', implode(',',  $pks)));

			$productIds = $db->setQuery($query)->loadColumn();

			$keys = $this->getKeys($productIds);

			$this->builder->setUpdate($this->getKey(), $keys, 'start');

			$query = $db->getQuery(true);

			if (in_array($event, ['save', 'publish', 'unpublish']))
			{
				$query->select('DISTINCT a.product_id')
					->from($db->qn('#__sellacious_product_sellers', 'a'))
					->where(sprintf('a.seller_uid IN (%s)', implode(',',  $pks)));

				$productIds = $db->setQuery($query)->loadColumn();

				$this->reindex($productIds);
			}
			elseif ($event === 'delete')
			{
				$keys = [];

				foreach ($pks as $sId)
				{
					$keys[] = 'S' . $sId;
				}

				$this->builder->setExpired($this->getKey(), $keys, 'end');
			}
		}
		elseif ($context === 'com_menus.item')
		{
			$app   = JFactory::getApplication();
			$menu  = $app->getMenu('site');
			$items = $menu->getItems('id', $pks);

			foreach ($items as $item)
			{
				if ($item->component === 'com_sellacious' && $item->query['view'] === 'product')
				{
					$urlIndexHelper = UrlIndexHelper::getInstance();

					$urlIndexHelper->addIndexer($this->getKey());

					break;
				}
			}
		}
	}

	/**
	 * Method to get the keys for records
	 *
	 * @param   array   $pks  The list of primary keys
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	protected function getKeys(array $pks)
	{
		$keys = [];

		// Manually creating 'key' here to avoid unnecessary IndexUrl instantiation
		foreach ($pks as $pId)
		{
			$keys[] = 'code:P' . $pId;
		}

		return $keys;
	}
}
