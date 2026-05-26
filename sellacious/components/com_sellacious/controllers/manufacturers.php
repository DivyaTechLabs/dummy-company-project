<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\User\Export\ManufacturerSellerExport;
use Sellacious\User\Import\ManufacturerSellerImport;

/**
 * List controller class
 *
 * @since   2.6.2
 */
class SellaciousControllerManufacturers extends SellaciousControllerBase
{
	/**
	 * Method to export manufacturers connected with sellers
	 *
	 * @return  bool
	 *
	 * @since   2.6.2
	 */
	public function export(): bool
	{
		JSession::checkToken() or die('Invalid Token');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=manufacturers', false));

		$access    = AccessHelper::getAllowed('com_sellacious');
		$model     = $this->getModel('Manufacturers', 'SellaciousModel');
		$sellerUid = $model->getState('manufacturer.alias_uid');

		if (!$sellerUid)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_ERROR_SELLER_NOT_SELECTED'), 'error');

			return false;
		}

		if (!$access->get('manufacturer.alias.export'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_ACCESS_NOT_ALLOWED'), 'error');

			return false;
		}

		try
		{
			ignore_user_abort(true);

			$export = new ManufacturerSellerExport($sellerUid);

			if ($access->get('manufacturer.alias'))
			{
				$export->setNotifySeller(false);
			}
			elseif ($access->get('manufacturer.alias.own'))
			{
				$export->setNotifyAdmin(false);
			}

			// Execute through CLI or directly
			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$export->executeCli(JFactory::getUser()->id);
			}
			else
			{
				$export->executeProcess(false);
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=manufacturers&force_check_export=1', false));
		$this->setMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_STARTED'));

		return true;
	}

	/**
	 * Execute import
	 *
	 * @return  bool
	 *
	 * @since  2.6.2
	 */
	public function import(): bool
	{
		JSession::checkToken() or die('Invalid Token');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=manufacturers', false));

		$access    = AccessHelper::getAllowed('com_sellacious');
		$model     = $this->getModel('Manufacturers', 'SellaciousModel');
		$sellerUid = $model->getState('manufacturer.alias_uid');

		if (!$access->get('manufacturer.alias.import'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_ACCESS_NOT_ALLOWED'), 'error');

			return false;
		}

		try
		{
			$files = $this->input->files->get('jform');

			if (!$files || !isset($files['import_file']))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_ERROR_NO_FILE'));
			}

			ignore_user_abort(true);

			$import  = new ManufacturerSellerImport($sellerUid);
			$tmpName = $files['import_file']['tmp_name'];
			$fp      = fopen($tmpName, 'r');

			// First row contains header
			$keys = fgetcsv($fp);

			if ($keys !== $import->headers)
			{
				throw new Exception(JText::sprintf('COM_SELLACIOUS_MANUFACTURERS_IMPORT_ERROR_HEADERS_NOT_MATCH', implode(',', $import->headers)));
			}

			// Upload it on a temporary place
			$import->temporaryUpload();

			// Execute through CLI or directly
			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$import->executeCli(JFactory::getUser()->id);
			}
			else
			{
				$import->executeProcess(false);
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=manufacturers&force_check_import=1', false));
		$this->setMessage(JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_SUCCESS'));

		return true;
	}
}
