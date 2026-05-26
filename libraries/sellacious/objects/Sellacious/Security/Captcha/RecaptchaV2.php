<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Security\Captcha;

// No direct access
defined('_JEXEC') or die;

use JHtml;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;

/**
 * Class for loading ReCaptcha v2 API and render it
 *
 * @since   2.4.2
 */
class RecaptchaV2 extends AbstractCaptchaApi
{
	/**
	 * Render the Captcha
	 *
	 * @return  string  The necessary HTML to display the captcha
	 *
	 * @since   2.4.2
	 */
	public function render()
	{
		// Nothing to do here for now
		return '';
	}

	/**
	 * Initialise scripts for ReCaptcha v2
	 *
	 * @return  void
	 *
	 * @since   2.4.2
	 */
	public function init()
	{
		$api       = $this->getApiContext();
		$publicKey = $api->get('public_key');

		if (!$publicKey)
		{
			return;
		}

		// Load callback first for browser compatibility
		JHtml::_(
			'script',
			'sellacious/captcha/recaptcha_v2.js',
			['version' => 'auto', 'relative' => true]
		);

		$lang = Factory::getLanguage()->getTag();
		$file = 'https://www.google.com/recaptcha/api.js?render=explicit&hl=' . $lang;

		JHtml::_('script', $file);
	}

	/**
	 * Whether the Captcha API is allowed to render
	 *
	 * @return  boolean
	 *
	 * @since   2.4.2
	 */
	public function isEnabled()
	{
		return Factory::getApplication()->isClient('site') && PluginHelper::isEnabled('captcha', 'recaptcha');
	}

	/**
	 * Get API keys for the Captcha API
	 *
	 * @return  Registry
	 *
	 * @since   2.4.2
	 */
	protected function getApiContext()
	{
		static $api = null;

		if (!isset($api))
		{
			$api = new Registry;

			$api->set('public_key', $this->config->get('captcha.recaptcha.public_key'));
			$api->set('private_key', $this->config->get('captcha.recaptcha.private_key'));
		}

		return $api;
	}
}
