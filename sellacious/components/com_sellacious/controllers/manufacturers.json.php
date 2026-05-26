<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\User\Export\ManufacturerSellerExport;
use Sellacious\User\Import\ManufacturerSellerImport;

defined('_JEXEC') or die;

/**
 * List controller class
 *
 * @since   2.4.0
 */
class SellaciousControllerManufacturers extends SellaciousControllerBase
{
	/**
	 * AJAX Method to add manufacturer name alias
	 *
	 * @since   2.4.0
	 */
	public function addNameAlias()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$uId  = $this->app->input->getInt('user_id');
			$mId  = $this->app->input->getInt('mfr_id');
			$name = $this->app->input->getString('keyword');

			if (!$name || !$mId)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_MANUFACTURERS_NAME_VARIATION_INVALID_INPUT'));
			}

			if ($this->helper->manufacturer->getByName($name, false) || $this->helper->manufacturer->getByAlternateName($name, $uId, false))
			{
				throw new Exception(JText::sprintf('COM_SELLACIOUS_MANUFACTURERS_NAME_VARIATION_DUPLICATE_INPUT', $name));
			}

			$this->helper->manufacturer->addNames($mId, array($name), $uId);

			echo new JResponseJson($name);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * AJAX Method to remove manufacturer name alias
	 *
	 * @since   2.4.0
	 */
	public function removeNameAlias()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$uId  = $this->app->input->getInt('user_id');
			$mId  = $this->app->input->getInt('mfr_id');
			$name = $this->app->input->getString('keyword');

			$this->helper->manufacturer->removeNames($mId, array($name), $uId);

			echo new JResponseJson($name);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * AJAX Method to set manufacturer seller selling status
	 *
	 * @since   2.6.1
	 */
	public function setSelling()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$mId   = $this->app->input->getInt('mfr_id');
			$uId   = $this->app->input->getInt('user_id');
			$value = $this->app->input->getBool('value');

			if (!$uId || !$mId)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_MANUFACTURERS_SELLER_INVALID_INPUT'));
			}

			$this->helper->manufacturer->setState($mId, $uId, $value);

			echo new JResponseJson($value);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * AJAX Method to set manufacturer seller authorised distributor status
	 *
	 * @since   2.6.1
	 */
	public function setAuthorised()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$uId   = $this->app->input->getInt('user_id');
			$mId   = $this->app->input->getInt('mfr_id');
			$value = $this->app->input->getBool('value');

			if (!$uId || !$mId)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_MANUFACTURERS_SELLER_INVALID_INPUT'));
			}

			$this->helper->manufacturer->setState($mId, $uId, null, $value);

			echo new JResponseJson($value);
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Check status of current CLI operation of importing manufacturers
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public function checkImport()
	{
		try
		{
			$sellerUid = $this->input->getInt('seller_uid', 0);
			$import    = new ManufacturerSellerImport($sellerUid);
			$url       = JRoute::_('index.php?option=com_sellacious&view=manufacturers', false);

			if ($import->checkStatus())
			{
				echo new JResponseJson(['status' => 2, 'url' => $url], JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_STATUS_RUNNING'));
			}
			else
			{
				echo new JResponseJson(['status' => 1, 'url' => $url], JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_STATUS_NOT_RUNNING'));
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}
	}

	/**
	 * Check status of current CLI operation of export manufacturers
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	public function checkExport()
	{
		try
		{
			$sellerUid = $this->input->getInt('seller_uid', 0);
			$export    = new ManufacturerSellerExport($sellerUid);
			$url       = JRoute::_('index.php?option=com_sellacious&view=manufacturers', false);

			if ($export->checkStatus())
			{
				echo new JResponseJson(['status' => 2, 'url' => $url], JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_STATUS_RUNNING'));
			}
			else
			{
				echo new JResponseJson(['status' => 1, 'url' => $url], JText::_('COM_SELLACIOUS_MANUFACTURERS_EXPORT_STATUS_NOT_RUNNING'));
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}
	}
}
