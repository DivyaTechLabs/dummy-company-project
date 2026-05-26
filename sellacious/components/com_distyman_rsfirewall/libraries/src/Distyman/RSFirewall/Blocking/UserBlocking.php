<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @ref         plugins/system/rsfirewall/rsfirewall.php
 */

namespace Distyman\RSFirewall\Blocking;

// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\Helper\RSFHelper;
use Distyman\RSFirewall\Traits\ConfigTrait;
use Distyman\RSFirewall\Traits\RSFViewTrait;
use Distyman\RSFirewall\Traits\UserTrait;
use Distyman\RSFirewall\Traits\LoggerTrait;
use Exception;
use Joomla\CMS\Factory;
use JText;
use JUri;
use JVersion;
use RSFirewallIP;

/**
 * Class for blocking user IP based on RSFirewall country blocking feature
 *
 * @since   2.4.0
 */
class UserBlocking
{
	use ConfigTrait, LoggerTrait, UserTrait, RSFViewTrait;

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $reason;

	/**
	 * Block user based on IP/Country/User-agent
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function execute()
	{
		$obj = new self;

		// Only perform the checks if it's not whitelisted
		if (!RSFHelper::isEnabled() || $obj->isWhitelisted())
		{
			return;
		}

		// Check if IP/Country/User-agent is blacklisted
		if ($obj->isBlacklisted() || $obj->isGeoIPBlacklisted() || $obj->isUserAgentBlacklisted() || $obj->isRefererBlacklisted())
		{
			// Show the message
			$obj->showForbiddenMessage();
		}
	}

	/**
	 * Check whether current IP is denied for accessing the website
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isBlacklisted()
	{
		$result = $this->isListed(0);

		if ($result && $this->getRSFConfigValue('enable_extra_logging'))
		{
			$this->getLogger()->add('low', 'IP_BLOCKED');
		}

		return $result;
	}

	/**
	 * Check whether current IP is allowed for accessing the website
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isWhitelisted()
	{
		return $this->isListed(1);
	}

	/**
	 * Check whether current IP is listed in whitelisting or blacklisting
	 *
	 * @param   integer  $type  Type of listing (Whitelisting = 1, Blacklisting = 0)
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isListed($type)
	{
		static $cache = [];

		if (!isset($cache[$type]))
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			// Defaults to false
			$cache[$type] = false;
			$orConditions = [
				$db->qn('ip') . '=' . $db->q($this->getIP()),
				$db->qn('ip') . ' LIKE ' . $db->q('%*%'),
				$db->qn('ip') . ' LIKE ' . $db->q('%/%'),
				$db->qn('ip') . ' LIKE ' . $db->q('%-%')
			];

			$query->select($db->qn('ip'))
				->select($db->qn('reason'))
				->from('#__rsfirewall_lists')
				->where('(' . implode(' OR ', $orConditions) . ')')
				->where($db->qn('type') . '=' . $db->q($type))
				->where($db->qn('published') . '=' . $db->q(1));

			$db->setQuery($query);

			if ($results = $db->loadObjectList())
			{
				try
				{
					$class = new RSFirewallIP($this->getIP());

					foreach ($results as $result)
					{
						try
						{
							if ($class->match($result->ip))
							{
								// Found a match
								$cache[$type] = true;

								// Cache the reason
								$this->reason = $result->reason;

								break;
							}
						}
						catch (Exception $e)
						{
							continue;
						}
					}
				}
				catch (Exception $e)
				{
				}
			}
		}

		return $cache[$type];
	}

	/**
	 * Check if a country is blacklisted, based on current IP
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isGeoIPBlacklisted()
	{
		$blockedCountries = array_filter($this->getRSFConfigValue('blocked_countries'));
		$session          = Factory::getSession();

		// No countries blocked, no need to continue logic
		if (empty($blockedCountries))
		{
			return false;
		}

		// Result already cached in the session so grab it to avoid reparsing the database
		if ($session->get('com_rsfirewall.geoip'))
		{
			$code = $session->get('com_rsfirewall.geoip');
		}
		else
		{
			// Not in cache
			try
			{
				$code = $this->getCountryCode();

				$session->set('com_rsfirewall.geoip', $code);
			}
			catch (Exception $e)
			{
				$code = '';
			}
		}

		if ($code != '' && in_array($code, $blockedCountries))
		{
			if ($this->getRSFConfigValue('enable_extra_logging'))
			{
				$this->getLogger()->add('low', 'GEOIP_BLOCKED', JText::sprintf('COM_RSFIREWALL_COUNTRY_CODE', $code));
			}

			$this->reason = JText::sprintf('COM_RSFIREWALL_YOUR_COUNTRY_HAS_BEEN_BLACKLISTED', $code);

			return true;
		}
		else
		{
			return false;
		}
	}

	/**
	 * Check whether current User Agent is blacklisted
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isUserAgentBlacklisted()
	{
		$agent        = $this->getAgent();
		$verifyAgents = $this->getRSFConfigValue('verify_agents');

		// Set the reason
		$this->reason = JText::_('COM_RSFIREWALL_MALWARE_DETECTED');

		// Empty user agents are not allowed!
		if (in_array('empty', $verifyAgents) && (empty($agent) || $agent == '-'))
		{
			if ($this->getRSFConfigValue('enable_extra_logging'))
			{
				$this->getLogger()->add('low', 'EMPTY_USER_AGENT');
			}

			return true;
		}

		// Perl user agent - but allow w3c validator
		if (in_array('perl', $verifyAgents) && preg_match('#libwww-perl#', $agent) && !preg_match('#^W3C-checklink#', $agent))
		{
			if ($this->getRSFConfigValue('enable_extra_logging'))
			{
				$this->getLogger()->add('low', 'PERL_USER_AGENT');
			}

			return true;
		}

		// Curl user agent
		if (in_array('curl', $verifyAgents) && preg_match('#curl#', $agent))
		{
			if ($this->getRSFConfigValue('enable_extra_logging'))
			{
				$this->getLogger('low', 'CURL_USER_AGENT');
			}

			return true;
		}

		// Java user agent
		if (in_array('java', $verifyAgents) && preg_match('#^Java#', $agent))
		{
			if ($this->getRSFConfigValue('enable_extra_logging'))
			{
				$this->getLogger()->add('low', 'JAVA_USER_AGENT');
			}

			return true;
		}

		// Mozilla impersonator
		if (in_array('mozilla', $verifyAgents))
		{
			$patterns = array('#^Mozilla\/5\.0$#', '#^Mozilla$#');

			foreach ($patterns as $i => $pattern)
			{
				if (preg_match($pattern, $agent, $match))
				{
					if ($this->getRSFConfigValue('enable_extra_logging'))
					{
						$this->getLogger()->add('low', 'MOZILLA_USER_AGENT');
					}

					return true;
				}
			}
		}

		// Really dangerous user agents here
		$patterns = array('#c0li\.m0de\.0n#', '#<\?(.*)\?>#');

		foreach ($patterns as $i => $pattern)
		{
			if (preg_match($pattern, $agent, $match))
			{
				$this->getLogger()->add('medium', 'DANGEROUS_USER_AGENT', JText::sprintf('COM_RSFIREWALL_USER_AGENT', $agent));

				return true;
			}
		}

		// Unset here
		$this->reason = '';

		return false;
	}

	/**
	 * Check whether HTTP Referer is blacklisted or not
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isRefererBlacklisted()
	{
		// No point going forward if no referer is found.
		if (!strlen($this->getReferer()))
		{
			return false;
		}

		// If we haven't set any domains to be blocked, exit.
		$denyReferers = $this->getRSFConfigValue('deny_referer', array(), true);

		if (!$denyReferers)
		{
			return false;
		}

		try
		{
			// Try to parse the referer
			$referer = JUri::getInstance($this->referer);
			$host    = strtolower($referer->getHost());

			if (!strlen($host))
			{
				return false;
			}

			foreach ($denyReferers as $deniedReferer)
			{
				$deniedHost = strtolower($deniedReferer);

				if (!strlen($deniedHost))
				{
					continue;
				}

				// Check for wildcards
				if (strpos($deniedHost, '*') !== false)
				{
					$parts = explode('*', $deniedHost);
					array_walk($parts, array($this, 'pregQuoteArray'));

					$pattern = '/^' . implode('.*', $parts) . '$/is';
					$deny    = preg_match($pattern, $host);
				}
				else
				{
					$deny = $deniedHost == $host;
				}

				if ($deny)
				{
					if ($this->getRSFConfigValue('enable_extra_logging'))
					{
						$this->getLogger()->add('low', 'REFERER_BLOCKED', $host);
					}

					// Set the reason
					$this->reason = JText::_('COM_RSFIREWALL_REFERER_BLOCKED');

					return true;
				}
			}
		}
		catch (Exception $e)
		{
		}

		return false;
	}

	/**
	 * Check whether user is a Bot
	 *
	 * @return  boolean|null
	 *
	 * @since   2.4.0
	 */
	protected function isBot()
	{
		static $result;

		if (is_null($result))
		{
			try
			{
				// Initialize caching
				$cache = Factory::getCache('com_distyman_rsfirewall');
				$cache->setCaching(true);

				// Get the hostname address
				$hostname = $cache->get(['Distyman\RSFirewall\Helper\DNSLookupHelper', 'getHostByAddress'], array($this->getIP()));
				$isGoogle = substr($hostname, -14) == '.googlebot.com';
				$isMSN    = substr($hostname, -15) == '.search.msn.com';

				// Check if it's a search engine domain
				if ($isGoogle || $isMSN)
				{
					$ip     = $cache->get(['Distyman\RSFirewall\Helper\DNSLookupHelper', 'getAddressByHost'], array($hostname));
					$result = $this->getIP() === $ip;
				}
				else
				{
					$result = false;
				}
			}
			catch (Exception $e)
			{
				$result = false;
			}
		}

		return $result;
	}

	/**
	 * Show Forbidden message to user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function showForbiddenMessage()
	{
		if ($this->isBot())
		{
			return;
		}

		$this->getLogger()->save();

		// No passing through here
		header('HTTP/1.1 403 Forbidden');

		$options = [
			'name'      => 'forbidden',
			'base_path' => JPATH_SITE . '/components/com_rsfirewall'
		];
		$view    = $this->createView($options);

		$view->reason   = $this->reason;
		$view->jversion = new JVersion;

		$view->display();

		Factory::getApplication()->close();
	}
}
