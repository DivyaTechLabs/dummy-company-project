<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Management\BulkAction\Products;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JLanguageAssociations;
use Joomla\CMS\Factory;
use Sellacious\Media\MediaCleanup;
use Sellacious\NestedList\Category\Product\ProductCategoryNestedList;
use Sellacious\Process\Cli;
use Sellacious\Process\ProcessLock;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;
use Sellacious\Utilities\Timer;
use SellaciousHelper;

/**
 * Class to perform bulk operations for cleaning up trashed products
 *
 * @since   2.5.2
 */
class ProductsBulkActionTrashCleanup
{
	/**
	 * @var   JDatabaseDriver|null
	 *
	 * @since  2.5.2
	 */
	protected ?JDatabaseDriver $db;

	/**
	 * @var   Timer
	 *
	 * @since  2.5.2
	 */
	protected Timer $timer;

	/**
	 * Constructor method
	 *
	 * @since   2.5.2
	 */
	public function __construct()
	{
		$this->db    = Factory::getDbo();
		$this->timer = Timer::getInstance('products-change-status');
	}

	/**
	 * Method to queue the cli based bulk trash cleanup to run in the background
	 *
	 * @param   int  $userId  The masked joomla/sellacious user for whom the process will be run
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.5.2
	 */
	public static function executeCli(int $userId)
	{
		$now        = Factory::getDate();
		$config     = Factory::getConfig();
		$logfileDir = $config->get('tmp_path') . '/product_bulk_actions/' . $now->format('Y-m-d');
		$logfile    = 'product-trash-cleanup-' . $now->format('His') . '.log';
		$executable = $config->get('php_executable', 'php');
		$script     = JPATH_SELLACIOUS . '/cli/bulk_actions/product_bulk_actions.php';

		$executor = new Cli($script, $executable);

		$executor->setOutputLog($logfile, $logfileDir);

		$params = ['task' => 'producttrash.cleanup'];

		$executor->execute($userId, $params);
	}

	/**
	 * Cleanup trashed products in bulk with process locks
	 *
	 * @param   bool  $force  Whether to forcefully shutdown existing bulk action process and restart
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.5.2
	 */
	public static function executeProcess(bool $force)
	{
		// Remove the script time limit.
		@set_time_limit(0);

		ini_set('memory_limit', '5G');
		jimport('joomla.filesystem.folder');

		$processLock = new ProcessLock('product-trash-cleanup');

		$processLock->unlock($force);

		$processLock->lock();

		$action = new self;

		$action->execute();

		$processLock->unlock();
	}

	/**
	 * Delete all trashed products
	 *
	 * @return  int  Total products affected
	 *
	 * @throws  Exception
	 *
	 * @since  2.5.2
	 */
	public function execute(): int
	{
		try
		{
			// Prepare the delete query
			$query = $this->db->getQuery(true)
				->delete('#__sellacious_products')
				->where('state = -2');

			// Execute the delete query
			$this->db->setQuery($query)->execute();

			$totalAffected = $this->db->getAffectedRows();

			$this->deleteReferences();

			$this->writeLog('Deleted ' . $totalAffected . ' products');

			$this->rebuild();
		}
		catch (Exception $e)
		{
			$this->writeLog($e->getMessage(), 'warning');

			$totalAffected = 0;
		}

		return $totalAffected;
	}

	/**
	 * Check status of current task
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 */
	public static function checkStatus(): bool
	{
		$processLock = new ProcessLock('product-trash-cleanup');

		return $processLock->check();
	}

	/**
	 * Write the log
	 *
	 * @param   string  $message  The message to log
	 * @param   string  $type     Type of message
	 *
	 * @since  2.5.2
	 */
	public function writeLog(string $message, string $type = 'info')
	{
		$this->timer->enqueueMessage($message, $type);
	}

	/**
	 * Delete direct references to products
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected function deleteReferences(): void
	{
		$db      = Factory::getDbo();
		$query   = $db->getQuery(true);
		$queries = [];

		$products = $db->getQuery(true)->select('id')->from('#__sellacious_products');

		$queries[] = (string) $query->clear()->delete('#__sellacious_cart')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_media')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_package_items')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_package_items')->where('package_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_categories')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_physical')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_prices')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_queries')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_product_sellers')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_ratings')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_seller_listing')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_variants')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_wishlist')->where('product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_pvs_barcodes')->where('product_id > 0 AND product_id NOT IN (' . $products . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_field_values')->where('table_name = ' . $db->q('products'))->where('record_id NOT IN (' . $products . ')');

		// Seller references for products
		$psx = $db->getQuery(true)->select('id')->from('#__sellacious_product_sellers')->where('state IN (0, 1)');

		$queries[] = (string) $query->clear()->delete('#__sellacious_physical_sellers')->where('psx_id NOT IN (' . $psx . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_sellers')->where('psx_id NOT IN (' . $psx . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_package_sellers')->where('psx_id NOT IN (' . $psx . ')');

		// Variant references
		$variants = $db->getQuery(true)->select('id')->from('#__sellacious_variants');

		$queries[] = (string) $query->clear()->delete('#__sellacious_variant_sellers')->where('variant_id NOT IN (' . $variants . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_pvs_barcodes')->where('variant_id > 0 AND variant_id NOT IN (' . $variants . ')');
		$queries[] = (string) $query->clear()->delete('#__sellacious_field_values')->where('table_name = ' . $db->q('variants'))->where('record_id NOT IN (' . $variants . ')');

		// Related products references
		$queries[] = (string) $query->clear()->delete('#__sellacious_relatedproducts_xref')->where('parent_product_id NOT IN (' . $products . ') AND child_product_id NOT IN (' . $products . ')');

		// Multilanguage: if associated, delete the item in the _associations table
		if (JLanguageAssociations::isEnabled())
		{
			$queries[] = (string) $query->clear()->delete('#__sellacious_associations')
				->where('context = ' . $db->quote('com_sellacious.product'))
				->where('id NOT IN (' . $products . ')');
		}

		// Execute all queries
		foreach ($queries as $query)
		{
			$db->setQuery($query)->execute();
		}
	}

	/**
	 * Perform rebuilding cache, refreshing counts and cleanup tasks
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	protected function rebuild()
	{
		// The trigger will rebuild cache
		$helper     = SellaciousHelper::getInstance();
		$dispatcher = $helper->core->loadPlugins();
		$dispatcher->trigger('onContentMoveState', array('com_sellacious.product', -2, -3));

		$cleanup = new MediaCleanup;

		$cleanup->execute();

		ManufacturerRole::refreshProductCount();
		SellerRole::refreshProductCount();

		// Update total count only (active + inactive) for product categories
		ProductCategoryNestedList::refreshItemCount(null, true);
	}
}
