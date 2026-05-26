<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * Order status form controller class.
 *
 * @since   2.4.0
 */
class SellaciousControllerOrderstatusform extends SellaciousControllerForm
{
	/**
	 * @var     string   The prefix to use with controller messages.
	 *
	 * @since   2.4.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_ORDER_STATUS_FORM';

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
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
	 * Extended classes can override this if necessary.
	 *
	 * @param   array   $data  An array of input data.
	 * @param   string  $key   The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		return $canDo->some(array('order.item.edit.status', 'order.item.edit.status.own'));
	}

	/**
	 * Method to edit an existing record.
	 *
	 * @param   string  $key     The name of the primary key of the URL variable.
	 * @param   string  $urlVar  The name of the URL variable if different from the primary key
	 *                           (sometimes required to avoid router collisions).
	 *
	 * @return  boolean  True if access level check and checkout passes, false otherwise.
	 *
	 * @since   2.4.0
	 */
	public function edit($key = null, $urlVar = null)
	{
		$id       = $this->input->getInt('id');
		$oid      = $this->input->getInt('order_id');
		$layout   = $this->input->getString('layout');
		$statusId = $this->input->get('status_id', '');

		// If id is provided, then array of ids cannot be used
		if ($id)
		{
			$this->app->setUserState('com_sellacious.orderitems.ids', null);
		}

		$this->app->setUserState('com_sellacious.orderstatusform.status_id', $statusId);
		$this->app->setUserState('com_sellacious.orderstatusform.order_id', $oid);
		$this->app->setUserState('com_sellacious.orderstatusform.layout', $layout);

		return parent::edit($key, $urlVar);
	}
}
