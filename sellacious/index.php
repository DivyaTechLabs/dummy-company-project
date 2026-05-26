<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
define('JOOMLA_MINIMUM_PHP', '7.4.27');

if (version_compare(PHP_VERSION, JOOMLA_MINIMUM_PHP, '<'))
{
	die(sprintf("You have PHP %s, but you need to use PHP %s or higher.", PHP_VERSION, JOOMLA_MINIMUM_PHP));
}

// Saves the start time and memory usage.
$startTime = microtime(1);
$startMem  = memory_get_usage();

/**
 * Constant that is checked in included files to prevent direct access.
 * define() is used in the entry folder rather than "const" to not error for PHP 5.2 and lower
 */
define('_JEXEC', 1);

define('JPATH_BASE', __DIR__);

require_once JPATH_BASE . '/includes/override.php';

// Mark afterLoad in the profiler.
JDEBUG ? JProfiler::getInstance('Application')->setStart($startTime, $startMem)->mark('afterLoad') : null;

// Instantiate the application.
$app = JFactory::getApplication('sellacious');

// Execute the application.
$app->execute();
