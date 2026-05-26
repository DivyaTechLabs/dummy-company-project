<?php

/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\CDN\Cloudflare;

use DateInterval;
use Exception;
use JFactory;
use JUri;
use Sellacious\Config\ConfigHelper;
use Sellacious\Form\FormLock\FormLock;

/**
 * Helper function for cloudflare
 *
 * @since   2.5.4
 */
class CloudflareHelper
{
	/**
	 * Check if cloudflare settings are configured or not
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public static function isConfigured(): bool
	{
		$config = ConfigHelper::getInstance('com_sellacious', 'security');

		return $config->get('cloudflare.api_token')
			&& $config->get('cloudflare.zone_id')
			&& $config->get('cloudflare.account_email')
			&& $config->get('cloudflare.api_key');
	}

	/**
	 * Check if cloudflare can connect using provided credentials for your domain
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public static function canConnect(): bool
	{
		if (!static::isConfigured())
		{
			return false;
		}

		$domain     = JUri::getInstance()->getHost();
		$cloudflare = static::getApi();

		return $cloudflare->canConnect($domain);
	}

	/**
	 * Get cloudflare api instance
	 *
	 * @param   array  $config
	 *
	 * @return  CloudflareApi
	 *
	 * @since   2.5.4
	 */
	public static function getApi(array $config = []): CloudflareApi
	{
		if (empty($config))
		{
			$settings = ConfigHelper::getInstance('com_sellacious', 'security');

			$config = (array) $settings->get('cloudflare');
		}

		return new CloudflareApi($config);
	}

	/**
	 * Check if cloudflare development mode is enabled or not
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public static function isDevModeOn(): bool
	{
		$cloudflare = static::getApi();
		$settings   = $cloudflare->getDevelopmentModeStatus();

		return $settings['enabled'] ?? false;
	}

	/**
	 * Get cloudflare development mode last refreshed at time
	 *
	 * @return  string
	 *
	 * @since   2.5.4
	 */
	public static function getDevModeLastRefreshedAt(): string
	{
		$cloudflare = static::getApi();
		$devMode    = $cloudflare->getDevelopmentModeStatus();

		$refreshAt = JFactory::getDate($devMode['refresh_at']);

		$refreshAt->sub(new DateInterval('PT5M'));

		return $refreshAt->format('h:i A T');
	}

	/**
	 * Check if cloudflare proxy is disabled or not
	 *
	 * @param   bool  $forceRefresh
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public static function isProxyDisabled(bool $forceRefresh = false): bool
	{
		static::autoEnableProxyIfNotLocked();

		$config               = ConfigHelper::getInstance('com_sellacious', 'security');
		$disabledInDb         = $config->get('cloudflare.disable_proxy');
		$cloudflare           = static::getApi();
		$disabledInCloudflare = !$cloudflare->getProxyStatus($forceRefresh)['enabled'];

		if ($disabledInDb && $disabledInDb == $disabledInCloudflare)
		{
			return $disabledInDb;
		}

		$config->set('cloudflare.disable_proxy', $disabledInCloudflare);
		$config->set('cloudflare.enable_proxy_at', null);
		$config->store();

		$locks = new FormLock('com_sellacious', 'settings', 'security.cloudflare');
		$locks->set(['cloudflare.disable_proxy' => true]);

		return $disabledInCloudflare;
	}

	/**
	 * Get cloudflare proxy status last refreshed at time
	 *
	 * @return  string
	 *
	 * @since   2.5.4
	 */
	public static function getProxyLastRefreshedAt(): string
	{
		$cloudflare = static::getApi();
		$proxied    = $cloudflare->getProxyStatus();

		$refreshAt = JFactory::getDate($proxied['refresh_at']);

		$refreshAt->sub(new DateInterval('PT5M'));

		return $refreshAt->format('h:i A T');
	}

	/**
	 * Auto enable proxy at marked time on cloudflare when we haven't locked settings
	 * Time to auto enable will be identified when proxy is disabled from distiman (disable_proxy settings)
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	protected static function autoEnableProxyIfNotLocked()
	{
		$lock  = new FormLock('com_sellacious', 'settings', 'security.cloudflare');
		$locks = $lock->toArray();

		$now      = JFactory::getDate();
		$config   = ConfigHelper::getInstance('com_sellacious', 'security');
		$enableAt = $config->get('cloudflare.enable_proxy_at');

		if (isset($locks['cloudflare.disable_proxy']) && !$locks['cloudflare.disable_proxy'] && $enableAt && $now->getTimestamp() > $enableAt)
		{
			$cloudflare = static::getApi();

			$cloudflare->setProxyStatus(true);

			$config->set('cloudflare.disable_proxy', '0');
			$config->set('cloudflare.enable_proxy_at', null);
			$config->store();
		}
	}
}
