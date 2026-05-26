<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Communication\Credentials;

use JCache;
use JFactory;
use Sellacious\Communication\Credentials\Smtp\CredentialsApi;
use Sellacious\Communication\Credentials\Smtp\EmailCredential;

/**
 * Handles multiple mail credentials for fallback usage, it handles expired ones automatically internally
 *
 * @package   Sellacious
 *
 * @since   2.5.2
 */
class CredentialsManager
{
	/**
	 * List of credentials that are not expired and valid
	 *
	 * @var   array
	 *
	 * @since   2.5.2
	 */
	protected static array $credentials = [];

	/**
	 * Get valid mail credential which is not expired
	 *
	 * @return  AbstractCredential|null
	 *
	 * @since   2.5.2
	 */
	public static function getCredential(string $type): ?AbstractCredential
	{
		if (!array_key_exists($type, static::$credentials))
		{
			static::load($type);
		}

		if (empty(static::$credentials[$type]))
		{
			return null;
		}

		return reset(static::$credentials[$type]);
	}

	/**
	 * Load credentials for given type
	 *
	 * @param   string  $type
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.2
	 */
	protected static function load(string $type)
	{
		static::$credentials[$type] = [];

		$config = JFactory::getConfig();

		if ($config->get('mailonline') && $type === 'smtp')
		{
			// TODO: Move this to separate smtp loader responsible for loading its fallback and primary credentials
			// We will iterate over registered loaders of each type in future and load their credentials

			if ($config->get('mailer') === 'smtp')
			{
				$host      = $config->get('smtphost', '');
				$user      = $config->get('smtpuser', '');
				$pass      = $config->get('smtppass', '');
				$secure    = $config->get('smtpsecure', '');
				$port      = $config->get('smtpport', 0);
				$fromName  = $config->get('fromname', '');
				$fromEmail = $config->get('mailfrom', '');

				$global = new EmailCredential($host, $port, $user, $pass, $secure, $fromName, $fromEmail);

				static::addCredential('smtp', $global);
			}

			$api = new CredentialsApi;

			$api->load();
		}
	}

	/**
	 * Set a mail credential as expired
	 *
	 * @param   AbstractCredential  $credential  The credentials object which needs to marked as expired
	 *
	 * @return  void
	 *
	 * @since   2.5.2
	 */
	protected static function expire(AbstractCredential $credential)
	{
		$jcache  = JCache::getInstance();
		$expired = $jcache->get('expired', 'sellacious.communication');

		if (!$expired)
		{
			$expired = [];
		}

		$expired[$credential->getHashkey()] = time();

		$jcache->store($expired, 'expired', 'sellacious.communication');
	}

	/**
	 * Add credential to set of allowed credentials list
	 *
	 * @param   string              $type
	 * @param   AbstractCredential  $credential
	 *
	 * @since   2.5.2
	 */
	public static function addCredential(string $type, AbstractCredential $credential)
	{
		$key     = $credential->getHashKey();
		$jcache  = JCache::getInstance();
		$expired = $jcache->get('expired', 'sellacious.communication');

		$now = time();

		if (!isset($expired[$key]) || $now - $expired[$key] >= 24 * 60 * 60)
		{
			if (!$credential->canConnect())
			{
				static::expire($credential);

				return;
			}

			unset($expired[$credential->getHashKey()]);

			$jcache->store($expired, 'expired', 'sellacious.communication');

			static::$credentials[$type][$credential->getHashKey()] = $credential;
		}
	}
}
