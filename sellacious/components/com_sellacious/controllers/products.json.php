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

use Sellacious\Management\BulkAction\Products\ProductsBulkActionStatusChange;
use Sellacious\Management\BulkAction\Products\ProductsBulkActionTrashCleanup;

/**
 * Products AJAX controller class.
 *
 * @since   2.5.2
 */
class SellaciousControllerProducts extends SellaciousControllerAdmin
{
	/**
	 * Check status of current CLI operation of product trash cleanup
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	public function checkTrashCleanup()
	{
		try
		{
			if (ProductsBulkActionTrashCleanup::checkStatus())
			{
				echo new JResponseJson(2, JText::_('COM_SELLACIOUS_PRODUCTS_TRASH_CLEANUP_STATUS_RUNNING'));
			}
			else
			{
				echo new JResponseJson(1, JText::_('COM_SELLACIOUS_PRODUCTS_TRASH_CLEANUP_STATUS_NOT_RUNNING'));
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}
	}
	
	/**
	 * Check status of current CLI operation of trashing unpublished products
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	public function checkUnpublishToTrashStatus()
	{
		try
		{
			if (ProductsBulkActionStatusChange::checkStatus())
			{
				echo new JResponseJson(2, JText::_('COM_SELLACIOUS_PRODUCTS_UNPUBLISHED_TO_TRASH_STATUS_RUNNING'));
			}
			else
			{
				echo new JResponseJson(1, JText::_('COM_SELLACIOUS_PRODUCTS_UNPUBLISHED_TO_TRASH_STATUS_NOT_RUNNING'));
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}
	}
}
