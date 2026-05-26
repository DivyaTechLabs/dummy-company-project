<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Config\ConfigForm;

// No direct access
defined('_JEXEC') or die;

use Exception;
use JForm;
use JFormHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Registry\Registry;
use JTable;
use Sellacious\Config\ConfigForm;
use stdClass;

/**
 * Class for configuration form of security options
 *
 * @since   2.4.0
 */
class Security extends ConfigForm
{
	/**
	 * Captcha plugins whose keys can be configured on security form
	 *
	 * @var   string[]
	 *
	 * @since  2.4.0
	 */
	protected static $captchaTypes = ['recaptcha', 'recaptcha_invisible', 'turnstile'];

	/**
	 * Sub context will always be 'security'
	 *
	 * @param   string  $subcontext  Context within the base context
	 * @param   string  $context     Base context
	 *
	 * @since   2.4.0
	 */
	public function __construct($subcontext = 'security', $context = 'com_sellacious')
	{
		parent::__construct('security', $context);
	}

	/**
	 * Process an existing form to load fields for this config
	 *
	 * @param   JForm   $form   The form object
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function processForm($form, $data, $group = 'content')
	{
		if (!parent::processForm($form, $data, $group))
		{
			return false;
		}

		$registry = new Registry($data);
		$formPath = JPATH_SELLACIOUS . '/components/com_sellacious/models/forms/setting/security/captcha';

		JFormHelper::addFormPath($formPath);

		// Toggle indication whether captcha plugins are disabled or not
		foreach (static::$captchaTypes as $captchaType)
		{
			// TODO: Individual form XMLs for each captcha type, like Turnstile
			$form->loadFile($formPath . "/$captchaType.xml", false);

			if (PluginHelper::isEnabled('captcha', $captchaType))
			{
				$form->removeField($captchaType . '_disabled_note', 'captcha.' . $captchaType);
			}
		}

		if ($registry->get('captcha.recaptcha_invisible.display_on_all', false))
		{
			$form->setFieldAttribute('public_key', 'readonly', 'true', 'captcha.recaptcha');
			$form->setFieldAttribute('private_key', 'readonly', 'true', 'captcha.recaptcha');
			$form->setFieldAttribute('public_key', 'readonly', 'true', 'captcha.turnstile');
			$form->setFieldAttribute('private_key', 'readonly', 'true', 'captcha.turnstile');

			$form->removeField('recaptcha_on_forms', 'captcha.recaptcha');
			$form->removeField('recaptcha_invisible_on_forms', 'captcha.recaptcha_invisible');
			$form->removeField('turnstile_on_forms', 'captcha.turnstile');
		}

		return true;
	}

	/**
	 * Process data on the security config form
	 *
	 * @param   mixed  $data  The form data
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function processFormData(&$data)
	{
		if (!parent::processFormData($data))
		{
			return false;
		}

		if (is_object($data))
		{
			if (!isset($data->captcha))
			{
				$data->captcha = new stdClass;
			}

			// Autofill API keys from captcha plugins
			foreach (static::$captchaTypes as $captchaType)
			{
				$this->autoFillCaptchaKeys($data, $captchaType);
			}

			$this->autoFillTemplateConfig($data);
			$this->autoFillDomains($data);
		}

		return true;
	}

	/**
	 * Save security config form data
	 *
	 * @param   array|object  $data  Data to save for the config
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		if (!parent::save($data))
		{
			return false;
		}

		// Save user settings on core Joomla user options as well
		$registry = new Registry($data);
		$allowReg = $registry->get('users.allow_user_registration', 1);
		$domains  = $registry->get('users.domains', 1);

		$jUserConfig = JTable::getInstance('extension');
		$jUserConfig->load(['name' => 'com_users']);

		$params = new Registry($jUserConfig->get('params'));
		$params->set('allowUserRegistration', $allowReg);
		$params->set('domains', $domains);

		$jUserConfig->set('params', $params->toString());
		$jUserConfig->check();
		$jUserConfig->store();

		if ($registry->get('captcha.display_captcha'))
		{
			// Save Captcha API keys on their plugins as well
			foreach (static::$captchaTypes as $captchaType)
			{
				$this->syncCaptchaKeys($registry, $captchaType);
			}
		}

		$this->syncExtensionConfig($registry, 'com_templates');

		return true;
	}

	/**
	 * Get the captcha type enabled on a form
	 *
	 * @param   string  $formType  Type of the form for which captcha type needs to be fetched
	 *
	 * @return  false|string  Return captcha type if enabled, otherwise false
	 *
	 * @since   2.4.0
	 */
	public static function getCaptchaType($formType)
	{
		$obj = new self;

		$display      = $obj->config->get('captcha.display_captcha', false);
		$displayOnAll = $obj->config->get('captcha.recaptcha_invisible.display_on_all', false);

		if (!$display || $displayOnAll)
		{
			return false;
		}

		// Check if the form is enabled on one of the captcha types
		foreach (static::$captchaTypes as $captchaType)
		{
			if ($obj->isCaptchaEnabled($formType, $captchaType))
			{
				return $captchaType;
			}
		}

		return false;
	}

	/**
	 * Decide whether captcha needs to be shown on a sellacious form or not
	 *
	 * @param   JForm   $form      The form object
	 * @param   string  $formType  Type of the form
	 * @param   string  $name      Name of the Captcha field
	 * @param   string  $group     The optional dot-separated form group path on which to find the captcha field
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function processCaptchaField($form, $formType, $name = 'captcha', $group = null)
	{
		$captchaType = static::getCaptchaType($formType);

		if ($captchaType)
		{
			// Make sure sellacious rule for Captcha is available to use
			JFormHelper::addRulePath(JPATH_SELLACIOUS . '/components/com_sellacious/models/rules');

			$form->setFieldAttribute($name, 'plugin', $captchaType, $group);
		}
		else
		{
			$form->removeField($name, $group);
		}
	}

	/**
	 * Check if captcha is enabled on a form for a plugin
	 *
	 * @param   string  $formType  Type of the form for which captcha is enabled or disabled
	 * @param   string  $type      Type of captcha
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isCaptchaEnabled($formType, $type = 'recaptcha')
	{
		// Captcha plugin needs to be enabled
		if (!PluginHelper::isEnabled('captcha', $type))
		{
			return false;
		}

		$publicKey  = $this->config->get('captcha.' . $type . '.public_key');
		$privateKey = $this->config->get('captcha.' . $type . '.private_key');

		if (!$publicKey || !$privateKey)
		{
			return false;
		}

		return $this->config->inList($formType, 'captcha.' . $type . '.' . $type . '_on_forms');
	}

	/**
	 * Save Captcha API keys on their plugins as well
	 *
	 * @param   Registry  $registry  Data sent through the form
	 * @param   string    $type      Type of captcha plugin
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function syncCaptchaKeys($registry, $type)
	{
		$publicKey  = $registry->get('captcha.' . $type . '.public_key');
		$privateKey = $registry->get('captcha.' . $type . '.private_key');
		$plugin     = JTable::getInstance('Extension');

		$plugin->load(['type' => 'plugin', 'folder' => 'captcha', 'element' => $type]);

		if ($plugin->get('extension_id'))
		{
			$params = new Registry($plugin->get('params'));

			$params->set('public_key', $publicKey);
			$params->set('private_key', $privateKey);

			if ($type == 'recaptcha')
			{
				$params->set('version', '2.0');
			}

			$plugin->bind(['params' => $params->toArray()]);
			$plugin->check();
			$plugin->store();
		}
	}

	/**
	 * Autofill captcha keys on the form
	 *
	 * @param   stdClass  $data  Form data that needs to be manipulated
	 * @param   string    $type  Type of Captcha plugin
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function autoFillCaptchaKeys($data, $type)
	{
		$plgRecaptcha = PluginHelper::getPlugin('captcha', $type);

		if ($plgRecaptcha)
		{
			if (!isset($data->captcha->$type))
			{
				$data->captcha->$type = new stdClass;
			}

			$params = new Registry($plgRecaptcha->params);

			$data->captcha->$type->public_key  = $params->get('public_key');
			$data->captcha->$type->private_key = $params->get('private_key');
		}
	}

	/**
	 * Auto-fill email domains setting from user configuration
	 *
	 * @param   stdClass  $data  Form data
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function autoFillDomains($data)
	{
		if (!isset($data->users))
		{
			$data->users = new stdClass;
		}

		$data->users->domains = ComponentHelper::getParams('com_users')->get('domains');
	}

	/**
	 * Autofill template config from templates component
	 *
	 * @param   stdClass  $data  Form data
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function autoFillTemplateConfig($data)
	{
		$params = ComponentHelper::getParams('com_templates');

		if (!isset($data->com_templates))
		{
			$data->com_templates = new stdClass;
		}

		$data->com_templates->template_positions_display = $params->get('template_positions_display');
	}

	/**
	 * Save settings on core Joomla extension config as well
	 *
	 * @param   Registry  $registry   Form submitted data object
	 * @param   string    $extension  Name of the extension for which config needs to be synchronised
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function syncExtensionConfig(Registry $registry, $extension)
	{
		$toSave = $registry->extract($extension);

		$extensionCfg = JTable::getInstance('extension');
		$extensionCfg->load(['name' => $extension]);

		$params = new Registry($extensionCfg->get('params'));
		$params->merge($toSave);

		$extensionCfg->set('params', $params->toString());
		$extensionCfg->check();
		$extensionCfg->store();
	}
}
