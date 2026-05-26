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

use Sellacious\Management\BulkAction\Products\ProductsBulkActionTrashCleanup;
use Sellacious\Process\ProcessLock;

/**
 * Class to handle bulk operations for cleaning up trashed products through CLI
 *
 * @since   2.6.0
 */
class ProductBulkActionsCliControllerProducttrash extends BaseCliController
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

		$this->registerTask('cleanup', 'cleanup');
	}

	/**
	 * Delete trashed products at once
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.0
	 */
	public function cleanup()
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');

		$processLock = new ProcessLock('product-trash-cleanup');
		$force       = $this->app->input->getBool('force', false);

		$processLock->unlock($force);

		$processLock->lock();

		// Do the business stuff
		$this->app->out('Initializing cleaning up of trashed products…');

		$this->app->out('Running cleanup of trashed products…');

		$s = microtime(true);

		try
		{
			ProductsBulkActionTrashCleanup::executeProcess(false);
		}
		catch (Exception $e)
		{
			$processLock->unlock();

			throw new Exception($e->getMessage(), $e->getCode(), $e);
		}

		$d = microtime(true) - $s;

		$this->app->out('Cleanup of trashed products finished in ' . $d . ' seconds.');

		// Only release lock if locked by me, allow other forced job to keep running
		$processLock->unlock();
	}
}
