<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall\Traits;

// No direct access
defined('_JEXEC') or die;

use RSFirewallGeoIP;
use RSFirewallIP;
use RSInput;

/**
 * Trait for handling current user information (like IP address) in RSFirewall
 *
 * @since   2.4.0
 */
trait UserTrait
{
	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $agent = null;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $ip = null;

	/**
	 * @var   RSFirewallGeoIP
	 *
	 * @since   2.4.0
	 */
	protected $geoIP = null;

	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $referer;

	/**
	 * Get HTTP Referer
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getReferer()
	{
		static::init();

		return $this->referer;
	}

	/**
	 * Retrieve User IP
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getIP()
	{
		static::init();

		return $this->ip;
	}

	/**
	 * Get GeoIP instance
	 *
	 * @return  RSFirewallGeoIP
	 *
	 * @since   2.4.0
	 */
	protected function getGeoIP()
	{
		static::init();

		return $this->geoIP;
	}

	/**
	 * Get country code of current user
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getCountryCode()
	{
		$geoIP = static::getGeoIP();

		return $geoIP->getCountryCode(static::getIP());
	}

	/**
	 * Get current User Agent
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getAgent()
	{
		static::init();

		return $this->agent;
	}

	/**
	 * Initialise all properties
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function init()
	{
		static $loaded = false;

		if (!$loaded)
		{
			$input         = RSInput::create();
			$this->ip      = RSFirewallIP::get();
			$this->geoIP   = RSFirewallGeoIP::getInstance();
			$this->agent   = $input->server->get('HTTP_USER_AGENT', '', 'none');
			$this->referer = $input->server->get('HTTP_REFERER', '', 'none');

			$loaded = true;
		}
	}
}
