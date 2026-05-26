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
use DOMDocument;
use Exception;
use JHtml;
use JHttpFactory;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;
use JText;
use RuntimeException;

defined('_JEXEC') or die;

/**
 * Class for loading Turnstile Captcha API and render it
 *
 * @since   2.6.1
 */
class Turnstile extends AbstractCaptchaApi
{
	/**
	 * @var  Registry
	 *
	 * @since   2.6.1
	 */
	protected Registry $apiKeys;

	/**
	 * ID attribute of the captcha element
	 *
	 * @var   string
	 *
	 * @since   2.6.1
	 */
	protected string $inputId = '';

	/**
	 * Class attribute of the captcha element
	 *
	 * @var   string
	 *
	 * @since   2.6.1
	 */
	protected string $inputClass;

	/**
	 * Initialise properties
	 *
	 * @param   string|null  $id   (Optional) ID attribute of the captcha element
	 *                             If ID is not provided, then script will be loaded explicitly
	 *
	 * @since   2.6.1
	 */
	public function __construct(string $id = null)
	{
		parent::__construct();

		$this->apiKeys = new Registry;

		if ($id)
		{
			$this->inputId = $id;
		}
	}

	/**
	 * Render the Captcha
	 *
	 * @return  string  The necessary HTML to display the captcha
	 *
	 * @since   2.6.1
	 */
	public function render(): string
	{
		if (!$this->inputId)
		{
			return '';
		}

		$dom = new DOMDocument('1.0', 'UTF-8');
		$ele = $dom->createElement('div');

		$ele->setAttribute('id', $this->inputId);
		$ele->setAttribute('class', ((trim($this->inputClass) == '') ? 'ts-widget' : ($this->inputClass . ' ts-widget')));
		$ele->setAttribute('data-sitekey', $this->getApiKey('site_key'));

		$dom->appendChild($ele);

		return $dom->saveHTML($ele);
	}

	/**
	 * Initialise scripts for Turnstile Captcha
	 *
	 * @return  void
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.6.1
	 */
	public function init()
	{
		$siteKey = $this->getApiKey('site_key');

		if (!$siteKey)
		{
			throw new RuntimeException(JText::_('COM_SELLACIOUS_CAPTCHA_TURNSTILE_ERROR_NO_SITE_KEY'));
		}

		if ($this->inputId)
		{
			$doc      = Factory::getDocument();
			$uniqueFn = '_turnstileCb_' . $this->inputId;

			JHtml::_('script', 'https://challenges.cloudflare.com/turnstile/v0/api.js?onload=' . $uniqueFn, ['relative' => false], ['defer' => true]);

			$doc->addScriptDeclaration(<<<JS
			// This function is called when the Turnstile script is loaded and ready to be used.
			// The function name matches the "onload=..." parameter.
			function $uniqueFn() {
			    turnstile.render("#$this->inputId", {
			      sitekey: "$siteKey",
			      theme: "light",
			      size: "flexible"
			    });
			}
JS
			);
		}
		// If ID is not provided, then script will be loaded explicitly
		else
		{
			JHtml::_('script', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit');

			JHtml::_(
				'script',
				'sellacious/captcha/turnstile.js',
				['version' => 'auto', 'relative' => true]
			);
		}
	}

	/**
	 * Calls an HTTP POST function to verify if the Captcha response was correct
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.1
	 */
	public function checkAnswer(): bool
	{
		$secretKey = $this->getApiKey('secret_key');

		// Check for Secret Key
		if (empty($secretKey))
		{
			throw new RuntimeException(JText::_('COM_SELLACIOUS_CAPTCHA_TURNSTILE_ERROR_NO_SECRET_KEY'));
		}

		$input    = Factory::getApplication()->input;
		$response = $input->getString('cf-turnstile-response', '');

		if (!$response)
		{
			throw new RuntimeException(JText::_('COM_SELLACIOUS_CAPTCHA_TURNSTILE_ERROR_EMPTY_SOLUTION'));
		}

		return $this->getResponse($secretKey, $response);
	}

	/**
	 * Whether the Captcha API is allowed to render
	 *
	 * @return  boolean
	 *
	 * @since   2.6.1
	 */
	public function isEnabled(): bool
	{
		return Factory::getApplication()->isClient('site') && PluginHelper::isEnabled('captcha', 'turnstile');
	}

	/**
	 * @param   string  $inputClass  Class to set
	 *
	 * @return  void
	 *
	 * @since   2.6.1
	 */
	public function setInputClass(string $inputClass): void
	{
		$this->inputClass = $inputClass;
	}

	/**
	 * Get the Turnstile captcha response.
	 *
	 * @param   string  $secretKey  The private key for authentication.
	 * @param   string  $response   The response received from Turnstile.
	 *
	 * @return  boolean  True if response is good | False if response is bad.
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.6.1
	 */
	protected function getResponse(string $secretKey, string $response): bool
	{
		$url  = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
		$http = JHttpFactory::getHttp();

		$headers     = [
			CURLOPT_MAXREDIRS    => 10,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			'Content-Type'       => 'application/x-www-form-urlencoded'
		];
		$requestData = [
			'secret'   => $secretKey,
			'response' => $response
		];

		$response = $http->post($url, $requestData, $headers, 30);
		$respBody = json_decode($response->body);

		if (!$respBody->success)
		{
			throw new RuntimeException(JText::_('COM_SELLACIOUS_CAPTCHA_TURNSTILE_ERROR_VERIFICATION_FAILED'));
		}

		return true;
	}

	/**
	 * Get API key for the Captcha API
	 *
	 * @param   string  $name  Name of the API key
	 *
	 * @return  mixed
	 *
	 * @since   2.6.1
	 */
	protected function getApiKey(string $name)
	{
		if (!$this->apiKeys->count())
		{
			$this->apiKeys = new Registry;

			$this->apiKeys->set('site_key', $this->config->get('captcha.turnstile.public_key'));
			$this->apiKeys->set('secret_key', $this->config->get('captcha.turnstile.private_key'));
		}

		return $this->apiKeys->get($name);
	}
}
