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

use Exception;
use JHtml;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;

// No direct access
defined('_JEXEC') or die;

/**
 * Class for loading ReCaptcha v2 (Invisible) API and render it
 *
 * @since   2.4.0
 */
class RecaptchaInvisible extends AbstractCaptchaApi
{
	/**
	 * Force render ReCaptcha v3 (invisible) on a page, if applicable
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function render()
	{
		$app = Factory::getApplication();

		if (!$this->isEnabled())
		{
			return '';
		}

		$api        = $this->getApiContext();
		$publicKey  = $api->get('public_key');
		$privateKey = $api->get('private_key');

		if (!$publicKey || !$privateKey)
		{
			return '';
		}

		// Load Google reCAPTCHA api js
		JHtml::_('jquery.framework');
		JHtml::_('script', 'https://www.google.com/recaptcha/api.js?render=' . $publicKey);

		$doc    = Factory::getDocument();
		$menu   = $app->getMenu()->getActive();
		$action = $menu ? $menu->get('alias') : 'default';

		// Programmatically invoke the challenge
		$script = <<<JS
		jQuery(function ($) {
		    $(document).ready(function (){
                if (grecaptcha !== undefined) {
	                grecaptcha.ready(function() {
				      grecaptcha.execute('{$publicKey}', {action: '{$action}'});
	                });
                }
            });
        });
JS;
		$doc->addScriptDeclaration($script);

		// No HTML needed as the captcha is rendered using JS
		return '';
	}

	/**
	 * Initialise scripts for invisible ReCaptcha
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
			'sellacious/captcha/recaptcha_invisible.js',
			['version' => 'auto', 'relative' => true],
			['async' => 'async', 'defer' => 'defer']
		);

		// Load Google reCAPTCHA api js
		$lang = Factory::getLanguage()->getTag();
		$file = 'https://www.google.com/recaptcha/api.js?render=explicit&hl=' . $lang;

		JHtml::_('script', $file, [], ['async' => 'async', 'defer' => 'defer']);
	}

	/**
	 * Whether the Captcha API is allowed to render
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isEnabled()
	{
		static $enabled = null;

		if (!isset($enabled))
		{
			$app = Factory::getApplication();

			// Recaptcha v3 plugin needs to be enabled
			if (!$app->isClient('site') || !PluginHelper::isEnabled('captcha', 'recaptcha_invisible'))
			{
				return $enabled = false;
			}

			// If "Display on all" is enabled, v3 will be force rendered and executed automatically without any form
			$display      = $this->config->get('captcha.display_captcha', false);
			$displayOnAll = $this->config->get('captcha.recaptcha_invisible.display_on_all', false);

			if (!$display || !$displayOnAll)
			{
				return $enabled = false;
			}

			$enabled = true;
		}

		return $enabled;
	}

	/**
	 * Get API keys for the Captcha API
	 *
	 * @return  Registry
	 *
	 * @since   2.4.0
	 */
	protected function getApiContext()
	{
		static $api = null;

		if (!isset($api))
		{
			$api = new Registry;

			$api->set('public_key', $this->config->get('captcha.recaptcha_invisible.public_key'));
			$api->set('private_key', $this->config->get('captcha.recaptcha_invisible.private_key'));
		}

		return $api;
	}
}
