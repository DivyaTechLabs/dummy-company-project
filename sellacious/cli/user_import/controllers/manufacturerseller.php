<?php
/**
 * @version     __DEPLOY_VERSION__
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access to this file
defined('_JEXEC') or die('Restricted access');

use Sellacious\Process\ProcessLock;
use Sellacious\User\Import\ManufacturerSellerImport;

/**
 * Class to import manufacturer-seller combo through CLI
 *
 * @since   __DEPLOY_VERSION__
 */
class UserImportCliControllerManufacturerSeller extends BaseCliController
{
	/**
	 * Constructor to register tasks
	 *
	 * @param   JApplicationCli  $app  The application instance
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function __construct(JApplicationCli $app)
	{
		parent::__construct($app);

		$this->registerTask('import', 'import');
	}

	/**
	 * Execute import
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function import()
	{
		// Remove the script time limit.
		@set_time_limit(0);
		ini_set('memory_limit', '5G');

		$processLock = new ProcessLock('manufacturer-seller-import');

		$force     = $this->app->input->getBool('force', false);
		$sellerUid = $this->app->input->getInt('seller_uid', 0);

		$processLock->unlock($force);

		$processLock->lock();

		// Do the business stuff
		$this->app->out('Initializing Import of manufacturers…');

		$this->app->out('Running Import of manufacturers…');

		$s = microtime(true);

		try
		{
			$msImport = new ManufacturerSellerImport($sellerUid);
			$msImport->executeProcess(false);
		}
		catch (RuntimeException|Exception $e)
		{
			$processLock->unlock();

			throw new Exception($e->getMessage(), $e->getCode(), $e);
		}

		$d = microtime(true) - $s;

		$this->app->out('Importing of manufacturers finished in ' . $d . ' seconds.');

		// Only release lock if locked by me, allow other forced job to keep running
		$processLock->unlock();
	}
}
