<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Database\PostgreSQL;

defined('_JEXEC') or die;

use JDatabaseDriverPostgresql;
use JDatabaseExceptionConnecting;
use RuntimeException;

/**
 * @package  Sellacious\Database\PostgreSQL
 *
 * @since    2.4.0
 */
class PostgreSQLDatabaseDriver extends JDatabaseDriverPostgresql
{
	/**
	 * Constructor
	 *
	 * @param   array  $options  The database to connect
	 *
	 * @since   2.4.0
	 */
	public function __construct($options)
	{
		$options['driver'] = 'pgsql';

		parent::__construct($options);
	}

	/**
	 * Method to return a JDatabaseDriver instance
	 *
	 * Instances are unique to the given options and new objects are only created when a unique options array is
	 * passed into the method. This ensures that we don't end up with unnecessary database connection resources
	 *
	 * @param   array  $options  Database filename
	 *
	 * @return  static  A database object
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	public static function getInstance($options = array())
	{
		$signature = md5(serialize($options));

		if (empty(self::$instances[$signature]))
		{
			try
			{
				self::$instances[$signature] = new static($options);
			}
			catch (RuntimeException $e)
			{
				throw new JDatabaseExceptionConnecting(sprintf('Unable to connect to the cache database: %s', $e->getMessage()), $e->getCode(), $e);
			}
		}

		return self::$instances[$signature];
	}
}
