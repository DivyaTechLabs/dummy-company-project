<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Document\UserAgreement;

/**
 * User agreement controller class.
 *
 * @since   2.6.2
 */
class SellaciousControllerUserAgreement extends SellaciousControllerForm
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since  2.6.2
	 */
	protected $text_prefix = 'COM_SELLACIOUS_USERAGREEMENT';

	/**
	 * Method to save a record.
	 *
	 * @param   string  $key     The name of the primary key of the URL variable.
	 * @param   string  $urlVar  The name of the URL variable if different from the primary key (sometimes required to avoid router collisions).
	 *
	 * @return  boolean  True if successful, false otherwise.
	 *
	 * @since   2.6.2
	 */
	public function save($key = null, $urlVar = null): bool
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=useragreement', false));

		$agreed = $this->input->get('user_agreement');
		$docId  = $this->input->get('document_id');

		if (!$docId)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_USERAGREEMENT_ERROR_NO_TERMS_FOUND'), 'error');

			return false;
		}

		if (!$agreed)
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_USERAGREEMENT_ERROR_NOT_AGREED'), 'error');

			return false;
		}

		try
		{
			$userId    = JFactory::getUser()->id;
			$agreement = new UserAgreement($userId);

			$agreement->markAsAgreed($docId);
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}

		$this->setMessage(JText::_('COM_SELLACIOUS_USERAGREEMENT_AGREED_SUCCESS'));

		return true;
	}

	/**
	 * Method to cancel an edit.
	 *
	 * @param   string  $key  The name of the primary key of the URL variable.
	 *
	 * @return  boolean  True if access level checks pass, false otherwise.
	 *
	 * @since   2.6.2
	 */
	public function cancel($key = null): bool
	{
		$this->setRedirect(JRoute::_('index.php?option=com_sellacious', false));

		return true;
	}
}
