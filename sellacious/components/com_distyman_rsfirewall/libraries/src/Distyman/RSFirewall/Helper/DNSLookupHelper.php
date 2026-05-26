<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall\Helper;

// No direct access
defined('_JEXEC') or die;

use Net_DNS2_Exception;
use Net_DNS2_Resolver;

/**
 * Helper for DNS Lookup methods using RSFirewall component
 *
 * @since   2.4.0
 */
class DNSLookupHelper
{
	/**
	 * Reverse DNS Lookup
	 *
	 * @param   string  $ip  The IP Address
	 *
	 * @return  string
	 *
	 * @throws  Net_DNS2_Exception
	 *
	 * @ref     \plgSystemRsfirewall::getHostByAddr
	 *
	 * @since   2.4.0
	 */
	public static function getHostByAddress($ip)
	{
		require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/Net/DNS2.php';

		$options  = [
			'nameservers' => [
				'8.8.8.8', '8.8.4.4' // Google DNS
			],
			'timeout'     => 2
		];
		$resolver = new Net_DNS2_Resolver($options);

		$result = $resolver->query($ip, 'PTR');

		if ($result && isset($result->answer[0]->ptrdname))
		{
			return $result->answer[0]->ptrdname;
		}

		return $ip;
	}

	/**
	 * DNS lookup
	 *
	 * @param   string  $name  The Hostname
	 *
	 * @return  string|false
	 *
	 * @throws  Net_DNS2_Exception
	 *
	 * @ref     \plgSystemRsfirewall::getAddrByHost
	 *
	 * @since   2.4.0
	 */
	public static function getAddressByHost($name)
	{
		require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/Net/DNS2.php';

		$options = [
			'nameservers' => [
				'8.8.8.8', '8.8.4.4' // Google DNS
			],
			'timeout'     => 2
		];

		$resolver = new Net_DNS2_Resolver($options);
		$result   = $resolver->query($name, 'A');

		if ($result && isset($result->answer[0]->address))
		{
			return $result->answer[0]->address;
		}

		return false;
	}
}
