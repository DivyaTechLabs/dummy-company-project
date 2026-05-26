<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;

/**
 * Mailqueue list controller class.
 *
 * @since   2.5.1
 */
class SellaciousControllerMailqueue extends SellaciousControllerAdmin
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since   2.5.1
	 */
	protected $text_prefix = 'COM_SELLACIOUS_MAILQUEUE';

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name
	 * @param   string  $prefix
	 * @param   null    $config
	 *
	 * @return  object
	 *
	 * @since   2.5.1
	 */
	public function getModel($name = 'Mailqueue', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Resend mail
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	public function resend()
	{
		$this->checkToken('request');

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=mailqueue', false));

		try
		{
			/** @var  SellaciousModelMailQueue  $model */
			$cid   = $this->input->get('cid', array(), 'array');
			$cid   = ArrayHelper::toInteger($cid);
			$model = $this->getModel();
			$canDo = AccessHelper::getAllowed('com_sellacious');

			if (!$canDo->some(array('mailqueue.list')))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$model->resend($cid);

			$this->setMessage(JText::plural('COM_SELLACIOUS_MAILQUEUE_RESEND_SUCCESS', count($cid)));
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}

		return true;
	}
}
