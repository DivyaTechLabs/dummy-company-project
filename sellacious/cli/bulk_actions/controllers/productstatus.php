<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access to this file
defined('_JEXEC') or die('Restricted access');

use Sellacious\Management\BulkAction\Products\ProductsBulkActionStatusChange;
use Sellacious\Process\ProcessLock;

/**
 * Class to handle bulk operations for changing status of products through CLI
 *
 * @since   2.6.0
 */
class ProductBulkActionsCliControllerProductstatus extends BaseCliController
{
	/**
	 * Constructor to register tasks
	 *
	 * @param   JApplicationCli  $app  The application instance
	 *
	 * @since   2.6.0
	 */
	public function __construct(JApplicationCli $app)
	{
		parent::__construct($app);

		$this->registerTask('changeProductsStatus', 'changeProductsStatus');
	}

	/**
	 * Change Product status from one to another
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function changeProductsStatus()
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');

		$processLock = new ProcessLock('products-change-status');

		$force      = $this->app->input->getBool('force', false);
		$fromStatus = $this->app->input->getInt('from_status', 0);
		$toStatus   = $this->app->input->getInt('to_status', 0);

		$processLock->unlock($force);

		$processLock->lock();

		// Do the business stuff
		$this->app->out('Initializing Trashing of unpublished products…');

		$this->app->out('Running trashing of unpublished products…');

		$s = microtime(true);

		try
		{
			ProductsBulkActionStatusChange::executeProcess(false, $fromStatus, $toStatus);
		}
		catch (Exception $e)
		{
			$processLock->unlock();

			throw new Exception($e->getMessage(), $e->getCode(), $e);
		}

		$d = microtime(true) - $s;

		$this->app->out('Trashing of unpublished products finished in ' . $d . ' seconds.');

		// Only release lock if locked by me, allow other forced job to keep running
		$processLock->unlock();
	}
}
