<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_login
 *
 * @copyright   Copyright (C) 2005 - 2014 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Login Controller
 *
 * @package     Joomla.Administrator
 * @subpackage  com_login
 * @since       1.5
 */
class LoginController extends JControllerLegacy
{
	/**
	 * Typical view method for MVC based architecture
	 *
	 * This function is provide as a default implementation, in most cases
	 * you will need to override it in your own controllers.
	 *
	 * @param   boolean  $cacheable  If true, the view output will be cached
	 * @param   array    $urlparams  An array of safe url parameters and their variable types, for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return  JController		This object to support chaining.
	 * @since   1.5
	 */
	public function display($cacheable = false, $urlparams = null)
	{
		// Special treatment is required for this component, as this view may be called
		// after a session timeout. We must reset the view and layout prior to display
		// otherwise an error will occur.

		$this->input->set('view', 'login');
		$this->input->set('layout', 'default');

		parent::display($cacheable, $urlparams);
	}

	/**
	 * Method to log in a user.
	 *
	 * @return  bool
	 */
	public function login()
	{
		// Check for request forgeries.
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		jimport('sellacious.loader');

		if (!class_exists('SellaciousHelper'))
		{
			$this->setMessage(JText::_('COM_LOGIN_SELLACIOUS_LIBRARY_MISSING'), 'error');

			return false;
		}

		require_once JPATH_SELLACIOUS . '/modules/mod_login/helper.php';

		$lang        = JFactory::getLanguage();
		$app         = JFactory::getApplication();
		$model       = $this->getModel('Login');
		$data        = $app->input->post->getArray();
		$credentials = $model->getState('credentials');
		$return      = $model->getState('return');

		$lang->load('mod_login', JPATH_SELLACIOUS);

		// Verify login form
		$form = ModLoginHelper::getForm(null, $credentials);
		$data = array_merge($data, $credentials);

		if ($form->getFieldset() && !$form->validate($data))
		{
			$errors = $form->getErrors();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof \Exception)
				{
					$app->enqueueMessage($errors[$i]->getMessage(), 'warning');
				}
				else
				{
					$app->enqueueMessage($errors[$i], 'warning');
				}

				// Redirect back to the edit screen.
				$this->setRedirect(JRoute::_($return, false));

				return false;
			}
		}

		$result = $app->login($credentials);

		if (!$result instanceof Exception)
		{
			$app->redirect($return);
		}

		parent::display();

		return true;
	}

	/**
	 * Method to log out a user.
	 *
	 * @return  void
	 */
	public function logout()
	{
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		$app    = JFactory::getApplication();
		$userid = $this->input->getInt('uid', null);
		$result = $app->logout($userid, array('clientid' => 2));

		if (!$result instanceof Exception)
		{
			$model 	= $this->getModel('login');
			$return = $model->getState('return');

			$app->redirect($return);
		}

		parent::display();
	}
}
