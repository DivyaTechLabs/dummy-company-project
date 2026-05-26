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
use Joomla\CMS\Factory;
use Sellacious\NestedList\Category\Product\ProductCategoryNestedList;
use Sellacious\Process\Cli;
use Sellacious\Process\ProcessLock;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;
use Sellacious\Utilities\Timer;
use SellaciousHelper;

/**
 * Class to perform bulk operations for changing status of products
 *
 * @since   2.5.2
 */
class ProductsBulkActionStatusChange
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
	 * Records to process
	 *
	 * @var  integer[]
	 *
	 * @since   2.5.2
	 */
	protected array $productIds = [];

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
	 * Method to queue the cli based bulk status changer to run in the background
	 *
	 * @param   int  $userId      The masked joomla/sellacious user for whom the process will be run
	 * @param   int  $fromStatus  Products of this particular status will be updated
	 * @param   int  $toStatus    The status to which products will be updated to
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.5.2
	 */
	public static function executeCli(int $userId, int $fromStatus, int $toStatus)
	{
		$now        = Factory::getDate();
		$config     = Factory::getConfig();
		$logfileDir = $config->get('tmp_path') . '/product_bulk_actions/' . $now->format('Y-m-d');
		$logfile    = 'product-status-change-' . $now->format('His') . '.log';
		$executable = $config->get('php_executable', 'php');
		$script     = JPATH_SELLACIOUS . '/cli/bulk_actions/product_bulk_actions.php';

		$executor = new Cli($script, $executable);

		$executor->setOutputLog($logfile, $logfileDir);

		$params = ['task' => 'productstatus.changeProductsStatus', 'from_status' => $fromStatus, 'to_status' => $toStatus];

		$executor->execute($userId, $params);
	}

	/**
	 * Change status of products in bulk with process locks
	 *
	 * @param   bool  $force       Whether to forcefully shutdown existing bulk action process and restart
	 * @param   int   $fromStatus  Products of this particular status will be updated
	 * @param   int   $toStatus    The status to which products will be updated to
	 *
	 * @return  void
	 *
	 * @since  2.5.2
	 */
	public static function executeProcess(bool $force, int $fromStatus, int $toStatus)
	{
		// Remove the script time limit.
		@set_time_limit(0);

		ini_set('memory_limit', '5G');
		jimport('joomla.filesystem.folder');

		$processLock = new ProcessLock('products-change-status');

		$processLock->unlock($force);

		$processLock->lock();

		$action = new self;

		$action->execute($fromStatus, $toStatus);

		$processLock->unlock();
	}

	/**
	 * Perform bulk operations for changing status of products
	 *
	 * @param   int  $fromStatus  Products of this particular status will be updated
	 * @param   int  $toStatus    The status to which products will be updated to
	 *
	 * @return  int  Total products updated
	 *
	 * @since  2.5.2
	 */
	public function execute(int $fromStatus, int $toStatus): int
	{
		try
		{
			// Prepare the update query
			$query = $this->db->getQuery(true)
				->update($this->db->qn('#__sellacious_products'))
				->set('state = ' . $toStatus)
				->where('state = ' . $fromStatus);

			// Execute the update query
			$this->db->setQuery($query)->execute();

			$totalAffected = $this->db->getAffectedRows();

			$this->writeLog('Changed statuses of ' . $totalAffected . ' products');

			$this->rebuild($fromStatus, $toStatus);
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
		$processLock = new ProcessLock('products-change-status');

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
	 * Rebuild product cache and refresh product counts
	 *
	 * @param   int  $fromStatus  Current status of the products
	 * @param   int  $toStatus    Future status of the products
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.5.2
	 */
	protected function rebuild(int $fromStatus, int $toStatus)
	{
		// The trigger will rebuild cache
		$helper     = SellaciousHelper::getInstance();
		$dispatcher = $helper->core->loadPlugins();
		$dispatcher->trigger('onContentMoveState', array('com_sellacious.product', $fromStatus, $toStatus));

		ManufacturerRole::refreshProductCount();
		SellerRole::refreshProductCount();

		ProductCategoryNestedList::refreshItemCount();
		ProductCategoryNestedList::rebuildItemCountOrdering();
	}
}
