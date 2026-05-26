<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Builder;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use Sellacious\Cache\Builder\Adapter\Product\BarcodeAdapter;
use Sellacious\Cache\Builder\Adapter\Product\ManufacturerAdapter;
use Sellacious\Cache\Builder\Adapter\Product\ProductAdapter;
use Sellacious\Cache\Builder\Adapter\Product\PsxAdapter;
use Sellacious\Cache\Builder\Adapter\Product\SpecificationAdapter;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Record\CacheFieldsFactory;
use Sellacious\Cache\Record\ProductCacheRecord;
use Sellacious\Cache\Storage\AbstractCacheStorageBuild;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Event\EventHelper;
use Sellacious\Price\PriceHelper;
use Sellacious\Process\ProcessLock;

/**
 * Class ProductsCacheBuilder
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class ProductsCacheBuilder extends AbstractCacheBuilder
{
	/**
	 * ProductsCacheBuilder constructor
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		parent::__construct('products');
	}

	/**
	 * Build the complete cache
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function build()
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$db     = Factory::getDbo();
		$query  = $db->getQuery(true);

		$allowed = $config->get('allowed_product_type');
		$allowed = $allowed == 'both' ? ['physical', 'electronic'] : [$allowed];

		if ($config->get('allowed_product_package'))
		{
			$allowed[] = 'package';
		}

		$query->select('id')->from('#__sellacious_products');

		$query->where('(type = ' . implode(' OR type = ', $db->quote($allowed)) . ')');

		$iterator = $db->setQuery($query)->getIterator();

		$this->reset();

		$this->implicitFlush(1000);

		if ($config->get('cache_preload_table'))
		{
			$this->preload();
		}

		// We need to register all columns before we start using cache fields factory
		$this->getColumns();

		$genericColumns = CacheFieldsFactory::getGenericColumns();
		$csColumns      = CacheFieldsFactory::getCategorizedSortColumns(null, true);

		$cacheColumns = array_replace($genericColumns, $csColumns);

		$this->getStorage()->initialise($this->getName(), $cacheColumns);

		// We will use categories to partition our tables in different tables
		$categories = [];

		foreach ($iterator as $o)
		{
			$processor = new ProductCacheRecord($o->id);
			$records   = $processor->getRecords();

			if ($records)
			{
				foreach ($records as $record)
				{
					$this->append($record);
				}

				$pks = $records[0]->get('category_id_ext');

				if (is_array($pks))
				{
					foreach ($pks as $pk)
					{
						$categories[$pk] = true;
					}
				}
			}
		}

		$categories = array_diff(array_keys($categories), [1]);

		$this->flush();

		$t1 = microtime(true);

		$this->reorder($this->getName());

		$this->enqueueMessage('Reordering completed in ' . (microtime(true) - $t1) . ' sec');

		EventHelper::trigger('onAfterCacheRebuild', ['context' => 'com_sellacious.cache.products']);

		$t2    = microtime(true);
		$store = $this->getStorage();

		foreach ($categories as $categoryId)
		{
			$t3 = microtime(true);

			$this->copy($categoryId);

			$this->enqueueMessage('Copying to table ' . $this->createStorageName($categoryId) . ' completed in ' . (microtime(true) - $t3) . ' sec');
		}

		$t3 = microtime(true);

		// We will create uncategorized table always as there are filters for it
		$this->copy('uncategorized');

		$this->enqueueMessage('Copying to table ' . $this->createStorageName('uncategorized') . ' completed in ' . (microtime(true) - $t3) . ' sec');

		$this->enqueueMessage('Copying to categories completed in ' . (microtime(true) - $t2) . ' sec');

		$indexes = ProductCacheRecord::getIndexes();

		foreach ($csColumns as $column => $ignored)
		{
			$indexes[] = [$column];
		}

		$store->setIndexes($indexes);

		// For now, we are retaining everything on main table
		$store->finalise($this->createStorageName(1));

		$store->setLive();
	}

	/**
	 * Build specific product cache
	 *
	 * @param   int|int[]  $pks  The list of all product ids for which we are rebuilding cache
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function rebuild($pks)
	{
		$pks        = array_map('intval', (array) $pks);
		$categories = [1 => []];

		foreach ($pks as $productId)
		{
			$processor = new ProductCacheRecord($productId);
			$records   = $processor->getRecords();

			foreach ($records as $record)
			{
				// Record to be added for main table always
				$categories[1][] = $record;

				// This column no longer includes ROOT (id = 1)
				$catIds = $record->get('category_id_ext');

				if (is_array($catIds))
				{
					if (count($catIds) == 0)
					{
						// Add product to main table and uncategorized table
						if (!isset($categories['uncategorized']))
						{
							$categories['uncategorized'] = [];
						}

						$categories['uncategorized'][] = $record;
					}

					foreach ($catIds as $catId)
					{
						if (!isset($categories[$catId]))
						{
							$categories[$catId] = [];
						}

						$categories[$catId][] = $record;
					}
				}
			}
		}

		$newTables = [];
		$store     = $this->getStorage();

		$genericColumns     = CacheFieldsFactory::getGenericColumns();
		$categorizedColumns = CacheFieldsFactory::getCategorizedSortColumns(null, true);

		foreach ($categories as $categoryId => $records)
		{
			/**
			 * In category specific cache table, include all relevant columns.
			 *
			 * In main table Keep sortable category columns  for pre-computed sort values, and
			 * avoid non-sortable columns in main table to minimize columns count
			 */
			if ((string) $categoryId === 'uncategorized' || $categoryId > 1)
			{
				$cColumns = CacheFieldsFactory::getCategorizedColumns($categoryId);
			}
			else
			{
				$cColumns = $categorizedColumns;
			}

			$name    = $this->createStorageName($categoryId);
			$columns = array_replace($genericColumns, $cColumns);

			if ($store->createTableIfNotExist($name, $columns))
			{
				$newTables[$categoryId] = $name;
			}

			$store->setColumns($columns);

			if (count($records) > 0)
			{
				$store->replace($name, $records, count($records), new FilterElement('in', 'product_id', $pks));
			}
		}

		EventHelper::trigger('onAfterCacheRebuild', ['context' => 'com_sellacious.cache.products', 'pks' => $pks]);

		foreach ($newTables as $catId => $tableName)
		{
			$indexes  = ProductCacheRecord::getIndexes();
			$cColumns = CacheFieldsFactory::getCategorizedColumns($catId);

			foreach ($cColumns as $column => $ignored)
			{
				$indexes[] = [$column];
			}

			$store->setIndexes($indexes);

			$store->finalise($tableName);
		}
	}

	/**
	 * Update specific product cache records
	 *
	 * @param   array  $batch   A list of updates each containing [values, conditions]
	 * @param   mixed  $suffix  Suffix, in most cases Category id from which we'll get the table name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function update(array $batch, $suffix = 1)
	{
		$name = $suffix ? $this->createStorageName($suffix) : 'products';

		CacheHelper::getBuildStorage($this->getName())->update($name, $batch);
	}

	/**
	 * Delete specific product cache records from all possible stores
	 *
	 * @param   AbstractFilter  $filter    Additionally applied all filters to fetch results
	 * @param   array           $storeIds  The category ids for which we are going to remove item from tables
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function remove(AbstractFilter $filter, $storeIds = ['1'])
	{
		$storage = CacheHelper::getBuildStorage($this->getName());

		foreach ($storeIds as $categoryId)
		{
			if ($categoryId > 1)
			{
				$storage->remove('products_' . $categoryId, $filter, true);
			}
			else
			{
				$storage->remove('products', $filter);
			}
		}
	}

	/**
	 * Get the lock instance
	 * The products cache builder does not use standard lock file name
	 *
	 * @return  ProcessLock
	 *
	 * @since   2.5.4
	 */
	public function getLock(): ProcessLock
	{
		if (!$this->lock)
		{
			$this->lock = new ProcessLock('s-cache');
		}

		return $this->lock;
	}

	/**
	 * Update specific product cache records with supported orderings
	 *
	 * @param   string  $name  The name of the table on which reordering will apply
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.0.0
	 */
	public function reorder($name)
	{
		$tableName = explode('_', $name);
		$store     = $this->getStorage();

		$gsColumns = CacheFieldsFactory::getGenericSortColumns();
		$csColumns = CacheFieldsFactory::getCategorizedSortColumns($tableName[1] ?? null);

		$sortColumns = array_replace($gsColumns, $csColumns);

		foreach ($sortColumns as $key => $sorts)
		{
			$store->reorder($name, $key, $sorts);
		}
	}

	/**
	 * Get a list of columns relevant to the given table
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getColumns()
	{
		return ProductCacheRecord::getColumns();
	}

	/**
	 * Preload all adapter data before initiating cache rebuild
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function preload()
	{
		$start = microtime(true);
		$app   = Factory::getApplication();

		$app->enqueueMessage('Starting preload at ' . $start . ' sec as 0.00 sec');

		ProductAdapter::preload();

		$app->enqueueMessage('Products preloaded at ' . (microtime(true) - $start) . ' sec');

		ManufacturerAdapter::preload();

		$app->enqueueMessage('Manufacturers preloaded at ' . (microtime(true) - $start) . ' sec');

		SpecificationAdapter::preload();

		$app->enqueueMessage('Specifications preloaded at ' . (microtime(true) - $start) . ' sec');

		PsxAdapter::preload();

		$app->enqueueMessage('Psx preloaded at ' . (microtime(true) - $start) . ' sec');

		PriceHelper::preload();

		$app->enqueueMessage('Prices preloaded at ' . (microtime(true) - $start) . ' sec');

		BarcodeAdapter::preload();

		$app->enqueueMessage('Barcodes preloaded at ' . (microtime(true) - $start) . ' sec');

		EventHelper::trigger('onAfterCachePreload', ['context' => 'com_sellacious.cache.products', 'start_time' => $start]);

		$app->enqueueMessage('Preloading completed in ' . (microtime(true) - $start) . ' sec');
	}

	/**
	 * Get a storage object for the cache data
	 *
	 * @return  AbstractCacheStorageBuild
	 *
	 * @throws  Exception
	 *
	 * @since   2.0.0
	 */
	protected function getStorage()
	{
		if (!isset($this->store))
		{
			$this->store = CacheHelper::getBuildStorage($this->getName());

			$this->store->setIndexes(ProductCacheRecord::getIndexes());
		}

		return $this->store;
	}

	/**
	 * Create a table name for the storage
	 *
	 * @param   string  $suffix  Suffix, in most cases Category id for which we are creating storage
	 *
	 * @return  string
	 *
	 * @since   2.0.0
	 */
	protected function createStorageName($suffix)
	{
		$name = $this->getName();

		if ($suffix != '1')
		{
			$name = $name . '_' . $suffix;
		}

		return $name;
	}

	/**
	 * Create a table as storage and copy data in to it
	 *
	 * @param   int  $categoryId  The category id for which to create a cache table
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function copy($categoryId)
	{
		$name  = $this->createStorageName($categoryId);
		$store = $this->getStorage();

		$allColumns         = CacheFieldsFactory::getColumns($categoryId);
		$genericColumns     = CacheFieldsFactory::getGenericColumns();
		$categorizedColumns = CacheFieldsFactory::getCategorizedColumns($categoryId);
		$cSortColumns       = CacheFieldsFactory::getCategorizedSortColumns($categoryId, true);

		$store->initialise($name, $allColumns);

		$filter = new FilterElement('set_contains', 'category_id_ext', $categoryId);

		if (!is_numeric($categoryId))
		{
			$filter = new FilterElement('=', 'category_id_ext', '[]');
		}

		$columns = [];

		foreach ($genericColumns as $column => $type)
		{
			$columns[] = new SelectField($column, null, null, null, $type);
		}

		foreach ($categorizedColumns as $column => $type)
		{
			if (array_key_exists($column, $cSortColumns))
			{
				$columns[] = new SelectField($column, null, null, null, $type);
			}
			else
			{
				$columns[] = new SelectField('specifications.' . $column, $column, null, null, $type);
			}
		}

		$store->copy($this->getName(), $name, $columns, $filter);

		$indexes = ProductCacheRecord::getIndexes();

		foreach ($categorizedColumns as $column => $ordering)
		{
			$indexes[] = [$column];
		}

		$store->setIndexes($indexes);

		$store->finalise($name);
	}
}
