<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/**
 * Reset password controller class.
 *
 * @since   2.6.2
 */
class SellaciousControllerReset extends SellaciousControllerForm
{
	/**
	 * @var  string  The prefix to use with controller messages.
	 *
	 * @since  2.6.2
	 */
	protected $text_prefix = 'COM_SELLACIOUS_RESET';

	/**
	 * The URL view list variable.
	 *
	 * @var    string
	 *
	 * @since  2.6.2
	 */
	protected $view_list = 'reset';

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name
	 * @param   string  $prefix
	 * @param   array   $config
	 *
	 * @return  JModelLegacy
	 *
	 * @since   2.6.2
	 */
	public function getModel($name = 'Reset', $prefix = 'SellaciousModel', $config = null): JModelLegacy
	{
		return parent::getModel($name, $prefix, array('ignore_request' => false));
	}

	/**
	 * Method to request a password reset.
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function request(): bool
	{
		// Check the request token.
		$this->checkToken();

		/** @var SellaciousModelReset $model */
		$app   = JFactory::getApplication();
		$model = $this->getModel();
		$data  = $this->input->post->get('jform', array(), 'array');

		// Submit the password reset request.
		$return = $model->processResetRequest($data);

		// Check for a hard error.
		if ($return instanceof Exception)
		{
			// Get the error message to display.
			if ($app->get('error_reporting'))
			{
				$message = $return->getMessage();
			}
			else
			{
				$message = JText::_('COM_SELLACIOUS_USERS_RESET_REQUEST_ERROR');
			}

			// Go back to the request form.
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset', false), $message, 'error');

			return false;
		}
		elseif ($return === false)
		{
			// The request failed.
			// Go back to the request form.
			$message = JText::sprintf('COM_SELLACIOUS_USERS_RESET_REQUEST_FAILED', $model->getError());
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset', false), $message, 'warning');

			return false;
		}

		// To not expose if the user exists or not we send a generic message.
		$message = JText::_('COM_SELLACIOUS_USERS_RESET_REQUEST');
		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset&layout=confirm', false), $message, 'notice');

		return true;
	}

	/**
	 * Method to confirm the password request a password reset.
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function confirm(): bool
	{
		// Check the request token.
		$this->checkToken('request');

		/** @var SellaciousModelReset $model */
		$app   = JFactory::getApplication();
		$model = $this->getModel();
		$data  = $this->input->get('jform', array(), 'array');

		// Confirm the password reset request.
		$return = $model->processResetConfirm($data);

		// Check for a hard error.
		if ($return instanceof Exception)
		{
			// Get the error message to display.
			if ($app->get('error_reporting'))
			{
				$message = $return->getMessage();
			}
			else
			{
				$message = JText::_('COM_SELLACIOUS_USERS_RESET_CONFIRM_ERROR');
			}

			// Go back to the confirm form.
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset&layout=confirm', false), $message, 'error');

			return false;
		}
		elseif ($return === false)
		{
			// Confirm failed.
			// Go back to the confirm form.
			$message = JText::sprintf('COM_SELLACIOUS_USERS_RESET_CONFIRM_FAILED', $model->getError());

			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset&layout=confirm', false), $message, 'warning');

			return false;
		}
		else
		{
			// Confirm succeeded.
			// Proceed to step three.
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset&layout=complete', false));

			return true;
		}
	}

	/**
	 * Method to complete the password reset process.
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function complete(): bool
	{
		// Check for request forgeries
		$this->checkToken();

		/** @var SellaciousModelReset $model */
		$app   = JFactory::getApplication();
		$model = $this->getModel();
		$data  = $this->input->post->get('jform', array(), 'array');

		// Complete the password reset request.
		$return = $model->processResetComplete($data);

		// Check for a hard error.
		if ($return instanceof Exception)
		{
			// Get the error message to display.
			if ($app->get('error_reporting'))
			{
				$message = $return->getMessage();
			}
			else
			{
				$message = JText::_('COM_SELLACIOUS_USERS_RESET_COMPLETE_ERROR');
			}

			// Go back to the complete form.
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset&layout=complete', false), $message, 'error');

			return false;
		}
		elseif ($return === false)
		{
			// Complete failed.
			// Go back to the complete form.
			$message = JText::sprintf('COM_SELLACIOUS_USERS_RESET_COMPLETE_FAILED', $model->getError());

			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=reset&layout=complete', false), $message, 'warning');

			return false;
		}
		else
		{
			// Complete succeeded.
			// Proceed to the login form.
			$message = JText::_('COM_SELLACIOUS_USERS_RESET_COMPLETE_SUCCESS');

			$this->setRedirect(JRoute::_('index.php?option=com_users&view=login', false), $message);

			return true;
		}
	}

	/**
	 * Method to check if you can add a new record. Extended classes can override this if necessary.
	 *
	 * @param   array  $data  An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   2.6.2
	 */
	protected function allowAdd($data = array()): bool
	{
		return true;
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
	 * @since   2.6.2
	 */
	protected function allowEdit($data = array(), $key = 'id'): bool
	{
		return false;
	}
}
