<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Process;

use JFactory;
use JFolder;
use RuntimeException;

/**
 * Class to handle the process locking mechanism
 *
 * @package     Sellacious
 *
 * @since       2.4.1
 */
class ProcessLock
{
	/**
	 * The name of the process
	 *
	 * @var    string
	 *
	 * @since  2.4.1
	 */
	protected string $name;

	/**
	 * The path to lock file
	 *
	 * @var    string
	 *
	 * @since  2.4.1
	 */
	protected string $lock;

	/**
	 * Constructor
	 *
	 * @param   string  $name  The name of the process
	 *
	 * @since   2.4.1
	 */
	public function __construct(string $name)
	{
		$tmp = JFactory::getConfig()->get('tmp_path');

		$this->name = $name;
		$this->lock = "$tmp/.$name-lock";
	}

	/**
	 * Method to lock the process
	 *
	 * @param   string  $logfile  The log file path
	 *
	 * @return  $this
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.1
	 */
	public function lock($logfile = null)
	{
		if (!@mkdir($this->lock))
		{
			throw new RuntimeException('Could not acquire system lock. Another process is already running.');
		}

		file_put_contents($this->lock . '/pid', (string) getmypid());

		if ($logfile)
		{
			file_put_contents($this->lock . '/log', $logfile);
		}

		return $this;
	}

	/**
	 * Method to release the lock
	 *
	 * @param   boolean  $force  Whether to unlock forcefully
	 *
	 * @return  $this
	 *
	 * @since   2.4.1
	 */
	public function unlock($force = false)
	{
		if ($force || $this->getPid() == (string) getmypid())
		{
			if (is_dir($this->lock))
			{
				JFolder::delete($this->lock);
			}
		}

		return $this;
	}

	/**
	 * Method to check the lock status
	 *
	 * @param   boolean  $own  Whether to check only if own process is running
	 *
	 * @return  bool
	 *
	 * @since   2.4.1
	 */
	public function check($own = false)
	{
		if (!file_exists($this->lock))
		{
			return false;
		}

		if ($own)
		{
			return $this->getPid() === (string) getmypid();
		}

		return true;
	}

	/**
	 * Method to get pid of the locked process
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getPid()
	{
		return trim(@file_get_contents($this->lock . '/pid'));
	}

	/**
	 * Method to get log file contents
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getLogfile()
	{
		return trim(@file_get_contents($this->lock . '/log'));
	}
}
