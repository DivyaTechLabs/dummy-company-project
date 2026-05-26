<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigForm\Security as SecurityForm;
use Sellacious\Event\EventHelper;

/**
 * Helper for mod_login
 *
 * @package     Sellacious.Application
 * @subpackage  mod_login
 *
 * @since       1.5
 */
class ModLoginHelper
{
	/**
	 * Get login form to display on the module
	 *
	 * @param   Registry  $params  Module parameters
	 * @param   array     $data    Form data
	 *
	 * @return  Form
	 *
	 * @since   2.4.0
	 */
	public static function getForm($params = null, $data = null)
	{
		if (!$params)
		{
			$params = new Registry;
		}

		JFormHelper::addFormPath(__DIR__ . '/forms');

		$form = JForm::getInstance('mod_login.login', 'login');

		if ($params->get('usetext'))
		{
			$form->setFieldAttribute('username', 'hint', '');
			$form->setFieldAttribute('passwd', 'hint', '');
		}

		if (is_array($data) && isset($data['username']))
		{
			// If email is entered for username, then validate it
			$regexE = chr(1) . '^[a-zA-Z0-9.!#$%&’*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$' . chr(1);

			if (preg_match($regexE, $data['username']))
			{
				$form->setFieldAttribute('username', 'validate', 'email');
				$form->setFieldAttribute('username', 'validDomains', 'com_users.domains');
			}
		}

		// Check whether captcha needs to be displayed or not
		SecurityForm::processCaptchaField($form, 'backoffice_login');

		EventHelper::trigger('onPrepareForm', array('form' => &$form, 'data' => &$data));

		return $form;
	}

	/**
	 * Retrieve the url where the user should be returned after logging in
	 *
	 * @return string
	 */
	public static function getReturnURL()
	{
		// Check the session for previously entered login form data.
		$app  = JFactory::getApplication();
		$data = $app->getUserState('users.login.form.data', array());

		// Check for return URL from the request first
		if ($return = $app->input->get('return', '', 'BASE64'))
		{
			$data['return'] = base64_decode($return);

			if (!JUri::isInternal($data['return']))
			{
				$data['return'] = '';
			}
		}

		// Set the return URL if empty.
		if (empty($data['return']) || $data['return'] == 'index.php?option=com_login')
		{
			$data['return'] = 'index.php';
		}

		$app->setUserState('users.login.form.data', $data);

		return base64_encode($data['return']);
	}

	/**
	 * Get list of available two factor methods
	 *
	 * @return  array
	 */
	public static function getTwoFactorMethods()
	{
		require_once JPATH_ADMINISTRATOR . '/components/com_users/helpers/users.php';

		return UsersHelper::getTwoFactorMethods();
	}
}
