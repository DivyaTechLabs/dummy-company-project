<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// no direct access.
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Inventorylog list controller class.
 */
class SellaciousControllerInventorylog extends SellaciousControllerAdmin
{
	/**
	 * @var		string	The prefix to use with controller messages.
	 *
	 * @since	2.5.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_INVENTORYLOG';

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name
	 * @param   string  $prefix
	 * @param   array   $config
	 *
	 * @return  JModelLegacy
	 */
	public function getModel($name = 'Inventorylog', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Method to export Log as csv.
	 *
	 * @return  void|boolean
	 *
	 * @since   2.5.0
	 */
	public function export()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try
		{
			$canDo = AccessHelper::getAllowed('com_sellacious');

			if (!$canDo->get('inventorylog.list'))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_INVENTORYLOG_EXPORT_NOT_ALLOWED'));
			}

			$handlerName = strtolower($this->view_list);
			$filename    = $handlerName . "_" . date("Y-m-d_H-i", time()) . '.csv';

			$model   = $this->getModel('Inventorylog');
			$csvData = $model->getCsvData();

			header('Content-type: text/csv');
			header('content-disposition: attachment;filename="' . basename($filename) . '"');
			header('Pragma: no-cache');
			header('Expires: 0');

			echo $this->helper->core->array2csv($csvData);
			jexit();
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=inventorylog', false));

			return false;
		}
	}
}
