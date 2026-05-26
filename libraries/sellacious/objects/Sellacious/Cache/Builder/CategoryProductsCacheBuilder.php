<?php
/**
 * @version     __DEPLOY_VERSION__
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Cache\Builder;

defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Application\CliApplication;
use Joomla\CMS\Factory;
use Sellacious\Cache\Record\CacheFieldsFactory;
use Sellacious\Cache\Record\ProductCacheRecord;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Filter\FilterElement;

/**
 * Custom ProductsCacheBuilder for category-specific caching
 *
 * @package  Sellacious\Cache
 *
 * @since    __DEPLOY_VERSION__
 */
class CategoryProductsCacheBuilder extends ProductsCacheBuilder
{
	/**
	 * Category ID for filtering products
	 *
	 * @var   int|string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected $category_id;

	/**
	 * CategoryProductsCacheBuilder constructor
	 *
	 * @param int|string $category_id The category ID to filter products by (use 'uncategorized' for uncategorized products)
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function __construct($category_id)
	{
		parent::__construct();

		$this->category_id = $category_id;
	}

	/**
	 * Build the cache for category products only (partial update with batching)
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function build()
	{
		$db      = Factory::getDbo();
		$allowed = $this->getAllowedProductTypes();

		$countQuery = $this->buildCountQuery($db, $allowed);
		$total      = (int) $db->setQuery($countQuery)->loadResult();

		if ($total === 0)
		{
			$this->enqueueMessage('No products found for ' . $this->getCategoryLabel());
			return;
		}

		$this->enqueueMessage('Found ' . $total . ' products for ' . $this->getCategoryLabel());

		$this->processProductsInBatches($db, $allowed, $total);
	}

	/**
	 * Get allowed product types from configuration
	 *
	 * @return  array
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getAllowedProductTypes()
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$allowed = $config->get('allowed_product_type');
		$allowed = $allowed == 'both' ? ['physical', 'electronic'] : [$allowed];

		if ($config->get('allowed_product_package'))
		{
			$allowed[] = 'package';
		}

		return $allowed;
	}

	/**
	 * Build count query for products in the category
	 *
	 * @param   \JDatabaseDriver  $db       Database driver
	 * @param   array              $allowed  Allowed product types
	 *
	 * @return  \JDatabaseQuery
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function buildCountQuery($db, array $allowed)
	{
		$query = $db->getQuery(true);

		if ($this->isUncategorized())
		{
			$query->select('COUNT(DISTINCT p.id)')
				->from($db->qn('#__sellacious_products', 'p'))
				->leftJoin($db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = p.id')
				->where('pc.product_id IS NULL')
				->where('(p.type = ' . implode(' OR p.type = ', $db->quote($allowed)) . ')');
		}
		else
		{
			$query->select('COUNT(DISTINCT p.id)')
				->from($db->qn('#__sellacious_products', 'p'))
				->join('INNER', $db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = p.id')
				->where('pc.category_id = ' . (int) $this->category_id)
				->where('(p.type = ' . implode(' OR p.type = ', $db->quote($allowed)) . ')');
		}

		return $query;
	}

	/**
	 * Build product IDs query for the category
	 *
	 * @param   \JDatabaseDriver  $db       Database driver
	 * @param   array              $allowed  Allowed product types
	 *
	 * @return  \JDatabaseQuery
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function buildProductIdsQuery($db, array $allowed)
	{
		$query = $db->getQuery(true);

		if ($this->isUncategorized())
		{
			$query->select('DISTINCT p.id')
				->from($db->qn('#__sellacious_products', 'p'))
				->leftJoin($db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = p.id')
				->where('pc.product_id IS NULL')
				->where('(p.type = ' . implode(' OR p.type = ', $db->quote($allowed)) . ')')
				->order('p.id');
		}
		else
		{
			$query->select('DISTINCT p.id')
				->from($db->qn('#__sellacious_products', 'p'))
				->join('INNER', $db->qn('#__sellacious_product_categories', 'pc') . ' ON pc.product_id = p.id')
				->where('pc.category_id = ' . (int) $this->category_id)
				->where('(p.type = ' . implode(' OR p.type = ', $db->quote($allowed)) . ')')
				->order('p.id');
		}

		return $query;
	}

	/**
	 * Process products in batches
	 *
	 * @param   \JDatabaseDriver  $db       Database driver
	 * @param   array              $allowed  Allowed product types
	 * @param   int                $total    Total number of products
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function processProductsInBatches($db, array $allowed, $total)
	{
		$batchSize = 1000;
		$offset    = 0;
		$processed = 0;

		while ($offset < $total)
		{
			$query      = $this->buildProductIdsQuery($db, $allowed);
			$productIds = $db->setQuery($query, $offset, $batchSize)->loadColumn();

			if (!$productIds)
			{
				break;
			}

			$batchNumber = intval($offset / $batchSize) + 1;
			$this->enqueueMessage('Processing batch ' . $batchNumber . ' (' . count($productIds) . ' products)...');

			$this->updateSpecifications($productIds);

			$processed += count($productIds);
			$offset += $batchSize;

			unset($productIds);

			if (function_exists('gc_collect_cycles'))
			{
				gc_collect_cycles();
			}

			$percentage = round(($processed / $total) * 100, 1);
			$this->enqueueMessage("Processed $processed of $total products ($percentage%)");
		}

		$this->enqueueMessage('Partial cache update completed for ' . $this->getCategoryLabel() . ' (' . $processed . ' products processed)');
	}

	/**
	 * Build specific product cache - override to only update the specific category table
	 *
	 * @param   int|int[]  $pks  The list of all product ids for which we are rebuilding cache
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function rebuild($pks)
	{
		$pks        = array_map('intval', (array) $pks);
		$store      = $this->getStorage();
		$categoryId = $this->isUncategorized() ? 'uncategorized' : $this->category_id;

		// Get records for products in this category
		$records = [];

		foreach ($pks as $productId)
		{
			$processor      = new ProductCacheRecord($productId);
			$productRecords = $processor->getRecords();

			foreach ($productRecords as $record)
			{
				$catIds = $record->get('category_id_ext');

				// Check if product belongs to this category
				if ($this->isUncategorized())
				{
					if (!is_array($catIds) || count($catIds) == 0)
					{
						$records[] = $record;
					}
				}
				else
				{
					if (is_array($catIds) && in_array($this->category_id, $catIds))
					{
						$records[] = $record;
					}
				}
			}
		}

		if (empty($records))
		{
			return;
		}

		// Get columns for this category
		$genericColumns     = CacheFieldsFactory::getGenericColumns();
		$categorizedColumns = CacheFieldsFactory::getCategorizedColumns($categoryId);
		$columns            = array_replace($genericColumns, $categorizedColumns);

		$name = $this->createStorageName($categoryId);

		// Create table if it doesn't exist
		if ($store->createTableIfNotExist($name, $columns))
		{
			$indexes = ProductCacheRecord::getIndexes();

			foreach ($categorizedColumns as $column => $ignored)
			{
				$indexes[] = [$column];
			}

			$store->setIndexes($indexes);
			$store->finalise($name);
		}

		$store->setColumns($columns);

		// Update only the specific category table
		$store->replace($name, $records, count($records), new FilterElement('in', 'product_id', $pks));
	}

	/**
	 * Update only specification columns for the category for given product IDs
	 *
	 * @param   int|int[]  $pks  The list of product IDs to update
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function updateSpecifications($pks)
	{
		$pks        = array_map('intval', (array) $pks);
		$categoryId = $this->isUncategorized() ? 'uncategorized' : $this->category_id;

		// Get records for products in this category
		$batch = [];

		foreach ($pks as $productId)
		{
			$processor      = new ProductCacheRecord($productId);
			$productRecords = $processor->getRecords();

			// Get specification columns for this category (categorized columns minus generic columns)
			$genericColumns     = CacheFieldsFactory::getGenericColumns();
			$categorizedColumns = CacheFieldsFactory::getCategorizedColumns($categoryId);
			$specColumns        = array_diff_key($categorizedColumns, $genericColumns);

			if (empty($specColumns))
			{
				continue;
			}

			foreach ($productRecords as $record)
			{
				// Extract only specification column values
				$values      = [];
				$recordArray = $record->toArray();

				foreach ($specColumns as $column => $type)
				{
					if (isset($recordArray[$column]))
					{
						$values[$column] = $recordArray[$column];
					}
				}

				if (!empty($values))
				{
					$batch[] = [
						'values'     => $values,
						'conditions' => new FilterElement('=', 'product_id', $productId)
					];
				}
			}
		}

		if (!empty($batch))
		{
			$this->update($batch, $categoryId);
		}
	}

	/**
	 * Check if category is uncategorized
	 *
	 * @return  bool
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function isUncategorized()
	{
		return $this->category_id === 'uncategorized' || $this->category_id === '1';
	}

	/**
	 * Get category label for messages
	 *
	 * @return  string
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getCategoryLabel()
	{
		if ($this->isUncategorized())
		{
			return 'uncategorized category';
		}

		return 'category: ' . $this->category_id;
	}

	/**
	 * Add a message to the logger and output to CLI if running in CLI mode
	 *
	 * @param   string  $message
	 * @param   string  $type
	 *
	 * @return  void
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function enqueueMessage($message, $type = 'info')
	{
		parent::enqueueMessage($message, $type);

		// Also output to CLI if running in CLI mode
		$app = Factory::getApplication();

		if ($app instanceof CliApplication)
		{
			$app->out($message);
		}
	}
}
