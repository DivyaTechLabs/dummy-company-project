<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.
namespace Sellacious\Logs;

use Exception;
use Sellacious\Event\EventHelper;
use Sellacious\Logs\AbstractLogsCleaner;

/**
 * It maintains all information of the cleaner routines registered throughout the application.
 *
 * @package   Sellacious\Logs
 *
 * @since     2.4.0
 */
class LogsCleanerRegistry
{
	/**
	 * List of all registered logs cleaners
	 *
	 * @var     string[]
	 *
	 * @since   2.4.0
	 */
	protected $cleaners;

	/**
	 * @var     static
	 *
	 * @since   2.4.0
	 */
	protected static $instance;

	/**
	 * Default constructor
	 *
	 * @since   2.4.0
	 */
	private function __construct()
	{
		$this->cleaners = [];
	}

	/**
	 * Get new or already created instance of this class
	 *
	 * @return  static
	 *
	 * @since   2.4.0
	 */
	public static function getInstance()
	{
		if (!self::$instance)
		{
			self::$instance = new static;

			EventHelper::trigger('onLoadLogsCleanerRegistry', array('context' => 'com_sellacious', 'registry' => self::$instance));
		}

		return self::$instance;
	}

	/**
	 * Register cleaner class to be used for cleaning the logs
	 *
	 * @param   string  $class  The class path to be used
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function register($context, $class)
	{
		if (isset($this->cleaners[$context]))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_LOGS_CLEANER_REGISTRY_KEY_EXISTS'));
		}

		$this->cleaners[$context] = $class;
	}

	/**
	 * Get list of all cleaners which are registered for entire application.
	 *
	 * @return  AbstractLogsCleaner[]
	 *
	 * @since   2.4.0
	 */
	public function getRegisteredCleaners()
	{
		$cleaners = [];

		foreach ($this->cleaners as $key => $cleanerClass)
		{
			$cleaners[$key] = new $cleanerClass;
		}

		return $cleaners;
	}
}
