<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.
namespace Sellacious\Cache\Record;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Cache\Builder\Adapter\Product\BarcodeAdapter;
use Sellacious\Cache\Builder\Adapter\Product\CategoryAdapter;
use Sellacious\Cache\Builder\Adapter\Product\ListingAdapter;
use Sellacious\Cache\Builder\Adapter\Product\ManufacturerAdapter;
use Sellacious\Cache\Builder\Adapter\Product\PhysicalAdapter;
use Sellacious\Cache\Builder\Adapter\Product\ProductAdapter;
use Sellacious\Cache\Builder\Adapter\Product\PsxAdapter;
use Sellacious\Cache\Builder\Adapter\Product\PsxElectronicAdapter;
use Sellacious\Cache\Builder\Adapter\Product\PsxPackageAdapter;
use Sellacious\Cache\Builder\Adapter\Product\PsxPhysicalAdapter;
use Sellacious\Cache\Builder\Adapter\Product\SellerAdapter;
use Sellacious\Cache\Builder\Adapter\Product\SpecificationAdapter;
use Sellacious\Cache\Builder\Adapter\Product\SplCategoryAdapter;
use Sellacious\Cache\Builder\Adapter\Product\UniqueFieldsAdapter;
use Sellacious\Cache\Builder\Adapter\Product\VariantAdapter;
use Sellacious\Cache\Builder\Adapter\Product\VsxAdapter;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroups;
use Sellacious\Price\PriceHelper;
use SellaciousHelper;
use stdClass;

/**
 * @package   Sellacious\Cache
 *
 * @since   2.4.0
 */
class ProductCacheRecord
{
	/**
	 * The table columns for this record type
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected static $columns = array();

	/**
	 * Sellacious application helper
	 *
	 * @var    SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * Sellacious configuration object
	 *
	 * @var  Config
	 *
	 * @since   2.4.0
	 */
	protected $config;

	/**
	 * @var  integer
	 *
	 * @since   2.4.0
	 */
	protected $productId;

	/**
	 * @var  Registry
	 *
	 * @since   2.4.0
	 */
	protected $registry;

	/**
	 * @var  Registry[]
	 *
	 * @since   2.4.0
	 */
	protected $sellers = array();

	/**
	 * @var  Registry[]
	 *
	 * @since   2.4.0
	 */
	protected $variants = array();

	/**
	 * Prices records for products / sellers
	 *
	 * @var  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $prices;

	/**
	 * @var  Registry[]
	 *
	 * @since   2.4.0
	 */
	protected $items = array();

	/**
	 * Constructor
	 *
	 * @param   integer  $productId  The productId whose record is going to be retrieved
	 *
	 * @since   2.4.0
	 */
	public function __construct($productId)
	{
		try
		{
			$this->registry  = null;
			$this->productId = (int) $productId;
			$this->helper    = SellaciousHelper::getInstance();
			$this->config    = ConfigHelper::getInstance('com_sellacious');
		}
		catch (Exception $e)
		{
			// Not happening
		}
	}

	/**
	 * Get the column names for the cache table
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getColumns()
	{
		if (static::$columns)
		{
			return static::$columns;
		}

		$cols = array();

		$cols[] = ProductAdapter::getColumns();
		$cols[] = ManufacturerAdapter::getColumns();
		$cols[] = CategoryAdapter::getColumns();
		$cols[] = PhysicalAdapter::getColumns();
		$cols[] = PsxAdapter::getColumns();
		$cols[] = SellerAdapter::getColumns();
		$cols[] = ListingAdapter::getColumns();
		$cols[] = PsxPhysicalAdapter::getColumns();
		$cols[] = PsxElectronicAdapter::getColumns();
		$cols[] = PsxPackageAdapter::getColumns();
		$cols[] = SplCategoryAdapter::getColumns();
		$cols[] = VariantAdapter::getColumns();
		$cols[] = VsxAdapter::getColumns();
		$cols[] = BarcodeAdapter::getColumns();
		$cols[] = UniqueFieldsAdapter::getColumns();

		$cols[] = array(
			'code'                    => 'string',
			'seller_list'             => 'string',
			'seller_count'            => 'int',
			'variant_count'           => 'int',
			'product_rating'          => 'string',
			'order_count'             => 'int',
			'order_units'             => 'int',
			'related_products'        => 'string',
			'related_parent_products' => 'string',
			'product_uid'             => 'string',
			'listings_by_type'        => 'string',
		);

		$cols[] = array(
			'product_price'                   => 'float',
			'variant_price'                   => 'float',
			'list_price'                      => 'float',
			'basic_price'                     => 'float',
			'sales_price'                     => 'float',
			'alt_price'                       => 'float',
			'alt_price_fx'                    => 'float',
			'range_min_price'                 => 'float',
			'range_min_price_fx'              => 'float',
			'range_max_price'                 => 'float',
			'range_max_price_fx'              => 'float',
			'advance_prices'                  => 'string',
			'clients_quantity_min'            => 'string',
			'clients_advance_prices'          => 'string',
			'clients_alt_prices'              => 'string',
			'clients_alt_prices_fx'           => 'string',
			'clients_range_min_prices'        => 'string',
			'clients_range_min_prices_fx'     => 'string',
			'clients_range_max_prices'        => 'string',
			'clients_range_max_prices_fx'     => 'string',
			'sales_price_fx'                  => 'float',
			'price_valid'                     => 'int',
			'show_buy_now'                    => 'int',
		);

		$cols[] = array(
			'total_stock_capacity' => 'int',
			'total_order_count'    => 'int',
			'total_order_units'    => 'int',
			'product_min_price_fx' => 'float',
			'product_max_price_fx' => 'float',
		);

		$cols[] = array(
			'batch_id'              => 'string',
			'seller_batch_id'       => 'string',
			'is_visible'            => 'int',
			'invalid_reason'        => 'string',
			'group_invalid_reasons' => 'string',
			'is_special'            => 'int',
			'is_first'              => 'int',
			'is_preferred'          => 'int',
			'is_seller_preferred'   => 'int',
		);

		$config = ConfigHelper::getInstance('com_sellacious');

		if (count($config->getArray('product_unique_fields')) > 0)
		{
			$cols[] = ['duplicate_product_id' => 'int'];
		}

		$columns = array_reduce($cols, 'array_merge', array());

		// Allow plugins to extend
		$arguments = array('context' => 'com_sellacious.cache', 'name' => 'products', 'columns' => &$columns);

		$event = EventHelper::trigger('onFetchCacheColumns', $arguments);
		$cols  = $event->getArgument('columns');

		if ($cols)
		{
			$columns = $cols;
		}

		$items = array();

		// B/C when datatype was not implemented
		foreach ($columns as $col => $t)
		{
			if (is_numeric($col))
			{
				$col = $t;
				$t   = null;
			}

			$items[$col] = $t;
		}

		foreach ($items as $column => $type)
		{
			CacheFieldsFactory::addGenericColumn($column, $type);
		}

		$psColumns = ProductAdapter::getSortableColumns();

		foreach ($psColumns as $colName => $orderings)
		{
			CacheFieldsFactory::addGenericSortableColumn($colName, $orderings);
		}

		SpecificationAdapter::registerSpecificationFields();

		// All columns set, now prepare return value (only for main table) for backward compatibility
		$genericColumns = CacheFieldsFactory::getGenericColumns();
		$csColumns      = CacheFieldsFactory::getCategorizedSortColumns(null, true);

		static::$columns = array_replace($genericColumns, $csColumns);

		return static::$columns;
	}

	/**
	 * Get the column names for the cache table indexes
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getIndexes()
	{
		$indexes = array(
			array('product_id'),
			array('seller_uid'),
			array('variant_id'),
			array('manufacturer_id'),
			array('product_id', 'seller_uid'),
			array(true, 'product_id', 'variant_id', 'seller_uid'),
			array('product_title', 'local_sku', 'manufacturer_sku'),
			array('product_title'),
			array('local_sku'),
			array('product_sku'),
			array('manufacturer_sku'),
			array('is_visible', 'no_stock'),
			array('batch_id'),
			array('is_visible'),
			array('is_first'),
			array('is_preferred'),
			array('is_seller_preferred'),
			array('batch_id', 'is_visible'),
			array('batch_id', 'is_preferred'),
			array('no_stock'),
			array('sales_price'),
			array('product_lat', 'product_lng'),
			array('store_lat', 'store_lng'),
			array('sales_price_fx'),
			array('product_active'),
			array('owner_uid'),
			array('variant_active'),

			array('product_id', 'variant_id'),
			array('product_id', 'variant_id', 'product_active'),
			array('product_id', 'variant_id', 'is_listed'),
			array('product_id', 'variant_id', 'is_listed', 'product_active'),
			array('product_id', 'variant_id', 'no_stock'),
			array('product_id', 'variant_id', 'no_stock', 'product_active'),
			array('product_id', 'variant_id', 'is_visible'),
			array('product_id', 'variant_id', 'is_visible', 'product_active'),
			array('product_id', 'variant_id', 'product_active', 'manufacturer_id', 'manufacturer_state'),
			array('product_id', 'variant_id', 'product_active', 'duplicate_product_id'),

			array('variant_id', 'product_active'),
			array('variant_id', 'is_listed'),
			array('variant_id', 'is_listed', 'product_active'),
			array('variant_id', 'no_stock'),
			array('variant_id', 'no_stock', 'product_active'),
			array('variant_id', 'is_visible'),
			array('variant_id', 'is_visible', 'product_active'),
		);

		$config = ConfigHelper::getInstance('com_sellacious');

		if (count($config->getArray('product_unique_fields')) > 0)
		{
			$indexes[] = array('duplicate_product_id');
		}

		$sortColumns = CacheFieldsFactory::getGenericSortColumns();

		foreach ($sortColumns as $colName => $column)
		{
			$indexes[] = array($colName);
		}

		return $indexes;
	}

	/**
	 * Load the data for all variants and sellers for this product to be stored in the cache
	 *
	 * @return  Registry[]  List of cache records for this product
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getRecords()
	{
		$this->loadProduct();

		if ($this->registry)
		{
			$this->loadCategories();

			$this->loadSellerList();

			$this->loadVariantList();

			$this->loadTypeAttributes();

			$this->loadTypeAttributesSeller();

			$this->loadListing();

			$this->loadSpecialCategories();

			$this->loadRelatedProducts();

			$this->batchProcess();
		}

		return $this->items;
	}

	/**
	 * Method to load the product record for the active product
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadProduct()
	{
		$item = ProductAdapter::getRecord($this->productId);

		if ($item)
		{
			$this->registry = new Registry($item);

			if ($item->manufacturer_id)
			{
				$user = ManufacturerAdapter::getRecord($item->manufacturer_id);

				if ($user)
				{
					$this->registry->loadObject($user);
				}
			}
		}
	}

	/**
	 * Method to load the list of sellers for the active product
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadSellerList()
	{
		$records = PsxAdapter::getRecord($this->productId);
		$count   = 0;

		foreach ($records as $psx)
		{
			$uid    = (int) $psx->seller_uid;
			$seller = SellerAdapter::getRecord($uid);

			if ($seller)
			{
				if ($seller->seller_active)
				{
					$count++;
				}

				if (!$psx->psx_country && !$psx->psx_state && !$psx->psx_district
					&& !$psx->psx_city && !$psx->psx_locality && !$psx->psx_sublocality && !$psx->psx_zip)
				{
					$psx->psx_country     = $seller->store_country;
					$psx->psx_state       = $seller->store_state;
					$psx->psx_district    = $seller->store_district;
					$psx->psx_city        = $seller->store_city;
					$psx->psx_locality    = $seller->store_locality;
					$psx->psx_sublocality = $seller->store_sublocality;
					$psx->psx_zip         = $seller->store_zip;
				}

				if (!$psx->product_lat && !$psx->product_lng)
				{
					$psx->product_lat = $seller->store_lat;
					$psx->product_lng = $seller->store_lng;
				}
			}

			$registry = new Registry;

			$registry->loadObject($psx);
			$registry->loadObject($seller);

			$this->sellers[$uid] = $registry;
		}

		$this->registry->set('seller_list', array_keys($this->sellers));
		$this->registry->set('seller_count', $count);
	}

	/**
	 * Method to load the list of variants for the active product
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadVariantList()
	{
		if ($this->config->get('multi_variant'))
		{
			$adapter  = new VariantAdapter;
			$variants = $adapter->getRecord($this->productId);

			foreach ($variants as $vid => $record)
			{
				$this->variants[$vid] = new Registry($record);
			}

			$this->registry->set('variant_count', count($this->variants));
		}
	}

	/**
	 * Method to load the list of categories for the active product
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadCategories()
	{
		$adapter = new CategoryAdapter;
		$obj     = $adapter->getRecord($this->productId);

		$this->registry->loadObject($obj);
	}

	/**
	 * Method to load the product type specific attributes for the active product
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadTypeAttributes()
	{
		if ($this->registry->get('product_type') === 'physical')
		{
			$adapter = new PhysicalAdapter;

			$obj = $adapter->getRecord($this->productId);

			$this->registry->loadObject($obj);
		}
	}

	/**
	 * Method to load the product type specific attributes for the active product for each seller
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadTypeAttributesSeller()
	{
		$type = $this->registry->get('product_type');

		switch ($type)
		{
			case 'electronic':
				$adapter = new PsxElectronicAdapter;
				break;
			case 'physical':
				$adapter = new PsxPhysicalAdapter;
				break;
			case 'package':
				$adapter = new PsxPackageAdapter;
				break;
			default:
				return;
		}

		foreach ($this->sellers as $sKey => $seller)
		{
			$obj = $adapter->getRecord($seller->get('psx_id'));

			$this->sellers[$sKey]->loadObject($obj);
		}
	}

	/**
	 * Method to load the listing attributes for the active product and each of its sellers
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadListing()
	{
		foreach ($this->sellers as $seller)
		{
			$obj = ListingAdapter::getRecord($this->productId, $seller->get('seller_uid'));

			if ($obj)
			{
				$seller->loadObject($obj);
			}
		}
	}

	/**
	 * Method to load the special categories associated with the active product and each of its sellers
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadSpecialCategories()
	{
		$adapter = new SplCategoryAdapter;

		foreach ($this->sellers as $seller)
		{
			$obj = $adapter->getRecord($this->productId, $seller->get('seller_uid'));

			$seller->loadObject($obj);
		}
	}

	/**
	 * Load related parent products for the product
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadRelatedProducts()
	{
		// Initialise
		$relatedParents  = array();
		$relatedChildren = array();

		// Load products which have marked the product as related in each group
		$childGroups = RelatedGroups::getByChild($this->productId);

		foreach ($childGroups as $childGroupId => $childGroup)
		{
			$relatedParents[$childGroupId] = $childGroup->getParentsOf($this->productId);
		}

		// Load related products under this product in each group
		$parentGroups = RelatedGroups::getByParent($this->productId);

		foreach ($parentGroups as $parentGroupId => $parentGroup)
		{
			$relatedChildren[$parentGroupId] = $parentGroup->getChildrenOf($this->productId);
		}

		// Load related products from collections
		$collections = RelatedGroups::getCollections($this->productId);

		foreach ($collections as $collectionId => $collection)
		{
			$relatedChildren[$collectionId] = $collection->getChildrenOf($this->productId);
		}

		$this->registry->set('related_parent_products', $relatedParents);
		$this->registry->set('related_products', $relatedChildren);
	}

	/**
	 * Process the records for caching
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function batchProcess()
	{
		if ($this->sellers)
		{
			foreach ($this->sellers as $seller)
			{
				$registry = new Registry;

				$registry->merge($this->registry);
				$registry->merge($seller);

				$specifications = SpecificationAdapter::getRecord($this->productId);

				$registry->loadArray($specifications);

				$this->append($this->makeRecord($registry, $specifications));

				if ($this->config->get('multi_variant'))
				{
					$adapter = new VsxAdapter;

					foreach ($this->variants as $variant)
					{
						$vsx = $adapter->getRecord($variant->get('variant_id'), $seller->get('seller_uid'));

						if ($vsx)
						{
							$this->append($this->makeRecord($registry, $specifications, $variant, $vsx));
						}
					}
				}
			}
		}
		else
		{
			$registry = new Registry;

			$registry->merge($this->registry);

			$specifications = SpecificationAdapter::getRecord($this->productId);

			$registry->loadArray($specifications);

			$this->append($this->makeRecord($registry, $specifications));

			if ($this->config->get('multi_variant'))
			{
				foreach ($this->variants as $variant)
				{
					$this->append($this->makeRecord($registry, $specifications, $variant));
				}
			}
		}

		BarcodeAdapter::clearMemory($this->productId, $this->variants);

		$this->addPrices();

		foreach ($this->items as $item)
		{
			$salesPrice = $item->get('sales_price');
			$advPrices  = $item->get('advance_prices') ?: array();
			$forex      = $item->get('forex_rate');

			$item->set('sales_price_fx', round($salesPrice * $forex, 6));

			// Default values
			$altPrice      = $salesPrice;
			$rangeMinPrice = $salesPrice;
			$rangeMaxPrice = $salesPrice;

			// Set alternate prices
			if ($advPrices)
			{
				$pricesByLowestQty    = ArrayHelper::sortObjects($advPrices, array('is_fallback', 'qty_min'));
				$pricesByLowestFirst  = ArrayHelper::sortObjects($advPrices, array('is_fallback', 'basic_price'));
				$pricesByHighestFirst = ArrayHelper::sortObjects($advPrices, array('basic_price'), -1);
				$lowestQtyPrice       = reset($pricesByLowestQty);
				$lowestPrice          = reset($pricesByLowestFirst);
				$highestPrice         = reset($pricesByHighestFirst);
				$altPrice             = $lowestQtyPrice->basic_price;
				$rangeMinPrice        = $lowestPrice->basic_price;
				$rangeMaxPrice        = $highestPrice->basic_price;
			}

			$altPrice        = $altPrice ?: 0.00;
			$altPriceFx      = $altPrice ? round($altPrice * $forex, 6) : 0.00;
			$rangeMinPrice   = $rangeMinPrice ?: 0.00;
			$rangeMinPriceFx = $rangeMinPrice ? round($rangeMinPrice * $forex, 6) : 0.00;
			$rangeMaxPrice   = $rangeMaxPrice ?: 0.00;
			$rangeMaxPriceFx = $rangeMaxPrice ? round($rangeMaxPrice * $forex, 6) : 0.00;

			$item->set('alt_price', $altPrice);
			$item->set('alt_price_fx', $altPriceFx);
			$item->set('range_min_price', $rangeMinPrice);
			$item->set('range_min_price_fx', $rangeMinPriceFx);
			$item->set('range_max_price', $rangeMaxPrice);
			$item->set('range_max_price_fx', $rangeMaxPriceFx);

			$clientsAltPrices = $clientsAltPricesFx = $clientsRangeMinPrices = $clientsRangeMinPricesFx = $clientsRangeMaxPrices = $clientsRangeMaxPricesFx = array();

			foreach ((array) $item->get('clients_advance_prices') as $clientId => $advPrices)
			{
				// Default values
				$clientsAltPrices[$clientId]      = $salesPrice;
				$clientsRangeMinPrices[$clientId] = $salesPrice;
				$clientsRangeMaxPrices[$clientId] = $salesPrice;

				// Set alternate prices
				if ($advPrices)
				{
					$pricesByLowestQty                      = ArrayHelper::sortObjects($advPrices, array('is_fallback', 'qty_min'));
					$pricesByLowestFirst                    = ArrayHelper::sortObjects($advPrices, array('is_fallback', 'basic_price'));
					$pricesByHighestFirst                   = ArrayHelper::sortObjects($advPrices, array('basic_price'), -1);
					$lowestQtyPrice                         = reset($pricesByLowestQty);
					$lowestPrice                            = reset($pricesByLowestFirst);
					$highestPrice                           = reset($pricesByHighestFirst);
					$clientsAltPrices[$clientId]             = $lowestQtyPrice->basic_price;
					$clientsRangeMinPrices[$clientId]        = $lowestPrice->basic_price;
					$clientsRangeMaxPrices[$clientId]        = $highestPrice->basic_price;
				}

				$clientsAltPrices[$clientId]        = $clientsAltPrices[$clientId] ?: 0.00;
				$clientsAltPricesFx[$clientId]      = $clientsAltPrices[$clientId] ? round($clientsAltPrices[$clientId] * $forex, 6) : 0.00;
				$clientsRangeMinPrices[$clientId]   = $clientsRangeMinPrices[$clientId] ?: 0.00;
				$clientsRangeMinPricesFx[$clientId] = $clientsRangeMinPrices[$clientId] ? round($clientsRangeMinPrices[$clientId] * $forex, 6) : 0.00;
				$clientsRangeMaxPrices[$clientId]   = $clientsRangeMaxPrices[$clientId] ?: 0.00;
				$clientsRangeMaxPricesFx[$clientId] = $clientsRangeMaxPrices[$clientId] ? round($clientsRangeMaxPrices[$clientId] * $forex, 6) : 0.00;
			}

			$item->set('clients_alt_prices', $clientsAltPrices);
			$item->set('clients_alt_prices_fx', $clientsAltPricesFx);
			$item->set('clients_range_min_prices', $clientsRangeMinPrices);
			$item->set('clients_range_min_prices_fx', $clientsRangeMinPricesFx);
			$item->set('clients_range_max_prices', $clientsRangeMaxPrices);
			$item->set('clients_range_max_prices_fx', $clientsRangeMaxPricesFx);
		}

		EventHelper::trigger('onProcessCacheRecord', array('context' => 'com_sellacious.product', 'items' => &$this->items));

		$uniqueFields = $this->config->getArray('product_unique_fields');

		if (count($uniqueFields) > 0)
		{
			$fields = [
				'basic.local_sku'         => ['original' => 'a.local_sku', 'cache_col' => 'local_sku'],
				'basic.manufacturer_sku'  => ['original' => 'a.manufacturer_sku', 'cache_col' => 'manufacturer_sku'],
				'seller.barcodes.barcode' => ['original' => 'b.barcode', 'cache_col' => 'seller_barcode'],
				'basic.barcodes.barcode'  => ['original' => 'b.barcode', 'cache_col' => 'product_barcode'],
				'basic.barcodes.ean13'    => ['original' => 'b.ean13', 'cache_col' => 'product_ean13'],
				'basic.barcodes.ean8'     => ['original' => 'b.ean8', 'cache_col' => 'product_ean8'],
				'basic.barcodes.jan13'    => ['original' => 'b.jan13', 'cache_col' => 'product_jan13'],
				'basic.barcodes.isbn'     => ['original' => 'b.isbn', 'cache_col' => 'product_isbn'],
				'basic.barcodes.issn'     => ['original' => 'b.issn', 'cache_col' => 'product_issn'],
				'basic.barcodes.upca'     => ['original' => 'b.upca', 'cache_col' => 'product_upca'],
				'basic.barcodes.upce'     => ['original' => 'b.upce', 'cache_col' => 'product_upce'],
				'basic.barcodes.itf14'    => ['original' => 'b.itf14', 'cache_col' => 'product_itf14'],
			];

			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select('a.id')
				->from('#__sellacious_products as a')
				->leftJoin('#__sellacious_pvs_barcodes as b ON a.id = b.product_id');

			foreach ($uniqueFields as $field)
			{
				switch($field)
				{
					case 'basic.local_sku':
					case 'basic.manufacturer_sku':
						$query->where(sprintf('(%s = %s AND a.id != %s AND a.created < %s)', $db->qn($fields[$field]['original']), $db->q($item->get($fields[$field]['cache_col'])), (int) $item->get('product_id'), $db->q($item->get('product_created'))), 'OR');
						break;
					case 'seller.barcodes.barcode':
						$query->where(sprintf('(%s = %s AND b.seller_uid != 0 AND a.id != %s AND a.created < %s)', $db->qn($fields[$field]['original']), $db->q($item->get($fields[$field]['cache_col'])), (int) $item->get('product_id'), $db->q($item->get('product_created'))), 'OR');
						break;
					default:
						$query->where(sprintf('(%s = %s AND b.variant_id = 0 AND a.id != %s AND a.created < %s)', $db->qn($fields[$field]['original']), $db->q($item->get($fields[$field]['cache_col'])), (int) $item->get('product_id'), $db->q($item->get('product_created'))), 'OR');
						break;
				}
			}

			$res = (array) $db->setQuery($query)->loadColumn();

			foreach ($this->items as $item)
			{
				$item->set('duplicate_product_id', $res ? $res[0] : 0);
			}
		}

		$this->processAggregate();

		$this->checkListable();

		$byType = $this->getListingsByType();

		foreach ($this->items as $item)
		{
			$item->set('listings_by_type', $byType);
		}

		EventHelper::trigger('onAfterProcessCacheRecord', array('context' => 'com_sellacious.product', 'items' => &$this->items));
	}

	/**
	 * Method to populate variant level record from base product record
	 *
	 * @param   Registry  $registry        The base record object with just the common values for all variants
	 * @param   array     $specifications  The main product specifications, @see   getSpecifications(), unused for now, for later
	 * @param   Registry  $variant         The variant record, @see  loadVariantList()
	 * @param   stdClass  $vsx             The variant-seller attributes, @see   getVsx()
	 *
	 * @return  Registry
	 *
	 * @since   2.4.0
	 */
	protected function makeRecord(Registry $registry, $specifications = array(), $variant = null, $vsx = null)
	{
		$item = new Registry;

		$item->merge($registry);

		if ($variant)
		{
			$item->merge($variant);
		}

		if ($vsx)
		{
			$item->loadObject($vsx);
		}

		$variantId  = (int) $item->get('variant_id');
		$sellerUid  = (int) $item->get('seller_uid');
		$orderCount = 0;
		$orderUnits = 0;

		if ($sellerUid)
		{
			$orderCount = $this->helper->order->getOrderCount($this->productId, $variantId, $sellerUid);
			$orderUnits = $this->helper->order->getOrderCount($this->productId, $variantId, $sellerUid, true);
		}

		if ($this->config->get('product_rating'))
		{
			$item->set('product_rating', $this->helper->rating->getProductRating($this->productId, $variantId));
		}

		if ($variantId)
		{
			$item->loadArray(SpecificationAdapter::getRecord($this->productId, $variantId));
		}

		BarcodeAdapter::setValues($item);
		UniqueFieldsAdapter::setUniqueFields($item);

		$sSep = $this->config->get('multi_seller') == 2;
		$vSep = $this->config->get('multi_variant') == 2;
		$fmt  = 'P%1$d' . ($vSep ? 'V%2$d' : '') . ($sSep ? 'S%3$d' : '');

		$code    = $this->helper->product->getCode($this->productId, $variantId, $sellerUid);
		$batchId = sprintf($fmt, $this->productId, $variantId, $sellerUid);

		$sellerFmt     = 'P%1$d' . ($vSep ? 'V%2$d' : '') . 'S%3$d';
		$sellerBatchId = sprintf($sellerFmt, $this->productId, $variantId, $sellerUid);

		$item->set('code', $code);
		$item->set('batch_id', $batchId);
		$item->set('seller_batch_id', $sellerBatchId);
		$item->set('variant_id', $variantId);
		$item->set('order_count', $orderCount);
		$item->set('order_units', $orderUnits);
		$item->set('sales_price_fx', null);
		$item->set('product_uid', $item->get('seller_count') > 1 ? $code : $this->productId);

		return $item;
	}

	/**
	 * Method to get items by listing type
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getListingsByType()
	{
		$show  = $this->config->get('show_listing_type');
		$pType = $this->registry->get('product_type');
		$types = $this->helper->listingtype->getListingTypes(null, true);

		if (!$show || $pType == 'electronic')
		{
			return null;
		}

		$results = array();

		foreach ($types as $type)
		{
			$tmp   = null;
			$sids  = array();
			$codes = array();

			foreach ($this->items as $item)
			{
				if ($item->get('is_visible')
					&& $item->get('listing_type', 1) == $type
					&& in_array($item->get('pricing_type'), array('basic', 'dynamic', 'flat', 'free')))
				{
					if ($tmp === null || $item->get('sales_price_fx') < $tmp->get('sales_price_fx'))
					{
						$tmp = $item;
					}

					$uid = $item->get('code');

					$sids[$uid] = 1;

					$codes[] = $item->get('code');
				}
			}

			if ($tmp)
			{
				$results[$type] = array(
					'listing_type' => $type,
					'count'        => count($sids),
					'from_price'   => $tmp->get('sales_price'),
					'currency'     => $tmp->get('seller_currency'),
					'item_uids'    => $codes,
				);
			}
		}

		return $results;
	}

	/**
	 * Get seller-specific prices for this product. Please note that all amounts are in seller's currency.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addPrices()
	{
		$pTypes = array();

		// Collate by pricing type
		foreach ($this->items as $item)
		{
			$pt = $item->get('pricing_type');

			$pTypes[$pt] = true;
		}

		$pTypes = array_keys($pTypes);

		// Only allowed pricing types to be called
		$allowed = $this->config->get('pricing_types', array());
		$pTypes  = $allowed ? array_intersect($pTypes, $allowed) : $pTypes;

		foreach ($pTypes as $pt)
		{
			try
			{
				$handler = PriceHelper::getHandler($pt);
				$handler->setPricesForCache($this->productId, $this->items);
			}
			catch (Exception $e)
			{
				// Ignore for now
			}
		}
	}

	/**
	 * Method to check items that can be display in the list view on account of
	 * special listing or best price and grouped display of sellers and variants of a product
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function checkListable()
	{
		usort($this->items, [$this, 'sortItems']);

		$index         = 0;
		$items         = [];
		$batches       = [];
		$sellerBatches = [];
		$reasons       = [];

		foreach ($this->items as $item)
		{
			if ($this->isValid($item))
			{
				$bid             = $item->get('batch_id');
				$batches[$bid][] = $item;

				$sbid                   = $item->get('seller_batch_id');
				$sellerBatches[$sbid][] = $item;

				$item->set('is_visible', ++$index);
				$item->set('is_special', $item->get('spl_category') ? 1 : 0);

				$items[] = $item;
			}
			else
			{
				$itemReasons = $this->getInvalidReasons($item);

				$item->set('invalid_reason', $itemReasons);

				$reasons[$item->get('code')] = $itemReasons;
			}
		}

		if ($items)
		{
			$length = count($items);

			$items[$length - 1]->set('is_first', 1);
			$items[$length - 1]->set('group_invalid_reasons', $reasons);
		}
		elseif ($this->items)
		{
			$length = count($this->items);

			$this->items[$length - 1]->set('is_first', 1);
			$this->items[$length - 1]->set('group_invalid_reasons', $reasons);
		}

		$pOnly = $this->config->get('multi_variant') == 3;

		foreach ($batches as $batch)
		{
			if ($pOnly)
			{
				foreach ($batch as $product)
				{
					if (!$product->get('variant_id'))
					{
						$product->set('is_preferred', 1);
						break;
					}
				}
			}
			else
			{
				$length = count($batch);

				$batch[$length - 1]->set('is_preferred', 1);
			}
		}

		foreach ($sellerBatches as $batch)
		{
			if ($pOnly)
			{
				foreach ($batch as $product)
				{
					if (!$product->get('variant_id'))
					{
						$product->set('is_seller_preferred', 1);
						break;
					}
				}
			}
			else
			{
				$length = count($batch);

				$batch[$length - 1]->set('is_seller_preferred', 1);
			}
		}
	}

	/**
	 * Method to find the best one seller/variant item among given items
	 *
	 * @param   Registry  $a  The current Item
	 * @param   Registry  $b  The next Item
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	protected function sortItems(Registry $a, Registry $b)
	{
		$aWin = 1;
		$bWin = -1;
		$eTie = 0;

		$aInStock = $a->get('stock_capacity') > 0;
		$bInStock = $b->get('stock_capacity') > 0;
		$aPriceOk = $a->get('price_valid');
		$bPriceOk = $b->get('price_valid');
		$aSplOk   = $a->get('spl_category');
		$bSplOk   = $b->get('spl_category');

		// 1st by special category (better among special categories is not considered yet) if both price are valid
		$bySpl = $aSplOk ? ($bSplOk ? $eTie : $aWin) : ($bSplOk ? $bWin : $eTie);

		if ($bySpl === $aWin)
		{
			return $aPriceOk ? $aWin : $eTie;
		}
		elseif ($bySpl === $bWin)
		{
			return $bPriceOk ? $bWin : $eTie;
		}

		// Next we prioritise the in-stock item
		$byStock = $aInStock ? ($bInStock ? $eTie : $aWin) : ($bInStock ? $bWin : false);

		if ($byStock === $aWin)
		{
			return $aPriceOk ? $aWin : $eTie;
		}
		elseif ($byStock === $bWin)
		{
			return $bPriceOk ? $bWin : $eTie;
		}
		elseif ($byStock === false)
		{
			return $eTie;
		}

		// Next by valid-price if both are in-stock
		$byPriceOk = $aPriceOk ? ($bPriceOk ? $eTie : $aWin) : ($bPriceOk ? $bWin : false);

		if ($byPriceOk === $aWin || $byPriceOk === $bWin)
		{
			return $byPriceOk;
		}
		elseif ($byPriceOk === false)
		{
			return $eTie;
		}

		// The types free/basic/flat/dynamic are better than call/email/queryform/hidden
		$mType = array('free', 'basic', 'flat', 'dynamic');
		$aM    = in_array($a->get('pricing_type'), $mType);
		$bM    = in_array($b->get('pricing_type'), $mType);

		if ($aM && !$bM)
		{
			return $aWin;
		}

		if (!$aM && $bM)
		{
			return $bWin;
		}

		if ($aM && $bM)
		{
			// Next by cheapest price if both has or has not special category, 'free' is also the best
			$delta = $a->get('sales_price_fx') - $b->get('sales_price_fx');

			if (abs($delta) >= CURRENCY_PRECISION)
			{
				return ($delta < 0) ? $aWin : $bWin;
			}
		}

		// Now seller rating should be considered
		$delta = $a->get('seller_rating.rating') - $b->get('seller_rating.rating');

		if (abs($delta) >= FLOAT_PRECISION)
		{
			return ($delta > 0) ? $aWin : $bWin;
		}

		return $eTie;
	}

	/**
	 * Add a record to the result list
	 *
	 * @param   Registry  $registry  Existing results list
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function append(Registry $registry)
	{
		foreach (static::getColumns() as $column => $type)
		{
			$registry->def($column, $type === 'int' || $type === 'float' || $type === 'double' ? 0 : '');
		}

		$this->items[] = $registry;
	}

	/**
	 * Method to process any aggregation on the items
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function processAggregate()
	{
		$stock      = 0;
		$minPrice   = null;
		$maxPrice   = null;
		$orderCount = 0;
		$orderUnits = 0;

		$numFieldValues = array();
		$numberFields   = SpecificationAdapter::getNumberFields(false);

		foreach ($this->items as $item)
		{
			$stock      += (int) $item->get('stock_capacity');
			$orderCount += (int) $item->get('order_count');
			$orderUnits += (int) $item->get('order_units');

			if ($value = $item->get('range_min_price_fx'))
			{
				$minPrice = ($minPrice === null) || ($value < $minPrice) ? $value : $minPrice;
			}

			if ($value = $item->get('range_max_price_fx'))
			{
				$maxPrice = ($maxPrice === null) || ($value > $maxPrice) ? $value : $maxPrice;
			}

			$specifications = json_decode($item->get('specifications'), true);

			foreach ($numberFields as $numField)
			{
				$fieldKey = 'f' . $numField->id;
				$value    = $specifications[$fieldKey] ?? '';

				if (is_numeric($value))
				{
					// We are batching with variant id to exclude main product(variant id = 0) from variant value range
					$numFieldValues[$fieldKey][$item->get('variant_id')] = $value;
				}
			}
		}

		foreach ($this->items as $item)
		{
			$item->set('total_stock_capacity', $stock);
			$item->set('total_order_count', $orderCount);
			$item->set('total_order_units', $orderUnits);
			$item->set('product_min_price_fx', (double) $minPrice);
			$item->set('product_max_price_fx', (double) $maxPrice);

			// Set min and max out of number field values
			foreach ($numberFields as $numField)
			{
				$fieldKey = 'f' . $numField->id;
				$params   = new Registry($numField->params);

				$minVariantDisplay = '';
				$maxVariantDisplay = '';
				$range             = '';

				if (isset($numFieldValues[$fieldKey]))
				{
					$min = min($numFieldValues[$fieldKey]);
					$max = max($numFieldValues[$fieldKey]);

					$item->set($fieldKey . '__min', $min);
					$item->set($fieldKey . '__max', $max);

					$variantValues = array_filter($numFieldValues[$fieldKey], fn($val) => $val > 0, ARRAY_FILTER_USE_KEY);

					$minVariantVal     = count($variantValues) ? min($variantValues) : $params->get('default');
					$maxVariantVal     = count($variantValues) ? max($variantValues) : $params->get('default');
					$minVariantDisplay = $this->helper->field->numberFormat($minVariantVal, $params);
					$maxVariantDisplay = $this->helper->field->numberFormat($maxVariantVal, $params);

					if (abs($minVariantVal - $maxVariantVal) > FLOAT_PRECISION)
					{
						$minVariantVal = $minVariantVal < 0 ? sprintf('(-)%s', -$minVariantDisplay) : $minVariantDisplay;
						$maxVariantVal = $maxVariantVal < 0 ? sprintf('(-)%s', -$maxVariantDisplay) : $maxVariantDisplay;

						$range = $minVariantVal . '  –  ' . $maxVariantVal;
					}
					else
					{
						$range = $minVariantDisplay;
					}
				}

				$specifications = json_decode($item->get('specifications'), true);

				if (isset($specifications[$fieldKey]))
				{
					$specifications[$fieldKey . '__min']          = $item->get($fieldKey . '__min');
					$specifications[$fieldKey . '__max']          = $item->get($fieldKey . '__max');
					$specifications[$fieldKey . '__display_json'] = [
						'display'       => $this->helper->field->numberFormat($specifications[$fieldKey], $params),
						'min_display'   => $minVariantDisplay,
						'max_display'   => $maxVariantDisplay,
						'range_display' => $range,
					];
				}
				elseif (!$item->get('variant_id'))
				{
					$specifications[$fieldKey . '__min']          = $item->get($fieldKey . '__min');
					$specifications[$fieldKey . '__max']          = $item->get($fieldKey . '__max');
					$specifications[$fieldKey . '__display_json'] = [
						'min_display'   => $minVariantDisplay,
						'max_display'   => $maxVariantDisplay,
						'range_display' => $range,
					];
				}

				$item->set('specifications', json_encode($specifications));
			}
		}
	}

	/**
	 * Check if the listing is valid for display or not
	 *
	 * @param   Registry  $item  Listing which needed to be checked for current record
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isValid(Registry $item)
	{
		$hzp         = $this->config->get('hide_zero_priced');
		$hns         = $this->config->get('hide_out_of_stock');
		$huf         = count($this->config->getArray('product_unique_fields')) > 0;
		$stock       = $item->get('stock_capacity');
		$minQty      = $item->get('quantity_min');
		$inStock     = $stock > 0 && (!$minQty || $stock >= $minQty);
		$mfrRequired = $this->config->get('product_mfr_required');
		$imr         = $this->config->get('inaccessible_on_mfr_required', 0);
		$mfrInvalid  = $mfrRequired && $imr  && !$item->get('manufacturer_id');

		return $item->get('product_active') == 1 &&
			($item->get('variant_active') == 1 || !$item->get('variant_id')) &&
			($item->get('listing_active') == 1 && $item->get('seller_active') == 1 && $item->get('is_selling') == 1) &&
			(!$hzp || $item->get('price_valid')) &&
			(!$hns || $inStock) && (!$huf || !$item->get('duplicate_product_id')) &&
			!$mfrInvalid;
	}

	/**
	 * Get list of reasons for product from code
	 *
	 * @param   string  $code
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	public function getInvalidReasonsFromCode(string $code): array
	{
		foreach ($this->items as $item)
		{
			if ($item->get('code') === $code)
			{
				return $this->getInvalidReasons($item);
			}
		}

		return [];
	}

	/**
	 * Get reason for marking product as invalid
	 *
	 * @param   Registry  $item  Listing which needed to be checked for current record
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	protected function getInvalidReasons(Registry $item): array
	{

		$hzp         = $this->config->get('hide_zero_priced');
		$hns         = $this->config->get('hide_out_of_stock');
		$huf         = count($this->config->getArray('product_unique_fields')) > 0;
		$stock       = $item->get('stock_capacity');
		$minQty      = $item->get('quantity_min');
		$mfrRequired = $this->config->get('product_mfr_required');
		$imr         = $this->config->get('inaccessible_on_mfr_required', 0);

		$reasons = [];

		if ($item->get('product_active') != 1)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_INACTIVE');
		}

		if ($item->get('variant_id') > 0 && $item->get('variant_active') != 1)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_VARIANT_INACTIVE');
		}

		if ($item->get('listing_active') != 1)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_LISTING_INACTIVE');
		}

		if ($item->get('seller_active') != 1)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_SELLER_INACTIVE');
		}

		if ($item->get('is_selling') != 1)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_SELLER_NOT_SELLING');
		}

		if ($hzp && !$item->get('price_valid'))
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_PRICE_NOT_VALID');
		}

		if ($hns && $stock < 1)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_OUT_OF_STOCK');
		}

		if ($hns && $stock > 0 && $minQty && $minQty > 0 && $stock < $minQty)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_HIDDEN_AS_INSUFFICIENT_STOCK');
		}

		if ($huf && $item->get('duplicate_product_id') > 0)
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_IS_DUPLICATE', $item->get('duplicate_product_id'));
		}

		if ($mfrRequired && $imr && !$item->get('manufacturer_id'))
		{
			$reasons[] = JText::sprintf('COM_SELLACIOUS_CACHE_PRODUCT_MFR_REQUIRED');
		}

		return $reasons;
	}
}
