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

use RSFirewallConfig;

/**
 * Trait for holding RSFirewall configurations
 *
 * @since   2.4.0
 */
trait ConfigTrait
{
	/**
	 * Get RSFirewall Configuration instance
	 *
	 * @return  RSFirewallConfig
	 *
	 * @since   2.4.0
	 */
	protected function getRSFConfig()
	{
		static $rsfConfig = null;

		if (!isset($rsfConfig))
		{
			require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/config.php';

			$rsfConfig = RSFirewallConfig::getInstance();
		}

		return $rsfConfig;
	}

	/**
	 * Get RSFirewall Configuration value
	 *
	 * @param   string  $key      Configuration parameter name
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   2.4.0
	 */
	protected function getRSFConfigValue($key, $default = false)
	{
		return $this->getRSFConfig()->get($key, $default);
	}
}
