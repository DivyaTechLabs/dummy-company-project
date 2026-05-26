<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Google;

use Exception;
use Sellacious\Media\File\MediaFileHelper;

/**
 * Handles google search console api integration
 *
 * @package   Sellacious
 *
 * @since   2.5.1
 */
class GoogleSearchConsole
{
	/**
	 * @var   AuthorizedGoogleClient
	 *
	 * @since   2.5.1
	 */
	protected $client;

	/**
	 * @var   static
	 *
	 * @since   2.5.1
	 */
	protected static $instance;

	const SUBMIT_PENDING = 0;
	const SUBMIT_SUCCESS = 1;
	const SUBMIT_FAILED  = 2;

	const VALIDATE_PENDING = 0;
	const VALIDATE_SUCCESS = 1;
	const VALIDATE_FAILED  = 2;

	/**
	 * @since   2.5.1
	 */
	private function __construct()
	{
		$keys         = MediaFileHelper::getFiles('com_distyman_seo/config', '1', 'api_keys');
		$this->client = new AuthorizedGoogleClient(new KeyManager('com_distyman_seo.google.expired', $keys));
	}

	/**
	 * Get singleton instance
	 *
	 * @return  static
	 *
	 * @since   2.5.1
	 */
	public static function getInstance()
	{
		if (static::$instance)
		{
			return static::$instance;
		}

		return static::$instance = new static;
	}

	/**
	 * Submit a sitemap to google search console
	 *
	 * @param   string  $propertyUrl  The url for which sitemap is being submitted
	 * @param   string  $sitemapUrl   The sitemap file path as public url
	 *
	 * @return  boolean
	 *
	 * @since   2.5.1
	 */
	public function submitSitemap($propertyUrl, $sitemapUrl)
	{
		try
		{
			$siteurl  = urlencode($propertyUrl);
			$feedpath = urlencode($sitemapUrl);

			$this->client
				->setScopes(array('https://www.googleapis.com/auth/webmasters'))
				->put("webmasters/v3/sites/$siteurl/sitemaps/$feedpath");

			return true;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Get list of sitemaps that are submitted
	 *
	 * @param   string  $propertyUrl  The url for which sitemap is being submitted
	 * @param   string  $sitemapUrl   The sitemap file path as public url
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	public function getSitemap($propertyUrl, $sitemapUrl)
	{
		$siteurl  = urlencode($propertyUrl);
		$feedpath = urlencode($sitemapUrl);

		return $this->client
			->setScopes(array('https://www.googleapis.com/auth/webmasters.readonly', 'https://www.googleapis.com/auth/webmasters'))
			->get("webmasters/v3/sites/$siteurl/sitemaps/$feedpath");
	}
}
