<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/**
 * User controller class.
 *
 * @since  1.0
 */
class SellaciousControllerUser extends SellaciousControllerBase
{
	/**
	 * @var	 string  The prefix to use with controller messages.
	 *
	 * @since  1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_USER';

	/**
	 * Check email to match registered user exists
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function checkEmailAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$form  = $this->helper->cart->getLoginForm(false);
			$email = $this->input->post->getString('email');
			$regex = chr(1) . '^[a-zA-Z0-9.!#$%&’*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$' . chr(1);

			if ($email == '' || !preg_match($regex, $email))
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_INVALID_EMAIL'),
					'data'    => null,
					'status'  => 1001,
				);
			}
			else
			{
				$data = $this->input->post->getArray();

				if ($form->getFieldset() && !$form->validate($data))
				{
					$errors = $form->getErrors();

					// Show first error only
					throw new Exception($errors[0]->getMessage(), 1006);
				}

				$db    = JFactory::getDbo();
				$query = $db->getQuery(true);
				$query->select('id, username, name, email, block, activation')->from('#__users')->where('email = ' . $db->q($email));

				$db->setQuery($query);
				$user = $db->loadObject();

				if (empty($user->id))
				{
					$securityCfg     = ConfigHelper::getInstance('com_sellacious', 'security');
					$config          = ConfigHelper::getInstance('com_sellacious');
					$allowReg        = $securityCfg->get('users.allow_user_registration', 1);
					$noGuestCheckout = $config->get('disable_guest_checkout', 0);

					if ($allowReg)
					{
						$lang = $noGuestCheckout ? '_EMAIL_NO_MATCH_DISABLED_GUEST' : '_EMAIL_NO_MATCH';
					}
					else
					{
						$lang = $noGuestCheckout ? '_EMAIL_NO_MATCH_DISABLED_REGISTRATION_GUEST' : '_EMAIL_NO_MATCH_DISABLED_REGISTRATION';
					}

					$data = array(
						'message' => JText::_($this->text_prefix . $lang),
						'data'    => $user,
						'status'  => 1002,
					);
				}
				elseif (!$user->block)
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_EMAIL_MATCH'),
						'data'    => $user,
						'status'  => 1003,
					);
				}
				elseif ($user->activation)
				{
					$uParams    = JComponentHelper::getParams('com_users');
					$activation = $uParams->get('useractivation');

					$data = array(
						'message' => JText::_($this->text_prefix . '_USER_NOT_ACTIVATED_' . ($activation == 1 ? 'SELF' : 'ADMIN')),
						'data'    => $user,
						'status'  => 1004,
					);
				}
				else
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_USER_BLOCKED'),
						'data'    => $user,
						'status'  => 1005,
					);
				}
			}
		}
		catch (Exception $e)
		{
			$data  = array(
				'message' => $e->getMessage(),
				'data'    => $this->input->post->getArray(),
				'status'  => $e->getCode() ?: 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Create a new user account with the given email
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function registerAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$form  = $this->helper->cart->getRegisterForm();
			$email = $this->input->post->getString('email');
			$regex = chr(1) . '^[a-zA-Z0-9.!#$%&’*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$' . chr(1);

			// If the current user is not guest, we must not logout.
			// Return warning so that the calling page may act appropriately.
			$user = JFactory::getUser();

			if (!$user->guest)
			{
				$data = array(
					'message' => JText::sprintf($this->text_prefix . '_ALREADY_LOGGED_IN', $user->email),
					'data'    => array(
						'id'       => $user->id,
						'name'     => $user->name,
						'username' => $user->username,
						'email'    => $user->email,
					),
					'status'  => 1011,
				);
			}
			elseif ($email == '' || !preg_match($regex, $email))
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_INVALID_EMAIL'),
					'data'    => array(
						'email'  => $email,
					),
					'status'  => 1001,
				);
			}
			else
			{
				$data = $this->input->post->getArray();

				if ($form->getFieldset() && !$form->validate($data))
				{
					$errors = $form->getErrors();

					// Show first error only
					throw new Exception($errors[0]->getMessage());
				}

				$info  = new Joomla\Registry\Registry;
				$info->set('name', $email);
				$info->set('username', $email);
				$info->set('email', $email);

				$uParams = JComponentHelper::getParams('com_users');

				$config = ConfigHelper::getInstance('com_sellacious');
				$rAio   = $config->get('require_activation_cart_aio');
				$rAct   = $uParams->get('useractivation');
				$auto   = $rAio == 0 || $rAct == 0;

				$user  = $this->helper->user->autoRegister($info, $auto);

				if (empty($user->id))
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_REGISTRATION_FAILED'),
						'data'    => array(
							'email' => $email,
						),
						'status'  => 1021,
					);
				}
				else
				{
					// Auto create client record
					$this->helper->client->create($user->id);
					$this->helper->profile->create($user->id);

					if ($auto)
					{
						$credentials = array('username' => $user->username, 'password' => $user->get('password_plain'));
						$login       = $this->app->login($credentials, array('silent' => true));

						$user2 = JFactory::getUser();

						if ($login === true && $user2->id > 0)
						{
							$data = array(
								'message' => JText::_($this->text_prefix . '_REGISTRATION_AUTO_LOGIN_SUCCESS'),
								'data'    => array(
									'id'       => $user2->id,
									'name'     => $user2->name,
									'username' => $user2->username,
									'email'    => $user2->email,
									'token'    => JSession::getFormToken(),
								),
								'status'  => 1023,
							);
						}
						else
						{
							$data = array(
								'message' => JText::sprintf($this->text_prefix . '_REGISTRATION_AUTO_LOGIN_FAILED', $user->get('password_plain')),
								'data'    => array(
									'email'  => $user->get('email'),
									'passwd' => $user->get('password_plain'),
								),
								'status'  => 1022,
							);
						}
					}
					else
					{
						$data = array(
							'message' => JText::_($this->text_prefix . '_REGISTRATION_AUTO_LOGIN_DISABLED'),
							'data'    => array(
								'id'       => $user->id,
								'name'     => $user->name,
								'username' => $user->username,
								'email'    => $user->email,
							),
							'status'  => 1022,
						);
					}
				}
			}
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Login to the site using given credentials
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function loginAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$form     = $this->helper->cart->getLoginForm();
			$email    = $this->input->post->getString('email');
			$password = $this->input->post->getString('passwd');
			$regex    = chr(1) . '^[a-zA-Z0-9.!#$%&’*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$' . chr(1);

			// If the current user is not guest, we must not logout.
			// Return warning so that the calling page may act appropriately.
			$user = JFactory::getUser();

			if (!$user->guest)
			{
				$data = array(
					'message' => JText::sprintf($this->text_prefix . '_ALREADY_LOGGED_IN', $user->email),
					'data'    => array(
						'id'       => $user->id,
						'name'     => $user->name,
						'username' => $user->username,
						'email'    => $user->email,
						'token'    => JSession::getFormToken(),
					),
					'status'  => 1011,
				);
			}
			elseif ($email == '' || $password == '' || !preg_match($regex, $email))
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_INVALID_EMAIL_OR_PASSWORD'),
					'data'    => array(
						'email'  => $email,
						'passwd' => $password,
					),
					'status'  => 1012,
				);
			}
			else
			{
				$data = $this->input->post->getArray();

				if ($form->getFieldset() && !$form->validate($data))
				{
					$errors = $form->getErrors();

					// Show first error only
					throw new Exception($errors[0]->getMessage());
				}

				$db    = JFactory::getDbo();
				$query = $db->getQuery(true);
				$query->select('id, username, email')->from('#__users')->where('email = ' . $db->q($email));

				$db->setQuery($query);
				$user = $db->loadObject();

				if (empty($user->username))
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_INVALID_EMAIL'),
						'data'    => array(
							'email' => $email,
						),
						'status'  => 1001,
					);
				}
				else
				{
					$credentials = array('username' => $user->username, 'password' => $password);
					$login       = $this->app->login($credentials);
					$user        = JFactory::getUser();

					if ($login === true && $user->id > 0)
					{
						$data = array(
							'message' => JText::_($this->text_prefix . '_LOGIN_SUCCESS'),
							'data'    => array(
								'id'       => $user->id,
								'name'     => $user->name,
								'username' => $user->username,
								'email'    => $user->email,
								'token'    => JSession::getFormToken(),
							),
							'status'  => 1014,
						);
					}
					else
					{
						$pieces   = $this->app->getMessageQueue();
						$messages = implode('<br/>', ArrayHelper::getColumn($pieces, 'message'));

						$data = array(
							'message' => JText::sprintf($this->text_prefix . '_LOGIN_FAILED', $messages),
							'data'    => array(
								'email'  => $email,
								'passwd' => $password,
							),
							'status'  => 1013,
						);
					}
				}
			}
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Logout the current user
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function logoutAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			// If the current user is a guest, we can not logout.
			$user = JFactory::getUser();

			if ($user->guest)
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_NOT_LOGGED_IN'),
					'data'    => null,
					'status'  => 1,
				);
			}
			else
			{
				$logout = $this->app->logout();

				if ($logout === true)
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_LOGOUT_SUCCESS'),
						'data'    => array(
							'token' => JSession::getFormToken(),
						),
						'status'  => 1,
					);
				}
				else
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_LOGOUT_FAILED'),
						'data'    => null,
						'status'  => 0,
					);
				}
			}
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Return list of addresses of current user
	 *
	 * @return void
	 *
	 * @since   1.2.0
	 */
	public function getAddressesHtmlAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$user = JFactory::getUser();

			if ($user->guest)
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_NOT_LOGGED_IN'),
					'data'    => null,
					'status'  => 1031,
				);
			}
			else
			{
				$options   = array('debug' => 0);
				$addresses = $this->helper->user->getAddresses($user->id, 1);

				foreach ($addresses as $address)
				{
					$address->bill_to = $this->helper->location->isAddressAllowed($address, 'BT');
					$address->ship_to = $this->helper->location->isAddressAllowed($address, 'ST');
					$address->show_bt = false;
					$address->show_st = false;
				}

				$html   = JLayoutHelper::render('com_sellacious.user.addresses', $addresses, '', $options);
				$modals = JLayoutHelper::render('com_sellacious.user.modals', $addresses, '', $options);
				$data   = array(
					'message' => '',
					'data'    => array(preg_replace('/\s+/', ' ', $html), preg_replace('/\s+/', ' ', $modals)),
					'status'  => 1032,
				);
			}
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Saves a new address for the current user
	 *
	 * @return void
	 *
	 * @since   1.2.0
	 */
	public function saveAddressAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$user = JFactory::getUser();

			if ($user->guest)
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_NOT_LOGGED_IN'),
					'data'    => null,
					'status'  => 1031,
				);
			}
			else
			{
				$address = $this->input->post->get('address', array(), 'array');
				$options = array('control' => 'jform', 'name' => 'com_sellacious.address.form');
				$form    = $this->helper->user->getAddressForm($options, $address);

				if (!$form->validate($address))
				{
					$errors = $form->getErrors();

					foreach ($errors as $ei => $e)
					{
						if ($e instanceof Exception)
						{
							$errors[$ei] = $e->getMessage();
						}
					}

					if (count($errors))
					{
						throw new Exception(implode("\n", $errors));
					}
				}

				$data = $this->helper->user->saveAddress($address);

				if ($address)
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_ADDRESS_SAVE_SUCCESS'),
						'data'    => $data,
						'status'  => 1035,
					);
				}
				else
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_ADDRESS_SAVE_FAILED'),
						'data'    => $data,
						'status'  => 0,
					);
				}
			}
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Remove an address as specified for current user
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function removeAddressAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$user = JFactory::getUser();

			if ($user->guest)
			{
				$data = array(
					'message' => JText::_($this->text_prefix . '_NOT_LOGGED_IN'),
					'data'    => null,
					'status'  => 1031,
				);
			}
			else
			{
				$cid = $this->input->post->get('id');
				$del = $this->helper->user->removeAddress($cid, $user->id);

				if ($del)
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_ADDRESS_REMOVE_SUCCESS'),
						'data'    => $cid,
						'status'  => 1033,
					);
				}
				else
				{
					$data = array(
						'message' => JText::_($this->text_prefix . '_ADDRESS_REMOVE_FAILED'),
						'data'    => $cid,
						'status'  => 0,
					);
				}
			}
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		jexit();
	}

	/**
	 * Return to referrer url
	 *
	 * @return  string  URL to redirect
	 *
	 * @since   1.2.0
	 */
	protected function getReturnURL()
	{
		$referrer = $this->input->server->getString('HTTP_REFERER');

		if (!JUri::isInternal($referrer))
		{
			$referrer = JRoute::_('index.php?option=com_sellacious&view=products', false);
		}

		return $referrer;
	}

	/**
	 * Get redirect url taking care of all modifiers
	 *
	 * @return  string
	 *
	 * @since   1.2.0
	 */
	protected function getRedirectURL()
	{
		$return = $this->input->get('return', null, 'base64');

		if ($return)
		{
			$return = base64_decode($return);

			// Should we check for isInternal here?
			return $return;
		}

		$tmpl   = $this->input->get('tmpl', null);
		$layout = $this->input->get('layout', null);

		$tmpl   = !empty($tmpl) ? '&tmpl=' . $tmpl : '';
		$layout = !empty($layout) ? '&layout=' . $layout : '';

		return JRoute::_('index.php?option=com_sellacious&view=user' . $tmpl . $layout, false);
	}

	/**
	 * Check registration/profile fields value if it is already exists
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function validateUnique()
	{
		try
		{
			$isUserExists = false;
			$message      = '';
			$me           = JFactory::getUser();

			if (!$this->checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			$field       = $this->input->post->getString('field');
			$value       = $this->input->post->getString('value');
			$typeOfCheck = $this->input->post->getString('type_of_check', 'exists');
			$loginLink   = $this->input->post->getString('show_login_link', 'true') === 'true';
			$msgSuffix   = $typeOfCheck === 'not_exists' ? '_NOT_EXISTS' : '_EXISTS';

			if ($field === 'email' || $field === 'username')
			{
				$isUserExists = $this->validateUniqueUser($field, $value);
				$invalid      = $typeOfCheck === 'not_exists' ? !$isUserExists : $isUserExists;

				if ($invalid)
				{
					if ($me->id !== 0)
					{
						$message = JTEXT::_('COM_SELLACIOUS_USER_PROFILE_' . strtoupper($field) . $msgSuffix);
					}
					elseif ($field === 'email')
					{
						$link    = $loginLink ? JRoute::_('index.php?option=com_users&view=login', false) : '';
						$message = sprintf(JTEXT::_('COM_SELLACIOUS_REGISTRATION_' . strtoupper($field) . $msgSuffix), $link);
					}
					else
					{
						$message = JTEXT::_('COM_SELLACIOUS_REGISTRATION_' . strtoupper($field) . $msgSuffix);
					}
				}
			}
			elseif ($field === 'mobile')
			{
				$isUserExists = $this->validateUniqueProfile($field, $value);

				if ($isUserExists)
				{
					$message = JTEXT::_('COM_SELLACIOUS_USER_PROFILE_' . strtoupper($field) . $msgSuffix);
				}
			}
			else
			{
				throw new Exception(JText::_('COM_SELLACIOUS_VALIDATE_UNIQUE_INVALID_COLUMN'));
			}
		}
		catch (Exception $e)
		{
			$message = $e->getMessage();
		}

		echo new JResponseJson($typeOfCheck === 'not_exists' ? !$isUserExists : $isUserExists, $message);

		jexit();
	}

	/**
	 * Check registration/profile fields value if it is already exists from user table
	 *
	 * @param   string  $field  The Column to compare in table.
	 * @param   string  $value  The Column Value to compare in table.
	 *
	 * @return  boolean  returns true if field value exist in table.
	 *
	 * @since   2.4.0
	 */
	protected function validateUniqueUser($field, $value)
	{
		$me    = JFactory::getUser();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select(array('id', $field))->from('#__users')->where($field . ' = ' . $db->q($value));

		if ($me->id !== 0)
		{
			$query->where('id != ' . (int) $me->id);
		}

		$user = $db->setQuery($query)->loadObject();

		return $user !== null;
	}

	/**
	 * Check registration/profile fields value if it is already exists from user_profile table
	 *
	 * @param   string  $field  The Column to compare in table.
	 * @param   string  $value  The Column Value to compare in table.
	 *
	 * @return  boolean  returns true if field value exist in table.
	 *
	 * @since   2.4.0
	 */
	protected function validateUniqueProfile($field, $value)
	{
		$me    = JFactory::getUser();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select(array('id', $field))->from('#__sellacious_profiles')->where($field . ' = ' . $db->q($value));

		if ($me->id !== 0)
		{
			$query->where('user_id != ' . (int) $me->id);
		}

		$user = $db->setQuery($query)->loadObject();

		return $user !== null;
	}
}
