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
use JCache;
use JFactory;
use JUri;

/**
 * Handle all api communications of google tag manager
 *
 * @since   2.5.4
 */
class CloudflareApi
{
	/**
	 * @var HttpService
	 *
	 * @since   2.5.4
	 */
	protected HttpService $client;

	/**
	 * @var   JCache
	 *
	 * @since   2.5.4
	 */
	protected $cache;

	/**
	 * @param   array  $config
	 *
	 * @since   2.5.4
	 */
	public function __construct(array $config)
	{
		$url     = 'https://api.cloudflare.com/client/v4/zones/' . ($config['zone_id'] ?? '');
		$headers = [
			'Authorization' => 'Bearer ' . ($config['api_token'] ?? ''),
			'X-Auth-Email'  => $config['account_email'] ?? '',
			'X-Auth-Key'    => $config['api_key'] ?? ''
		];

		$this->client = new HttpService($url, $headers);
		$this->cache  = JCache::getInstance('output', ['caching' => true, 'defaultgroup' => 'com_distyman_cloudflare']);

		$this->cache->setCaching(true);
	}

	/**
	 * Whether cloudflare api can be connected using credentials
	 *
	 * @param   string  $uri
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public function canConnect(string $uri): bool
	{
		try
		{
			$hash   = $this->client->getHash();
			$domain = $this->cache->get($hash);

			if (empty($domain))
			{
				$domain = [];
			}

			if (isset($domain[$uri]))
			{
				return $domain[$uri];
			}

			$connected = strpos($uri, $this->getDomain()) !== false;

			$domain[$uri] = $connected;

			$this->cache->store($domain, $hash);

			return $connected;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Get zone domain name for your keys that are set
	 *
	 * @return  string
	 *
	 * @since   2.5.4
	 */
	public function getDomain(): string
	{
		try
		{
			$zone = $this->client->get('/');

			return $zone['result']['name'] ?? '';
		}
		catch (Exception $e)
		{
			return '';
		}
	}

	/**
	 * Enable development mode on your cloudflare to bypass cache
	 *
	 * @param   bool  $enable
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public function setDevelopmentMode(bool $enable): bool
	{
		try
		{
			$this->client->patch('/settings/development_mode', ['value' => $enable ? 'on' : 'off']);

			$this->getDevelopmentModeStatus(true);

			return true;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Enable proxy on your cloudflare to serve cache
	 *
	 * @param   bool  $enable
	 *
	 * @return  bool
	 *
	 * @since   2.5.4
	 */
	public function setProxyStatus(bool $enable): bool
	{
		try
		{
			$host       = JUri::getInstance()->getHost();
			$wwwRecord  = $this->client->get('/dns_records', ['name' => 'www.' . $host, 'type' => 'a']);
			$siteRecord = $this->client->get('/dns_records', ['name' => $host, 'type' => 'a']);

			if (count($siteRecord['result']))
			{
				$record = $siteRecord['result'][0];

				$this->client->patch('/dns_records/' . $record['id'], ['proxied' => $enable]);
			}

			if (count($wwwRecord['result']))
			{
				$record = $wwwRecord['result'][0];

				$this->client->patch('/dns_records/' . $record['id'], ['proxied' => $enable]);
			}

			$this->getProxyStatus(true);

			return true;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Get development mode status of your cloudflare to bypass cache
	 *
	 * @param   bool  $forceRefresh
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	public function getDevelopmentModeStatus(bool $forceRefresh = false): array
	{
		$now     = JFactory::getDate();
		$devMode = $this->cache->get('development_mode');

		try
		{
			if (!$devMode || $forceRefresh || $now->getTimestamp() > $devMode['refresh_at'])
			{
				$now->add(new DateInterval('PT5M'));

				$res = $this->client->get('/settings/development_mode')['result'] ?? [];
				$res = [
					'enabled'        => $res['time_remaining'] > 0,
					'time_remaining' => $res['time_remaining'],
					'refresh_at'     => $now->getTimestamp()
				];

				$this->cache->store($res, 'development_mode');

				return $res;
			}
			else
			{
				$refreshAt = JFactory::getDate($devMode['refresh_at']);
				$refreshAt->sub(new DateInterval('PT5M'));

				$passedTillCached = $refreshAt->diff($now);
				$timeRemaining    = JFactory::getDate($devMode['time_remaining']);

				$timeRemaining->sub($passedTillCached);

				// As cached one which may be out of synced
				$devMode['time_remaining'] = $timeRemaining->getTimestamp();

				return $devMode;
			}
		}
		catch (Exception $e)
		{
			return [];
		}
	}

	/**
	 * Get proxy status of your cloudflare host
	 *
	 * @param   bool  $forceRefresh
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	public function getProxyStatus(bool $forceRefresh = false): array
	{
		$now       = JFactory::getDate();
		$proxied   = $this->cache->get('proxy_enabled');

		try
		{
			if (!$proxied || $forceRefresh || $now->getTimestamp() > $proxied['refresh_at'])
			{
				$now->add(new DateInterval('PT5M'));

				$host       = JUri::getInstance()->getHost();
				$siteRecord = $this->client->get('/dns_records', ['name' => $host, 'type' => 'a']);
				$res        = ['enabled' => $siteRecord['result'][0]['proxied'] ?? false, 'refresh_at' => $now->getTimestamp()];

				$this->cache->store($res, 'proxy_enabled');

				return $res;
			}
			else
			{
				return $proxied;
			}
		}
		catch (Exception $e)
		{
			return ['enabled' => false, 'refresh_at' => null];
		}
	}

	/**
	 * Purge all cache of your domain
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function purgeAll(): array
	{
		return $this->client->post('/purge_cache', ['purge_everything' => true]);
	}

	/**
	 * Purge specified urls cache of your domain
	 *
	 * @param   array  $urls
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function purgeUrls(array $urls): array
	{
		return $this->client->post('/purge_cache', ['files' => $urls]);
	}
}
