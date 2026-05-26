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

use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;

/**
 * Class for loading Captcha API and render it
 *
 * @since   2.4.0
 */
abstract class AbstractCaptchaApi
{
	/**
	 * Sellacious configuration object loading all options
	 *
	 * @var   Config
	 *
	 * @since  2.4.0
	 */
	protected $config;

	/**
	 * Initialise properties
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		$this->config = ConfigHelper::getInstance('com_sellacious', 'security');
	}

	/**
	 * Render the Captcha
	 *
	 * @return  string  The necessary HTML to display the captcha
	 *
	 * @since   2.4.0
	 */
	abstract public function render();

	/**
	 * Whether the Captcha API is allowed to render
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	abstract public function isEnabled();

	/**
	 * Get API keys for the Captcha API
	 *
	 * @return  object
	 *
	 * @since   2.4.0
	 */
	protected function getApiContext()
	{
		return null;
	}
}
