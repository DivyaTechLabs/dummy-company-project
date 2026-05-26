<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;

/**
 * Controller class for payment status form
 *
 * @since   2.4.0
 */
class SellaciousControllerPaymentStatusForm extends SellaciousControllerForm
{
	/**
	 * The URL view list variable.
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $view_list = 'orderitems';

	/**
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_PAYMENTSTATUSFORM';

	/**
	 * Method to check if you can add a new record.
	 *
	 * @param   array  $data  An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function allowAdd($data = array())
	{
		return false;
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * @param   array   $data  An array of input data.
	 * @param   string  $key   The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if (!$canDo->get('order.item.edit.status'))
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_PAYMENT_STATUS_CHANGE_ACCESS_DENIED'), 'warning');

			return false;
		}

		return true;
	}

	/**
	 * Gets the URL arguments to append to a list redirect.
	 *
	 * @return  string  The arguments to append to the redirect URL.
	 *
	 * @since   2.4.0
	 */
	protected function getRedirectToListAppend()
	{
		$append = parent::getRedirectToListAppend();

		if ($orderId = $this->app->input->get('id'))
		{
			$append .= '&order_id=' . $orderId;
		}

		$append .= '&layout=close';

		return $append;
	}
}
