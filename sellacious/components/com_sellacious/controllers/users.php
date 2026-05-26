<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.

defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\User\User;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;

/**
 * Profiles list controller class.
 */
class SellaciousControllerUsers extends SellaciousControllerAdmin
{
	/**
	 * @var		string	The prefix to use with controller messages.
	 * @since	1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_USERS';

	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->registerTask('showSeller', 'changeProfileState');
		$this->registerTask('hideSeller', 'changeProfileState');
		$this->registerTask('showManufacturer', 'changeProfileState');
		$this->registerTask('hideManufacturer', 'changeProfileState');
		$this->registerTask('deletewop', 'delete');
	}

	/**
	 * Proxy for getModel.
	 *
	 * @since	1.6
	 */
	public function getModel($name = 'User', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Resend Activation Mail to inactive users
	 *
	 * @return bool
	 *
	 * @throws Exception
	 *
	 * @since   1.6.0
	 */
	public function resendActivationMail()
	{
		JSession::checkToken() or die('JINVALID_TOKEN');

		$this->setRedirect($this->getReturnURL());

		$cid = (array) $this->input->post->get('cid', array(), 'array');

		if (count($cid) < 1)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_USER_SELECTED'), 'notice');

			return false;
		}
		else
		{
			// Exclude Super Users and already activated users.
			foreach ($cid as $i => $id)
			{
				$user        = User::getInstance($id);
				$isShopAdmin = $user->authorise('app.admin');

				if ($isShopAdmin || $user->getUser()->get('activation') == '')
				{
					// Prune records that are already activated.
					unset($cid[$i]);
				}
			}

			if (count($cid) > 0)
			{
				/** @var  \SellaciousModelUser $model */
				$model = $this->getModel();

				// Make sure the record ids are integers
				$cid = ArrayHelper::toInteger($cid);

				try
				{
					// Resend Activation Mail.
					$model->resendActivationMail($cid);

					$this->setMessage(JText::_($this->text_prefix . '_RESEND_VERIFICATION_MAIL_SUCCESS'), 'message');

				}
				catch (Exception $e)
				{
					$this->setMessage($e->getMessage(), 'error');

					return false;
				}

			}
			else
			{
				$this->setMessage(JText::_($this->text_prefix . '_SELECTED_RECORDS_ALREADY_VERIFIED'), 'warning');

				return false;
			}
		}

		return true;
	}

	/**
	 * Send Password Reset Mail to selected users
	 *
	 * @return bool
	 *
	 * @throws Exception
	 *
	 * @since   1.6.0
	 */
	public function resetPasswordMail()
	{
		JSession::checkToken() or die('JINVALID_TOKEN');

		$this->setRedirect($this->getReturnURL());

		$cid = (array) $this->input->post->get('cid', array(), 'array');

		if (count($cid) < 1)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_USER_SELECTED'), 'notice');

			return false;
		}
		else
		{
			// Exclude Super Users and already activated users.
			foreach ($cid as $i => $id)
			{
				// Get the user object.
				$user        = User::getInstance($id);
				$isShopAdmin = $user->authorise('app.admin');

				if ($isShopAdmin || $user->getUser()->block)
				{
					// Prune records that are not fullfilled conditions.
					unset($cid[$i]);
				}
			}

			if (count($cid) > 0)
			{
				/** @var  \SellaciousModelUser $model */
				$model = $this->getModel();

				// Make sure the record ids are integers
				$cid = ArrayHelper::toInteger($cid);

				try
				{
					// Process Reset Password Request.
					$model->processResetPasswordRequest($cid);

					$this->setMessage(JText::_($this->text_prefix . '_RESET_PASSWORD_MAIL_SUCCESS'), 'message');

				}
				catch (Exception $e)
				{
					$this->setMessage($e->getMessage(), 'error');

					return false;
				}

			}
			else
			{
				$this->setMessage(JText::_($this->text_prefix . '_SELECTED_RECORDS_BLOCKED_OR_ADMIN'), 'warning');

				return false;
			}
		}

		return true;
	}

	/**
	 * Method to show/hide a profile
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function changeProfileState()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		$cid  = $this->input->post->get('cid');
		$task = $this->getTask();

		if (preg_match('/^(show|hide)(seller|manufacturer)$/i', strtolower($task), $matches))
		{
			list(, $state, $type) = $matches;
			$state                = $state == 'show' ? 1 : 0;
		}
		else
		{
			return false;
		}

		if (count($cid) == 0)
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_NO_ITEM_SELECTED', $type), 'warning');

			return false;
		}

		/** @var  SellaciousModelUser  $model */
		$model  = $this->getModel();
		$result = $model->setProfileState($cid, $state, $type);

		if ($result)
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_N_ITEMS_' . ($state ? 'MADE_VISIBLE' : 'HIDDEN'), count($cid), $type));

			return true;
		}
		else
		{
			$this->setMessage(JText::sprintf($this->text_prefix . '_N_' . ($state ? 'MADE_VISIBLE' : 'HIDDEN') . '_NONE', $type), 'warning');

			return false;
		}
	}

	/**
	 * Update total products for each manufacturer
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function refreshManufacturers()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		if (!AccessHelper::allow('app.admin'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_USERS_REFRESH_MANUFACTURERS_DISALLOWED_MESSAGE'));

			return false;
		}

		ManufacturerRole::refreshProductCount();

		$this->setMessage(JText::_('COM_SELLACIOUS_USERS_REFRESH_MANUFACTURERS_SUCCESS_MESSAGE'));

		return true;
	}

	/**
	 * Update total products for each seller
	 *
	 * @return  boolean
	 *
	 * @since   2.6.2
	 */
	public function refreshSellers()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		if (!AccessHelper::allow('app.admin'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_USERS_REFRESH_SELLERS_DISALLOWED_MESSAGE'));

			return false;
		}

		SellerRole::refreshProductCount();

		$this->setMessage(JText::_('COM_SELLACIOUS_USERS_REFRESH_SELLER_SUCCESS_MESSAGE'));

		return true;
	}
	
	/**
	 * Rebuild alias for manufacturers
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public function buildMfrAliases()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		if (!AccessHelper::allow('app.admin'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_USERS_BUILD_ALIASES_MANUFACTURERS_DISALLOWED_MESSAGE'));

			return false;
		}

		$totalGenerated = ManufacturerRole::generateAliases();

		$this->setMessage(JText::plural('COM_SELLACIOUS_USERS_BUILD_ALIASES_MANUFACTURERS_SUCCESS_MESSAGE', $totalGenerated));

		return true;
	}

	/**
	 * Rebuild alias for sellers
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function buildSellerAliases()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$this->setRedirect($this->getReturnURL());

		if (!AccessHelper::allow('app.admin'))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_USERS_BUILD_ALIASES_SELLERS_DISALLOWED_MESSAGE'));

			return false;
		}

		$totalGenerated = SellerRole::generateAliases();

		$this->setMessage(JText::plural('COM_SELLACIOUS_USERS_BUILD_ALIASES_SELLERS_SUCCESS_MESSAGE', $totalGenerated));

		return true;
	}

	/**
	 * Method to delete a list of items
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	public function delete()
	{
		// Check for request forgeries
		JSession::checkToken() or die(JText::_('JINVALID_TOKEN'));

		$cid       = $this->input->get('cid', array(), 'array');
		$data      = array('delete' => false, 'deletewop' => true);
		$task      = $this->getTask();
		$skipItems = ArrayHelper::getValue($data, $task, true, 'boolean');

		if (empty($cid))
		{
			try
			{
				$this->app->enqueueMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), JLog::WARNING, 'jerror');
			}
			catch (RuntimeException $exception)
			{
				$this->app->enqueueMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');
			}
		}
		else
		{
			/** @var SellaciousModelUser $model */
			$model = $this->getModel();

			// Make sure the item ids are integers
			$cid = ArrayHelper::toInteger($cid);

			// Delete the items.
			try
			{
				$model->delete($cid, $skipItems);

				$errors      = $model->getErrors();
				$messageType = 'message';

				if ($errors)
				{
					$messageType = 'error';
					$nText       = $this->text_prefix . ($skipItems ? '_N_ITEMS_FAILED_DELETING_WOP' : '_N_ITEMS_FAILED_DELETING');
				}
				else
				{
					$nText = $this->text_prefix . ($skipItems ? '_N_ITEMS_DELETED_WOP' : '_N_ITEMS_DELETED');
				}

				$this->setMessage(JText::plural($nText, count($cid)), $messageType);
			}
			catch (Exception $e)
			{
				$this->setMessage($e->getMessage(), 'error');
			}
		}

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}
}
