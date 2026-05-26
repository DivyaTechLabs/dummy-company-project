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
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * RMA Request controller class
 *
 * @since  2.4.0
 */
class SellaciousControllerRmarequest extends SellaciousControllerForm
{
	/**
	 * @var  string  The prefix to use with controller messages.
	 *
	 * @since   2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_RMAREQUEST';

	/**
	 * Method to check if you can add a new record.
	 *
	 * @param   array $data An array of input data.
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
	 * @param   array  $data An array of input data.
	 * @param   string $key  The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$request = $this->helper->rmaRequest->loadObject(array(
			'id'          => $data[$key],
			'list.select' => 'a.*, oi.seller_uid',
			'list.join'   => array(
				array('left', '#__sellacious_order_items oi ON oi.order_id = a.order_id AND oi.item_uid = a.item_uid')
			)
		));

		if (!$request->id)
		{
			return false;
		}

		$me    = JFactory::getUser();
		$allow = $this->helper->access->check('rmarequest.edit') ||
		         ($this->helper->access->check('rmarequest.edit.own') && $request->seller_uid == $me->id);

		if (!$allow)
		{
			return true;
		}

		/** @var SellaciousModelRmarequest $model */
		$model = $this->getModel();

		// Only manual payment allowed
		if (!$model->isManualRefundAllowed($request->order_id))
		{
			return false;
		}

		return true;
	}

	/**
	 * Method to save a record.
	 *
	 * @param   string  $key     The name of the primary key of the URL variable.
	 * @param   string  $urlVar  The name of the URL variable if different from the primary key (sometimes required to avoid router collisions).
	 *
	 * @return  boolean  True if successful, false otherwise.
	 *
	 * @since   2.4.0
	 */
	public function save($key = null, $urlVar = null)
	{
		if (parent::save($key, $urlVar))
		{
			$model    = $this->getModel();
			$recordId = $model->getState($this->context . '.id');

			$this->setMessage(JText::_($this->text_prefix . '_MANUAL_REFUND_SAVE_SUCCESS'));
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=rmarequest&layout=edit&close=1&id=' . $recordId, false));
		}

		return false;
	}
}
