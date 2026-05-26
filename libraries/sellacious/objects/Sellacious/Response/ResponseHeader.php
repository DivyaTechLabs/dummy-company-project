<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Response;


use Exception;

class ResponseHeader
{
	static $headers = [];

	/**
	 * Add a response header
	 *
	 * @param   string  $header
	 *
	 * @return  void
	 *
	 * @since   2.5.0
	 */
	public static function addHeader($header)
	{
		static::$headers[] = $header;
	}

	/**
	 * Add a response header
	 *
	 * @param   int  $lifetime  In seconds
	 *
	 * @return  void
	 *
	 * @since   2.5.0
	 */
	public static function setCache($lifetime)
	{
		static::addHeader('Content-type: text/html; charset=utf-8');
		static::addHeader('Cache-Control: public, max-age=' . $lifetime);
		static::addHeader('Expires: ' . gmdate('D, d M Y H:i:s', time() + $lifetime) . ' GMT');
	}

	/**
	 * Send all headers
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.0
	 */
	public static function send()
	{
		if (headers_sent())
		{
			throw new Exception('Headers already sent before response');
		}

		foreach (static::$headers as $header)
		{
			header($header);
		}
	}
}
