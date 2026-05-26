<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Return Exchange Request list controller class
 *
 * @since  2.4.0
 */
class SellaciousControllerRmarequests extends SellaciousControllerAdmin
{
	/**
	 * @var  string  The prefix to use with controller messages.
	 *
	 * @since   2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_RMAREQUESTS';

	/**
	 * Retry refund from payment source
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function retryRefund()
	{
		$requestId = $this->input->getInt('id');

		if (!$requestId)
		{
			throw new Exception(JText::_($this->text_prefix . '_RETRY_REFUND_ERROR_INVALID_REQUEST'));
		}

		$table = SellaciousTable::getInstance('RmaRequest');
		$table->load($requestId);

		if (!$table->get('id'))
		{
			throw new Exception(JText::_($this->text_prefix . '_RETRY_REFUND_ERROR_INVALID_REQUEST'));
		}

		$orderId = $table->get('order_id');
		$itemUid = $table->get('item_uid');

		try
		{
			if ($table->get('context' == 'order.item.return'))
			{
				$this->helper->order->returnOrderItem($orderId, $itemUid, false);
			}
			elseif ($table->get('context' == 'order.item.cancellation'))
			{
				$this->helper->order->cancelOrderItem($orderId, $itemUid, false);
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=rmarequests', false));

			return false;
		}

		$this->setMessage(JText::_($this->text_prefix . '_RETRY_REFUND_SUCCESS'));
		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=rmarequests', false));

		return true;
	}
}
