<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall;

// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\Blocking\AutoBan;
use Distyman\RSFirewall\Helper\RSFHelper;
use Distyman\RSFirewall\Traits\ConfigTrait;
use Distyman\RSFirewall\Traits\LoggerTrait;
use Distyman\RSFirewall\Traits\RSFViewTrait;
use Exception;
use Joomla\CMS\Factory;
use JText;
use JUri;
use JVersion;
use RSInput;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;

/**
 * Class for providing additional security to Sellacious Backend/Backoffice using RSFirewall component
 *
 * @since   2.4.0
 */
class BackOffice
{
	use ConfigTrait, LoggerTrait, RSFViewTrait;

	/**
	 * Sellacious config object
	 *
	 * @var  Config
	 *
	 * @since   2.4.0
	 */
	protected $config = null;

	/**
	 * Prompt user to provide additional password to access Sellacious backend
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function promptLogin()
	{
		$obj = new self;

		if (!$obj->isEnabled())
		{
			return;
		}

		$useParameter = $obj->getConfigValue('sellacious_password.password_use_parameter');

		if ($useParameter)
		{
			$obj->withParameter();
		}
		else
		{
			$obj->withoutParameter();
		}
	}

	/**
	 * Allow accessing Sellacious backend using an additional password provided in the URL by the user
	 *
	 * @return   void
	 *
	 * @since   2.4.0
	 */
	protected function withParameter()
	{
		$session = Factory::getSession();

		if ($session->get('com_rsfirewall.sellacious.logged_in'))
		{
			return;
		}

		$app       = Factory::getApplication();
		$input     = RSInput::create();
		$parameter = $this->getConfigValue('sellacious_password.password_parameter');
		$password  = null;

		if (strlen($parameter))
		{
			$password = $input->get->get($parameter, null, 'none');
		}
		else
		{
			foreach ($input->get->getArray() as $var => $value)
			{
				if ($value === '')
				{
					$password = $var;

					break;
				}
			}
		}

		// If the password is not set add a permanent redirect to the site root
		if (is_null($password))
		{
			$this->getLogger()->add('medium', 'SELLACIOUS_BACKEND_LOGIN_ERROR_NOT_SET');
			$this->getLogger()->save();

			if ($this->getRSFConfigValue('enable_autoban_login'))
			{
				AutoBan::execute(JText::_('COM_RSFIREWALL_AUTOBANNED_TOO_MANY_BACKEND_PASSWORD_ATTEMPTS'));
			}

			$app->redirect(JUri::root(), 301);
		}
		// Password has been sent
		else
		{
			if (md5($password) == $this->getConfigValue('sellacious_password.password'))
			{
				$session->set('com_rsfirewall.sellacious.logged_in', 1);
			}
			else
			{
				if ($this->getRSFConfigValue('enable_autoban_login'))
				{
					AutoBan::execute(JText::_('COM_RSFIREWALL_AUTOBANNED_TOO_MANY_BACKEND_PASSWORD_ATTEMPTS'));
				}

				$this->getLogger()->add('medium', 'SELLACIOUS_BACKEND_LOGIN_ERROR');
			}

			$this->getLogger()->save();
		}

		// And the user is not logged in...
		if (!$session->get('com_rsfirewall.sellacious.logged_in'))
		{
			$app->redirect(JUri::root(), 301);
		}
	}

	/**
	 * Allow accessing Sellacious backend using additional password filled by the user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function withoutParameter()
	{
		$session = Factory::getSession();

		if ($session->get('com_rsfirewall.sellacious.logged_in'))
		{
			return;
		}

		$input = RSInput::create();

		// Password has been sent
		if ($password = $input->get('rsf_backend_password', '', 'none'))
		{
			if (md5($password) == $this->getConfigValue('sellacious_password.password'))
			{
				$session->set('com_rsfirewall.sellacious.logged_in', 1);
				$this->getLogger()->add('low', 'BACKEND_LOGIN_OK');
			}
			else
			{
				if ($this->getRSFConfigValue('enable_autoban_login'))
				{
					AutoBan::execute(JText::_('COM_RSFIREWALL_AUTOBANNED_TOO_MANY_BACKEND_PASSWORD_ATTEMPTS'));
				}

				$this->getLogger()->add('medium', 'BACKEND_LOGIN_ERROR');
			}

			$this->getLogger()->save();
		}

		// And the user is not logged in...
		if (!$session->get('com_rsfirewall.sellacious.logged_in'))
		{
			$this->showLogin();
		}
	}

	/**
	 * Show login form for entering additional password
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function showLogin()
	{
		if (!headers_sent())
		{
			header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
			header('Pragma: no-cache');
			header('Content-Type: text/html; charset=utf-8');
		}

		$options = array(
			'name'      => 'login',
			'base_path' => JPATH_SITE . '/components/com_rsfirewall'
		);

		$input               = RSInput::create();
		$view                = $this->createView($options);
		$view->jversion      = new JVersion;
		$view->password_sent = $input->get('rsf_backend_password', '', 'none');

		$view->display();

		Factory::getApplication()->close();
	}

	/**
	 * Get Sellacious Configuration value
	 *
	 * @param   string  $key      Registry path format identifier (e.g. 'user.category.default')
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   2.4.0
	 */
	protected function getConfigValue($key, $default = null)
	{
		if (!isset($this->config))
		{
			$this->config = ConfigHelper::getInstance('com_sellacious', 'security');
		}

		return $this->config->get($key, $default);
	}

	/**
	 * Check if Sellacious backend password is enabled or not
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isEnabled()
	{
		static $enabled = null;

		if (!isset($enabled))
		{
			if (!Factory::getApplication()->isClient('sellacious') || !RSFHelper::isEnabled())
			{
				return $enabled = false;
			}

			$passEnabled = $this->getConfigValue('sellacious_password.password_enabled', false);
			$pass        = $this->getConfigValue('sellacious_password.password');
			$enabled     = $passEnabled && $pass;
		}

		return $enabled;
	}
}
