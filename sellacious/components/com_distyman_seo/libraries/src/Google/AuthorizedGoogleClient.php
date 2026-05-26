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
use Google\Auth\ApplicationDefaultCredentials;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;

/**
 * Handles google api integration with key authorizations
 *
 * @package   Sellacious
 *
 * @since   2.5.1
 */
class AuthorizedGoogleClient
{
	/**
	 * @var   KeyManager
	 *
	 * @since   2.5.1
	 */
	protected KeyManager $keyManager;

	/**
	 * @var   array
	 *
	 * @since   2.5.1
	 */
	protected array $scopes;

	/**
	 * @param   KeyManager  $keyManager  The key manager which will be used for api communications
	 *
	 * @since   2.5.1
	 */
	public function __construct(KeyManager $keyManager)
	{
		$this->scopes     = [];
		$this->keyManager = $keyManager;
	}

	/**
	 * Set the scopes/permissions which will be allowed during api communications
	 *
	 * @param   array  $scopes  The list of permission to use during api communication
	 *
	 * @return  static
	 *
	 * @since   2.5.1
	 */
	public function setScopes(array $scopes): self
	{
		$this->scopes = $scopes;

		return $this;
	}

	/**
	 * Get data from google api using authorized keys
	 *
	 * @param   string  $path  The url path from which data will be retrieved
	 *
	 * @return  array
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.1
	 */
	public function get(string $path): array
	{
		return $this->makeRequest(
			function (Client $client) use ($path)
			{
				return $client->get($path);
			}
		);
	}

	/**
	 * Submit a post request to google api using authorized keys
	 *
	 * @param   string  $path  The url path at which data will be submitted
	 * @param   array   $body  The request body
	 *
	 * @return  mixed
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.3
	 */
	public function post(string $path, array $body = [])
	{
		$options = !empty($body) ? ['body' => json_encode($body)] : [];

		return $this->makeRequest(
			function (Client $client) use ($path, $options)
			{
				return $client->post($path, $options);
			}
		);
	}

	/**
	 * Submit a put request to google api using authorized keys
	 *
	 * @param   string  $path  The url path at which data will be submitted
	 * @param   array   $body  The request body
	 *
	 * @return  mixed
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.1
	 */
	public function put(string $path, array $body = [])
	{
		$options = !empty($body) ? ['body' => json_encode($body)] : [];

		return $this->makeRequest(
			function (Client $client) use ($path, $options)
			{
				return $client->put($path, $options);
			}
		);
	}

	/**
	 * Submit a delete request to google api using authorized keys
	 *
	 * @param   string  $path  The url path at which data will be submitted
	 *
	 * @return  mixed
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.3
	 */
	public function delete(string $path)
	{
		return $this->makeRequest(
			function (Client $client) use ($path)
			{
				return $client->delete($path);
			}
		);
	}

	/**
	 * Make a request to google api using authorized keys
	 *
	 * @param   callable  $callback  The callback function that will be executed with client and in case of failure will be retried
	 *
	 * @return  mixed
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.3
	 */
	protected function makeRequest(callable $callback)
	{
		$apiKey = $this->keyManager->getNotExpiredKey();
		$client = $this->getClient($apiKey);

		try
		{
			$res = $callback($client)->getBody();
			$res = json_decode($res, true);

			if (json_last_error() === JSON_ERROR_NONE)
			{
				return $res;
			}

			return array();
		}
		catch (GuzzleException $e)
		{
			if ($e->getCode() == 429)
			{
				$this->keyManager->expire($apiKey);

				// We will retry the request with another key
				return $this->makeRequest($callback);
			}

			throw new Exception($e->getMessage(), $e->getCode(), $e->getPrevious());
		}
	}

	/**
	 * Get the client loaded with api key
	 *
	 * @param   string  $apiKey  The api key which will be used by client
	 *
	 * @return  Client
	 *
	 * @throws  \Exception
	 *
	 * @since   2.5.1
	 */
	protected function getClient(string $apiKey): Client
	{
		if (!$apiKey)
		{
			throw new Exception('No key is available to process request');
		}

		putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $apiKey);

		$middleware = ApplicationDefaultCredentials::getMiddleware($this->scopes);
		$stack      = HandlerStack::create();
		$stack->push($middleware);

		return new Client(
			[
				'handler' => $stack,
				'base_uri' => 'https://www.googleapis.com',
				'auth' => 'google_auth'
			]
		);
	}
}
