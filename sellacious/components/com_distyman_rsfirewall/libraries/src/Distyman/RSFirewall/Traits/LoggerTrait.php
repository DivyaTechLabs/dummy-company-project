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

use RSFirewallLogger;

/**
 * Trait for handling logging in RSFirewall
 *
 * @since   2.4.0
 */
trait LoggerTrait
{
	/**
	 * Retrieve RSFirewall logger object
	 *
	 * @return  RSFirewallLogger
	 *
	 * @since   2.4.0
	 */
	protected function getLogger()
	{
		static $logger = null;

		if (!isset($logger))
		{
			$logger = RSFirewallLogger::getInstance();
		}

		return $logger;
	}
}
