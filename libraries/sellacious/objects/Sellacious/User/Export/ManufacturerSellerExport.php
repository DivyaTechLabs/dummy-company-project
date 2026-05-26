<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\User\Export;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JFolder;
use Joomla\CMS\Factory;
use Joomla\Event\Event;
use JText;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Process\Cli;
use Sellacious\Process\ProcessLock;
use Sellacious\Template\ManufacturerExportNotificationTemplate;
use Sellacious\Utilities\Timer;
use SellaciousHelper;
use stdClass;

/**
 * Export manufacturer-seller combo
 *
 * @since  2.6.2
 */
class ManufacturerSellerExport
{
	/**
	 * @var   string
	 *
	 * @since  2.6.2
	 */
	public string $context = 'manufacturer-seller-export';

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
	 * @var   boolean
	 *
	 * @since  2.6.2
	 */
	protected bool $notifySeller = true;

	/**
	 * @var   boolean
	 *
	 * @since  2.6.2
	 */
	protected bool $notifyAdmin = true;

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
		$this->timer     = Timer::getInstance($this->context);
		$this->sellerUid = $sellerUid;

		if ($this->sellerUid > 0)
		{
			$this->setSellerName();
		}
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
		$logfileDir = $config->get('tmp_path') . '/manufacturer_seller_export/logs/' . $now->format('Y-m-d');
		$logfile    = $this->context . '-' . $now->format('His') . '.log';
		$executable = $config->get('php_executable', 'php');
		$script     = JPATH_SELLACIOUS . '/cli/user_export/user_export.php';

		$executor = new Cli($script, $executable);

		$executor->setOutputLog($logfile, $logfileDir);

		$params = [
			'task'          => 'manufacturerseller.export',
			'seller_uid'    => $this->sellerUid,
			'notify_seller' => $this->notifySeller,
			'notify_admin'  => $this->notifyAdmin,
		];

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

		$processLock = new ProcessLock($this->context);

		$processLock->unlock($force);

		$processLock->lock();

		$this->execute();

		$processLock->unlock();
	}

	/**
	 * Export manufacturer-seller combo
	 *
	 * @return  boolean
	 *
	 * @since   2.6.2
	 */
	public function execute(): bool
	{
		if (!$this->sellerUid)
		{
			$this->timer->enqueueMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_ERROR_SELLER_NOT_SELECTED'), 'error');

			return false;
		}

		jimport('joomla.filesystem.file');

		$date           = Factory::getDate();
		$folder         = 'manufacturer_exports';
		$fullFolderPath = JPATH_ROOT . '/' . $folder;
		$fileName       = 'manufacturer_export_' . $date->format('Y_m_d_H_i_s') . '.csv';
		$filePath       = $folder . '/' . $fileName;
		$fullFilePath   = $fullFolderPath . '/' . $fileName;

		JFolder::create($fullFolderPath);

		$handle = fopen($fullFilePath, 'wb');

		if (!$handle)
		{
			$this->timer->enqueueMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_ERROR_FILE_COULD_NOT_OPEN'), 'error');

			return false;
		}

		// Add Headers
		$cols   = ['Manufacturer', 'Selling', 'Authorised'];
		$cols[] = 'Name Variations - ' . $this->sellerName;

		fputcsv($handle, array_values($cols));

		try
		{
			$db    = $this->db;
			$query = $db->getQuery(true);

			$query->select('a.user_id as mfr_user_id, a.title as manufacturer, b.is_selling as selling, b.is_authorised as authorised')
				->from($db->qn('#__sellacious_manufacturers', 'a'))
				->join('left', $db->qn('#__sellacious_manufacturer_sellers', 'b') . ' ON b.manufacturer_id = a.user_id AND b.seller_uid = ' . $this->sellerUid)
				->where('a.state = 1')
				->order('a.title ASC');

			$iterator = $db->setQuery($query)->getIterator();

			foreach ($iterator as $obj)
			{
				$mfrUid = (int) $obj->mfr_user_id;

				unset($obj->mfr_user_id);

				$names = $this->helper->manufacturer->getNames($mfrUid, $this->sellerUid);

				$obj->selling    = $obj->selling ? JText::_('JYES') : JText::_('JNO');
				$obj->authorised = $obj->authorised ? JText::_('JYES') : JText::_('JNO');
				$obj->names      = implode(',', $names);

				fputcsv($handle, array_values((array) $obj));
			}

			fclose($handle);

			$this->timer->enqueueMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_SUCCESS'));
		}
		catch (Exception $e)
		{
			fclose($handle);

			$this->timer->enqueueMessage(JText::sprintf('COM_SELLACIOUS_MANUFACTURERS_EXPORT_ERROR_GENERIC', $e->getMessage()), 'error');

			return false;
		}

		$this->sendExportNotification($filePath, $fileName);

		return true;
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
		$processLock = new ProcessLock($this->context);

		return $processLock->check();
	}

	/**
	 * Whether to notify seller after export is completed
	 *
	 * @param   bool  $notifySeller  Value
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public function setNotifySeller(bool $notifySeller): void
	{
		$this->notifySeller = $notifySeller;
	}

	/**
	 * Whether to notify admin after export is completed
	 *
	 * @param   bool  $notifyAdmin  Value
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public function setNotifyAdmin(bool $notifyAdmin): void
	{
		$this->notifyAdmin = $notifyAdmin;
	}

	/**
	 * Send export email to users
	 *
	 * @param   string  $exportFilePath  Full path of file where manufacturers are exported
	 * @param   string  $exportFileName  File name
	 *
	 * @return  bool
	 *
	 * @since  2.6.2
	 */
	protected function sendExportNotification(string $exportFilePath, string $exportFileName): bool
	{
		$recipientTypes = [];

		if ($this->notifySeller)
		{
			$recipientTypes[] = 'seller';
		}

		if ($this->notifyAdmin)
		{
			$recipientTypes[] = 'admin';
		}

		if (!$recipientTypes)
		{
			return false;
		}

		try
		{
			$request                   = new stdClass;
			$request->seller_uid       = $this->sellerUid;
			$request->seller_name      = $this->sellerName;
			$request->export_file_path = $exportFilePath;
			$request->export_file_name = $exportFileName;

			$event = new Event('onManufacturerExport');

			$event->setArgument('request', $request);

			CommunicationHelper::eventNotification($event, ManufacturerExportNotificationTemplate::class, $recipientTypes);
		}
		catch (Exception $e)
		{
			$this->timer->enqueueMessage(JText::sprintf('COM_SELLACIOUS_MANUFACTURERS_EXPORT_MAIL_SENT_ERROR', $e->getMessage()), 'error');

			return false;
		}

		$this->timer->enqueueMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_MAIL_SENT'));

		return true;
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
