<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\CMS\Joomla\JoomlaConfiguration;
use Sellacious\Config\ConfigHelper;

/**
 * Sellacious configuration helper.
 *
 * @since  1.0.0
 *
 * @deprecated   Use Sellacious\Config\ConfigHelper instead
 */
class SellaciousHelperConfig extends SellaciousHelperBase
{
	/**
	 * Load single parameter value from configuration
	 *
	 * @param   string  $name        Name of the parameter to load
	 * @param   mixed   $default     Default value if not found
	 * @param   string  $context     Name of the extension
	 * @param   string  $subcontext  The additional subcontext identifier
	 *
	 * @return  mixed
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use Sellacious\Config\Config instead
	 */
	public function get($name, $default = null, $context = 'com_sellacious', $subcontext = 'core')
	{
		try
		{
			$config = ConfigHelper::getInstance($context, $subcontext);

			return $config->get($name, $default);
		}
		catch (Exception $e)
		{
			return $default;
		}
	}

	/**
	 * Load single parameter value from configuration
	 *
	 * @param   string  $value       Value to lookup
	 * @param   string  $name        Name of the parameter to load
	 * @param   mixed   $default     Default value if not found
	 * @param   string  $context     Name of the extension
	 * @param   string  $subcontext  The additional subcontext identifier
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   Use Sellacious\Config\Config instead
	 */
	public function inList($value, $name, $default = null, $context = 'com_sellacious', $subcontext = 'core')
	{
		try
		{
			$config = ConfigHelper::getInstance($context, $subcontext);

			return $config->inList($value, $name, $default);
		}
		catch (Exception $e)
		{
			return $default;
		}
	}

	/**
	 * Method to save extension configuration for sellacious and other relevant extensions *keeping any existing* intact
	 *
	 * @param   string  $name        Name of the parameter to modify
	 * @param   mixed   $value       Value to be set for the parameter
	 * @param   string  $context     The extension element name
	 * @param   string  $subcontext  The additional subcontext identifier
	 *
	 * @return  bool  Success status
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use Sellacious\Config\Config instead
	 */
	public function set($name, $value = null, $context = 'com_sellacious', $subcontext = 'core')
	{
		$config = ConfigHelper::getInstance($context, $subcontext);

		$config->set($name, $value);

		return $config->store();
	}

	/**
	 * Method to save extension configuration for sellacious and other relevant extensions
	 *
	 * @param   array   $params      The new configuration values
	 * @param   string  $context     The extension element name
	 * @param   string  $subcontext  The additional subcontext identifier
	 *
	 * @return  bool  Success status
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use Sellacious\Config\Config instead
	 */
	public function save($params, $context, $subcontext = 'core')
	{
		$config = ConfigHelper::getInstance($context, $subcontext);

		$config->clear();
		$config->bind($params);

		return $config->store();
	}

	/**
	 * Method to load configuration for given configuration key
	 *
	 * @param   string  $context     The named key of the configuration
	 * @param   string  $subcontext  The additional subcontext identifier
	 *
	 * @return  Registry
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use Sellacious\Config\Config instead
	 */
	public function getParams($context = 'com_sellacious', $subcontext = 'core')
	{
		try
		{
			$config = ConfigHelper::getInstance($context, $subcontext);

			return $config->getParams();
		}
		catch (Exception $e)
		{
			// Todo: Remove B/C and handle this exception
			return new Registry;
		}
	}

	/**
	 * Method to save to Joomla configuration
	 *
	 * @param   array  $config  Array of configuration parameters
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 *
	 * @deprecated   Use {@var JoomlaConfiguration} directly
	 */
	public function saveJConfig($config)
	{
		$cfg = new JoomlaConfiguration;

		$cfg->bind($config)->save();

		return true;
	}

	/**
	 * Method to get email parameters (Header, Footer)
	 *
	 * @return   Registry
	 *
	 * @since    1.7.0
	 */
	public function getEmailParams()
	{
		$cfg    = JFactory::getConfig();
		$config = ConfigHelper::getInstance('com_sellacious', 'emailtemplate_options');

		$root   = JUri::root();
		$header = $config->get('header', '');
		$footer = $config->get('footer', '');

		$replacements = array(
			'SITENAME' => $cfg->get('sitename'),
			'SITE_URL' => rtrim($root, '/'),
		);

		foreach ($replacements as $code => $replacement)
		{
			$header = str_ireplace('%' . $code . '%', $replacement, $header);
			$footer = str_ireplace('%' . $code . '%', $replacement, $footer);
		}

		$registry = $config->getParams();

		$registry->set('header', $header);
		$registry->set('footer', $footer);

		return $registry;
	}

	/**
	 * Method to load favicon for sellacious back office only for Premium
	 *
	 * @return  string
	 *
	 * @since   1.6.0
	 */
	public function getFaviconPremium()
	{
		$fk = array(
			'list.select' => 'a.path',
			'table_name'  => 'config',
			'context'     => 'backoffice_favicon',
			'record_id'   => 1,
			'state'       => 1,
		);

		return $this->helper->media->loadResult($fk);

	}

	/**
	 * Method to get visible form fields on basis of enabled login methods
	 *
	 * @return  JObject
	 *
	 * @since   2.4.0
	 */
	public function getVisibleFields()
	{
		$visible      = new JObject;
		$loginMethods = $this->get('login_methods', []);

		if (count($loginMethods) == 1 && empty($loginMethods[0]))
		{
			$visible->set('email', 1);
			$visible->set('password', 1);
		}
		else
		{
			if (in_array('email-pw', $loginMethods) || in_array('email-otp', $loginMethods))
			{
				$visible->set('email', 1);
			}

			if (in_array('mobile-pw', $loginMethods) || in_array('mobile-otp', $loginMethods))
			{
				$visible->set('profile.mobile', 1);
			}

			if (in_array('email-pw', $loginMethods) || in_array('mobile-pw', $loginMethods))
			{
				$visible->set('password', 1);
			}
		}

		return $visible;
	}
}
