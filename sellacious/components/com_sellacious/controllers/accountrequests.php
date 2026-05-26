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

/**
 * FBP Account requests controller class.
 *
 * @since   2.4.4
 */
class SellaciousControllerAccountRequests extends SellaciousControllerAdmin
{
	/**
	 * @var		string	The prefix to use with controller messages.
	 * @since	2.4.4
	 */
	protected $text_prefix = 'COM_SELLACIOUS_ACCOUNT_REQUESTS';

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name    The model name
	 * @param   string  $prefix  The model prefix
	 * @param   null    $config  The configuration options for the model instance
	 *
	 * @since   2.4.4
	 *
	 * @return  JModelLegacy
	 */
	public function getModel($name = 'AccountRequest', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Method to approve/reject account creation request(s)
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function publish()
	{
		$cid = (array) $this->input->get('cid', array(), 'int');

		parent::publish();

		if (count($cid) == 1)
		{
			$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=accountrequest&layout=edit&id=' . $cid[0], false));
		}
	}
}
