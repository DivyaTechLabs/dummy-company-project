<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Management\BulkAction\Manufacturer;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLanguageAssociations;
use JLog;
use Joomla\CMS\Factory;
use Sellacious\Media\MediaCleanup;
use Sellacious\NestedList\Category\Product\ProductCategoryNestedList;
use Sellacious\User\UserRole\ManufacturerRole;
use SellaciousHelper;

/**
 * Delete products that are associated with manufacturers
 *
 * @since   2.5.2
 */
class DeleteManufacturerProducts
{
	/**
	 * Records to process
	 *
	 * @var  integer[]
	 *
	 * @since   2.5.2
	 */
	protected array $productIds = [];

	/**
	 * Number of records to hold before processing.
	 *
	 * @var   integer
	 *
	 * @since   2.5.2
	 */
	protected int $flushSize = 1000;

	/**
	 * Record index to track how many records are currently appended
	 *
	 * @var   integer
	 *
	 * @since   2.5.2
	 */
	protected int $cursor;

	/**
	 * Number of records affected
	 *
	 * @var   integer
	 *
	 * @since   2.5.2
	 */
	protected int $totalAffected = 0;

	/**
	 * Categories of products belonging to manufacturers. To be used for refreshing counts later.
	 *
	 * @var   integer[]
	 *
	 * @since   2.5.2
	 */
	private array $categoryIds = [];

	/**
	 * Delete products associated with the manufacturers
	 *
	 * @param   integer[]  $mfrUserIds  User Ids of manufacturers
	 *
	 * @return  integer
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public function execute(array $mfrUserIds): int
	{
		if (!$mfrUserIds)
		{
			return 0;
		}

		$this->reset();

		$db    = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('a.id as product_id')
			->from($db->qn('#__sellacious_products', 'a'))
			->where(sprintf('a.manufacturer_id IN (%s)', implode(',', $mfrUserIds)));

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $item)
		{
			$this->append($item->product_id);
		}

		$this->flush();

		$this->refreshCounts();

		return $this->totalAffected;
	}

	/**
	 * Append to the queue
	 *
	 * @param   int  $productId  Product id
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function append(int $productId)
	{
		$this->productIds[] = $productId;

		$this->cursor++;

		// Flush data if the queue has reached the flush size
		if ($this->flushSize > 0 && $this->cursor >= $this->flushSize)
		{
			$this->flush();
		}
	}

	/**
	 * Process the queued records
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function flush()
	{
		if (!$this->productIds)
		{
			return;
		}

		try
		{
			$helper              = SellaciousHelper::getInstance();
			$dispatcher          = $helper->core->loadPlugins();
			$categories          = $helper->product->getCategories($this->productIds, true);
			$this->categoryIds[] = $categories;

			$db       = Factory::getDbo();
			$products = implode(',', array_map('intval', $this->productIds));
			$query    = $db->getQuery(true)
				->delete('#__sellacious_products')
				->where('id IN (' . $products . ')');

			$db->setQuery($query)->execute();

			$this->deleteProductReferences($products);

			$this->totalAffected += $db->getAffectedRows();

			// Cache plugin will remove these products from the cache
			$dispatcher->trigger('onItemsAfterDelete', array('com_sellacious.product', $this->productIds, $categories));

			// Reset the queue again after flushing, so that the next batch can be processed later
			$this->reset();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}
	}

	/**
	 * Delete direct references to products
	 *
	 * @param   string  $products
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function deleteProductReferences(string $products): void
	{
		$db      = Factory::getDbo();
		$query   = $db->getQuery(true);
		$queries = [];

		$queries[] = (string) $query->clear()->delete('#__sellacious_cart')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_media')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_package_items')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_package_items')->where('package_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_categories')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_physical')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_prices')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_queries')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_sellers')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_ratings')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_seller_listing')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_variants')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_wishlist')->where('product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_pvs_barcodes')->where('product_id > 0 AND product_id IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_field_values')->where('table_name = ' . $db->q('products'))->where('record_id IN (' . $products . ')');

		// Seller references for products
		$psx = $db->getQuery(true)->select('id')->from('#__sellacious_product_sellers')->where('product_id IN (' . $products . ')');

		$queries[] = (string) $query->clear()->delete('#__sellacious_physical_sellers')->where('psx_id IN (' . $psx . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_sellers')->where('psx_id IN (' . $psx . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_package_sellers')->where('psx_id IN (' . $psx . ')');

		// Variant references
		$variants = $db->getQuery(true)->select('id')->from('#__sellacious_variants')->where('product_id IN (' . $products . ')');

		$queries[] = (string) $query->clear()->delete('#__sellacious_variant_sellers')->where('variant_id IN (' . $variants . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_pvs_barcodes')->where('variant_id > 0 AND variant_id IN (' . $variants . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_field_values')->where('table_name = ' . $db->q('variants'))->where('record_id IN (' . $variants . ')');

		// Related products references
		$queries[] = (string) $query->clear()->delete('#__sellacious_relatedproducts_xref')->where('parent_product_id IN (' . $products . ') AND child_product_id IN (' . $products . ')');

		// Multilanguage: if associated, delete the item in the _associations table
		if (JLanguageAssociations::isEnabled())
		{
			$queries[] = (string) $query->clear()->delete('#__sellacious_associations')
				->where('context = ' . $db->quote('com_sellacious.product'))
				->where('id IN (' . $products . ')');
		}

		// Execute all queries
		foreach ($queries as $query)
		{
			$db->setQuery($query)->execute();
		}
	}

	/**
	 * Perform refreshing counts and cleanup tasks
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	protected function refreshCounts()
	{
		$cleanup = new MediaCleanup;

		$cleanup->execute();

		ManufacturerRole::refreshProductCount();

		// Update total count only (active + inactive) for product categories
		if ($this->categoryIds)
		{
			$this->categoryIds = array_reduce($this->categoryIds, 'array_merge', []);

			ProductCategoryNestedList::refreshItemCount($this->categoryIds, true);
		}
	}

	/**
	 * Reset the queue
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function reset()
	{
		$this->productIds = [];
		$this->cursor     = 0;
	}
}
