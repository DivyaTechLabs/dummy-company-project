<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;

/**
 * Order items controller class.
 *
 * @since   2.4.0
 */
class SellaciousControllerOrderItems extends SellaciousControllerAdmin
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since   2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_ORDER_ITEMS';

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerAdmin
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->registerTask('viewStatusLog', 'changeStatus');
	}

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   null    $config  Configuration array for model. Optional.
	 *
	 * @return  object
	 *
	 * @since   2.4.0
	 */
	public function getModel($name = 'OrderItems', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Method to change status of order items
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function changeStatus()
	{
		$oid                 = $this->input->getInt('order_id');
		$cid                 = $this->input->post->get('cid', array(), 'array');
		$cid                 = ArrayHelper::toInteger($cid);
		$nxtStatusId         = $this->input->getInt('next_status_id');
		$fulfilmentStatuses  = $this->input->get('fulfilment_statuses');

		if (count($cid) === 0)
		{
			$cid = explode('.', $this->input->get('cid'));
		}

		$return = JRoute::_('index.php?option=com_sellacious&view=orderitems&order_id=' . $oid
			. '&fulfilment_statuses=' . urlencode($fulfilmentStatuses), false
		);

		if (count($cid) == 0)
		{
			$this->setMessage(JText::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
			$this->setRedirect($return);

			return false;
		}

		if (!$this->helper->order->checkItemsStatusMatch($oid, $cid))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_STATUS_NOT_MATCH'), 'warning');
			$this->setRedirect($return);

			return false;
		}

		if (count($cid) > 1)
		{
			$filters  = array(
				'list.select' => 'item_uid',
				'list.from'   => '#__sellacious_order_items',
				'id'          => $cid
			);
			$itemUids = $this->helper->order->loadColumn($filters);

			$sameShippingRuleItems = $this->helper->order->hasSameShippingRuleItems($oid, $itemUids);
			$isNxtShippedStatus    = $this->helper->order->hasNextStatus('shipped', $oid, $itemUids);

			if ($isNxtShippedStatus && !$sameShippingRuleItems)
			{
				$this->setMessage(JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_SHIPPING_RULE_NOT_MATCH'), 'warning');
				$this->setRedirect($return);

				return false;
			}
		}

		// RMA statuses cannot be changed from here
		if ($this->getTask() != 'viewStatusLog' && $this->helper->rmaRequest->isOrderInRma($oid, $cid))
		{
			$returnText = JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_STATUS_RETURN_EXCHANGE');
			$link       = JHtml::link('index.php?option=com_sellacious&view=rmarequests', $returnText, array('target' => '_blank'));

			$this->setMessage(JText::sprintf('COM_SELLACIOUS_ORDER_STATUS_ITEM_STATUS_IS_RMA', $link), 'warning');
			$this->setRedirect($return);

			return false;
		}

		$this->app->setUserState('com_sellacious.orderitems.ids', $cid);

		$redirect = 'index.php?option=com_sellacious&task=orderstatusform.edit&order_id=' . $oid . '&return=' . base64_encode($return);

		if ($this->getTask() == 'viewStatusLog')
		{
			$redirect .= '&layout=log';
		}

		if ($nxtStatusId)
		{
			$redirect .= '&status_id=' . $nxtStatusId;
		}

		$this->setRedirect(JRoute::_($redirect, false));

		return true;
	}

	/**
	 * Restore/Reverse stock changes for the items in the order
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function restoreStock()
	{
		$oid  = $this->input->post->getInt('order_id');
		$cids = $this->input->post->get('cid', array(), 'array');
		$cids = ArrayHelper::toInteger($cids);

		$redirect = JRoute::_('index.php?option=com_sellacious&view=orderitems&order_id=' . $oid, false);

		if (count($cids) == 0)
		{
			$this->setMessage(JText::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
			$this->setRedirect($redirect);

			return false;
		}

		$filters  = array(
			'list.select' => 'item_uid',
			'list.from'   => '#__sellacious_order_items',
			'id'          => $cids
		);
		$itemUids = $this->helper->order->loadColumn($filters);

		$errors   = array();
		$restored = $this->helper->order->restoreTestOrderStock($oid, $itemUids, $errors);

		if (!$restored)
		{
			foreach ($errors as $error)
			{
				$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_ORDER_RESTORE_STOCK_FAILED', $error), 'error');
			}
		}
		else
		{
			foreach ($errors as $error)
			{
				$this->app->enqueueMessage($error, 'warning');
			}

			$this->setMessage(JText::_('COM_SELLACIOUS_ORDER_RESTORE_STOCK_SUCCESS', 'success'));
		}

		$this->setRedirect(JRoute::_($redirect, false));

		return true;
	}
}
