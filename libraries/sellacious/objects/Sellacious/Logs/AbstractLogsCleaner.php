<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Logs;

/**
 * Abstract base class for all the cleaner class defined to purge logs.
 *
 * @package   Sellacious\Logs
 *
 * @since     2.4.0
 */
abstract class AbstractLogsCleaner
{
	/**
	 * Purge the logs
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	abstract public function purge();
}
