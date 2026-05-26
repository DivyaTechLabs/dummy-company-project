<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * Payment method controller class.
 */
class SellaciousControllerPaymentMethod extends SellaciousControllerForm
{
	/**
	 * @var  string  The prefix to use with controller messages.
	 *
	 * @since  1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_PAYMENTMETHOD';

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array $data An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowAdd($data = array())
	{
		return $this->helper->access->check('paymentmethod.create');
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array  $data An array of input data.
	 * @param   string $key  The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$me            = JFactory::getUser();
		$paymentMethod = $this->helper->paymentMethod->getItem($data[$key]);

		return $this->helper->access->check('paymentmethod.edit') ||
			($this->helper->access->check('paymentmethod.edit.own')) && ($me->id == $paymentMethod->seller_uid || $me->id == $paymentMethod->created_by);
	}

	/**
	 * Update userState with the latest form data
	 *
	 * @throws Exception
	 *
	 * @since   1.0.0
	 */
	public function setType()
	{
		// Initialise variables.
		// Get the posted values from the request.
		$data     = $this->input->post->get('jform', array(), 'array');
		$recordId = $this->input->getInt('id');

		//Save the data in the session.
		$this->app->setUserState('com_sellacious.edit.paymentmethod.data', $data);
		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_item . $this->getRedirectToItemAppend($recordId), false));
	}

	/**
	 * Method to restore mode for a method (live or sandbox)
	 *
	 * @return bool
	 *
	 * @since version
	 */
	public function restoreMode()
	{
		// Check for request forgeries
		JSession::checkToken('GET') or jexit(JText::_('JINVALID_TOKEN'));

		$id = $this->app->input->getInt('id', 0);

		try
		{
			if (!$this->allowEdit(array('id' => $id)))
			{
				throw new Exception(JText::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'));
			}

			if ($this->helper->paymentMethod->restoreMode($id))
			{
				$this->setMessage(JText::_('COM_SELLACIOUS_PAYMENTMETHOD_MODE_RESTORE_SUCCESS'));
			}
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
		}

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=paymentmethods', false));

		return true;
	}
}
