<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Communication\Credentials\Smtp;

use JCache;
use JHttpFactory;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Communication\Credentials\CredentialsManager;
use Sellacious\Config\ConfigHelper;

/**
 * Handles api communication for fetching credentials for fallback usage
 *
 * @package   Sellacious
 *
 * @since   2.5.2
 */
class CredentialsApi
{
	/**
	 * Get fallback mail credentials from api
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.2
	 */
	public function load()
	{
		$now          = time();
		$jcache       = JCache::getInstance();
		$lastSyncedAt = $jcache->get('fallback_synced_at', 'sellacious.communication');

		if ($now - $lastSyncedAt < 24 * 60 * 60)
		{
			$cached = $jcache->get('fallback', 'sellacious.communication');

			foreach ($cached ?: [] as $credential)
			{
				$this->addCredential($credential);
			}

			return;
		}

		$res = $this->fetch();

		$jcache->store($res, 'fallback', 'sellacious.communication');
		$jcache->store($now, 'fallback_synced_at', 'sellacious.communication');

		if ($res)
		{
			foreach ($res as $credential)
			{
				$this->addCredential($credential);
			}
		}
	}

	/**
	 * Load credential in credential manager
	 *
	 * @param   array  $credential
	 *
	 * @since   2.5.2
	 */
	protected function addCredential(array $credential)
	{
		$ec = new EmailCredential(
			$credential['host'],
			$credential['port'],
			$credential['user'],
			$credential['pass'],
			$credential['secure'],
			$credential['from_name'],
			$credential['from_email']
		);

		CredentialsManager::addCredential('smtp', $ec);
	}

	/**
	 * Get request through http on api server
	 *
	 * @return  array|null
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.2
	 */
	protected function fetch()
	{
		$globalConfig = ConfigHelper::getInstance('com_sellacious');
		$fallbackUrl  = $globalConfig->get('smtp_fallback_credentials_url', '');
		$http         = JHttpFactory::getHttp();

		if ($fallbackUrl === '')
		{
			return [];
		}

		$res  = $http->get($fallbackUrl);
		$data = json_decode($res->body, true) ?: [];

		if ($res->code === 200 && isset($data['success']) && $data['success'] === true)
		{
			return $data['data']['credentials'];
		}

		$errors  = $data['errors'] ?? [];
		$message = 'Unable to process your request';

		if (count($errors))
		{
			$message = implode(', ', ArrayHelper::getColumn($errors, 'message'));
		}

		throw new \Exception($message, $res->code);
	}
}
