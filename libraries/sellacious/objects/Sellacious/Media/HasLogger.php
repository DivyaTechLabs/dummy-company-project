<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

namespace Sellacious\Media;

use Sellacious\Utilities\Timer;

defined('_JEXEC') or die;

/**
 * Logger trait for logging
 *
 * @since   2.5.2
 */
trait HasLogger
{
	/**
	 * @var   Timer|null
	 *
	 * @since   2.5.2
	 */
	protected ?Timer $timer;

	/**
	 * @var   array
	 *
	 * @since   2.5.2
	 */
	protected array $timeTaken = [];

	/**
	 * Set timer object for logging
	 *
	 * @param   Timer  $timer
	 *
	 * @return  static
	 *
	 * @since   2.5.2
	 */
	public function setLogTimer(Timer $timer): self
	{
		$this->timer = $timer;

		return $this;
	}

	/**
	 * Add amount of time taken for given pattern
	 *
	 * @param   string  $name
	 * @param   int     $sec
	 *
	 * @since   2.5.2
	 */
	public function addTimeTaken(string $name, int $sec = 0)
	{
		if (!isset($this->timeTaken[$name]))
		{
			$this->timeTaken[$name] = 0;
		}

		$this->timeTaken[$name] += $sec;
	}

	/**
	 * Add log message of a type through logger
	 *
	 * @param   string  $message
	 * @param   string  $type
	 *
	 * @since   2.5.2
	 */
	protected function log(string $message, string $type = 'info')
	{
		if ($this->timer instanceof Timer)
		{
			$this->timer->enqueueMessage($message, $type);
		}
	}
}
