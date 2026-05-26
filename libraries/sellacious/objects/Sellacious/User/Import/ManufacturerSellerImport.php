<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\User\Import;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JFile;
use Joomla\CMS\Factory;
use JText;
use Sellacious\Media\Upload\Uploader;
use Sellacious\Process\Cli;
use Sellacious\Process\ProcessLock;
use Sellacious\Utilities\Timer;
use SellaciousHelper;

/**
 * Import manufacturer-seller combo
 *
 * @since  2.6.2
 */
class ManufacturerSellerImport
{
	/**
	 * @var   JDatabaseDriver|null
	 *
	 * @since  2.6.2
	 */
	protected ?JDatabaseDriver $db;

	/**
	 * @var   Timer
	 *
	 * @since  2.6.2
	 */
	protected Timer $timer;

	/**
	 * @var   string[]
	 *
	 * @since  2.6.2
	 */
	public array $headers = ['Manufacturer', 'Selling', 'Authorised'];

	/**
	 * @var   int
	 *
	 * @since  2.6.2
	 */
	protected int $sellerUid = 0;

	/**
	 * @var   bool|SellaciousHelper
	 *
	 * @since  2.6.2
	 */
	protected $helper;

	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	protected string $sellerName = '';

	/**
	 * Constructor method
	 *
	 * @param   int  $sellerUid  Seller user id
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function __construct(int $sellerUid)
	{
		$this->db        = Factory::getDbo();
		$this->helper    = SellaciousHelper::getInstance();
		$this->timer     = Timer::getInstance('manufacturer-seller-import');
		$this->sellerUid = $sellerUid;

		if ($this->sellerUid > 0)
		{
			$this->setSellerName();
		}

		$this->headers[] = 'Name Variations - ' . $this->sellerName;
	}

	/**
	 * Method to queue the CLI based process to run in the background
	 *
	 * @param   integer  $userId  The masked joomla/sellacious user for whom the process will be run
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function executeCli(int $userId)
	{
		$now        = Factory::getDate();
		$config     = Factory::getConfig();
		$logfileDir = $config->get('tmp_path') . '/manufacturer_seller_import/logs/' . $now->format('Y-m-d');
		$logfile    = 'manufacturer-seller-import-' . $now->format('His') . '.log';
		$executable = $config->get('php_executable', 'php');
		$script     = JPATH_SELLACIOUS . '/cli/user_import/user_import.php';

		$executor = new Cli($script, $executable);

		$executor->setOutputLog($logfile, $logfileDir);

		$params = ['task' => 'manufacturerseller.import', 'seller_uid' => $this->sellerUid];

		$executor->execute($userId, $params);
	}

	/**
	 * Import manufacturers with process locks
	 *
	 * @param   bool  $force  Whether to forcefully shutdown existing bulk action process and restart
	 *
	 * @return  void
	 *
	 * @since  2.6.2
	 */
	public function executeProcess(bool $force)
	{
		// Remove the script time limit.
		@set_time_limit(0);

		ini_set('memory_limit', '5G');
		jimport('joomla.filesystem.folder');

		$processLock = new ProcessLock('manufacturer-seller-import');

		$processLock->unlock($force);

		$processLock->lock();

		$this->execute();

		$processLock->unlock();
	}

	/**
	 * Import manufacturer-seller combo
	 *
	 * @return  boolean
	 *
	 * @since   2.6.2
	 */
	public function execute(): bool
	{
		if (!$this->sellerUid)
		{
			$this->timer->enqueueMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_ERROR_SELLER_NOT_SELECTED'), 'error');

			return false;
		}

		jimport('joomla.filesystem.file');


		$helper = SellaciousHelper::getInstance();
		$config = Factory::getConfig();
		$folder = $config->get('tmp_path') . '/manufacturer_seller_import/files/';
		$files  = glob($folder . '/*.csv');

		$this->timer->enqueueMessage('Manufacturer Seller import started.');

		foreach ($files as $file)
		{
			$fp = fopen($file, 'r');

			if (!$fp)
			{
				continue;
			}

			try
			{
				// First row contains header
				$keys = fgetcsv($fp);

				if ($keys !== $this->headers)
				{
					throw new Exception(JText::sprintf('COM_SELLACIOUS_MANUFACTURERS_IMPORT_ERROR_HEADERS_NOT_MATCH', implode(',', $this->headers)));
				}

				while ($row = fgetcsv($fp))
				{
					set_time_limit(30);

					$record = array_combine($keys, $row);
					$mfrUid = $helper->manufacturer->loadResult(['list.select' => 'a.user_id', 'title' => $record['Manufacturer']]);

					if (!$mfrUid)
					{
						continue;
					}

					$isSelling    = strtolower($record['Selling']);
					$isAuthorised = strtolower($record['Authorised']);

					$helper->manufacturer->setState($mfrUid, $this->sellerUid, $isSelling === 'yes', $isAuthorised === 'yes');

					// Add Names
					$names = $record['Name Variations - ' . $this->sellerName];
					$names = array_map('trim', array_filter(explode(',', $names)));

					if ($names)
					{
						// Only add unique entries
						$existingNames = $this->helper->manufacturer->getNames($mfrUid, $this->sellerUid);
						$uniqueNames   = array_diff($names, $existingNames);

						$this->helper->manufacturer->addNames($mfrUid, $uniqueNames, $this->sellerUid);
					}
				}

				fclose($fp);

				// Remove the temporary file
				JFile::delete($file);
			}
			catch (Exception $e)
			{
				fclose($fp);

				// Remove the temporary file
				JFile::delete($file);

				$this->timer->enqueueMessage($e->getMessage(), 'warning');
			}
		}

		$this->timer->enqueueMessage('Manufacturer Seller import completed.');

		return true;
	}

	/**
	 * Temporary upload the CSV file
	 *
	 * @throws  Exception
	 *
	 * @since  2.6.2
	 */
	public function temporaryUpload()
	{
		$uploader = new Uploader(['csv']);
		$config   = Factory::getConfig();
		$files    = $uploader->upload('jform.import_file', $config->get('tmp_path') . '/manufacturer_seller_import/files/', '*', false, 1);

		if (!$files)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_ERROR_UPLOAD_FAILED'));
		}
	}

	/**
	 * Check status of current task
	 *
	 * @return  bool
	 *
	 * @since   2.6.2
	 */
	public function checkStatus(): bool
	{
		$processLock = new ProcessLock('manufacturer-seller-import');

		return $processLock->check();
	}

	/**
	 * Retrieve name from current seller and set to the object
	 *
	 * @since  2.6.2
	 */
	protected function setSellerName(): void
	{
		$seller = $this->helper->seller->loadObject(array('list.select' => 'a.title, a.store_name', 'id' => $this->sellerUid));

		if ($seller)
		{
			$this->sellerName = ($seller->title ?: $seller->store_name);
		}
		else
		{
			$this->sellerName = $this->helper->user->loadResult(array('list.select' => 'a.name', 'id' => $this->sellerUid));
		}
	}
}
