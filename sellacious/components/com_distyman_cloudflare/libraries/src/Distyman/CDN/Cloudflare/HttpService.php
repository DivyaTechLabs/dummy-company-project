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

use JHttpFactory;
use Joomla\Utilities\ArrayHelper;

/**
 * Handle all api communications using curl
 *
 * @since   2.5.4
 */
class HttpService
{
	/**
	 * @var     string
	 *
	 * @since   2.5.4
	 */
	protected string $baseUri;

	/**
	 * @var     array
	 *
	 * @since   2.5.4
	 */
	protected array $headers;

	/**
	 * @param   string  $baseUri  The base uri that will be used by this service
	 * @param   array   $headers  The headers that will be appended in every request
	 *
	 * @since   2.5.4
	 */
	public function __construct(string $baseUri, array $headers = [])
	{
		$this->baseUri = rtrim($baseUri, '/');
		$this->headers = $headers;
	}

	/**
	 * Get request through http on api server
	 *
	 * @param   string  $path     The path on which to request data
	 * @param   array   $query    The query param of the request
	 * @param   array   $headers  The headers that may need to be appended
	 *
	 * @return  array|null
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.4
	 */
	public function get($path, $query = [], $headers = [])
	{
		$http    = JHttpFactory::getHttp();
		$url     = $this->baseUri . '/' . ltrim($path, '/') . '?' . http_build_query($query, '', '&');
		$headers = array_merge($this->headers, $headers);

		$res = $http->get($url, $headers);

		if ($res->code == 200)
		{
			return json_decode($res->body, true);
		}

		$errors = json_decode($res->body, true)['errors'];

		throw new \Exception(implode(',', ArrayHelper::getColumn($errors, 'message')), $res->code);
	}

	/**
	 * Post request through http on api server
	 *
	 * @param   string  $path     The path on which submit data
	 * @param   array   $data     The data that needs to be submitted
	 * @param   array   $headers  The headers that may need to be appended
	 *
	 * @return  array|null
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.4
	 */
	public function post($path, $data = [], $headers = [])
	{
		$http    = JHttpFactory::getHttp();
		$url     = $this->baseUri . '/' . ltrim($path, '/');
		$headers = array_merge($this->headers, $headers);

		$res = $http->post($url, json_encode($data), $headers);

		if ($res->code == 200)
		{
			return json_decode($res->body, true);
		}

		$errors = json_decode($res->body, true)['errors'];

		throw new \Exception(implode(',', ArrayHelper::getColumn($errors, 'message')), $res->code);
	}

	/**
	 * Patch request through http on api server
	 *
	 * @param   string  $path     The path on which submit data
	 * @param   array   $data     The data that needs to be submitted
	 * @param   array   $headers  The headers that may need to be appended
	 *
	 * @return  array|null
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.4
	 */
	public function patch($path, $data = [], $headers = [])
	{
		$http    = JHttpFactory::getHttp();
		$url     = $this->baseUri . '/' . ltrim($path, '/');
		$headers = array_merge($this->headers, $headers);

		$headers['Content-Type'] = 'application/json';

		$res = $http->patch($url, json_encode($data), $headers);

		if ($res->code == 200)
		{
			return json_decode($res->body, true);
		}

		$errors = json_decode($res->body, true)['errors'];

		throw new \Exception(implode(',', ArrayHelper::getColumn($errors, 'message')), $res->code);
	}

	/**
	 * Get hash for this particular client service
	 *
	 * @return  string
	 *
	 * @since   2.5.4
	 */
	public function getHash(): string
	{
		return base64_encode($this->baseUri . ':' . implode(':', $this->headers));
	}
}
