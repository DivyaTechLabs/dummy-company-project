<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Exception;

// no direct access.
defined('_JEXEC') or die;

use Exception;

/**
 * Sellacious Cache storage not initialized
 *
 * @since  2.4.0
 */
class CacheStorageNotInitializedException extends Exception
{
}
