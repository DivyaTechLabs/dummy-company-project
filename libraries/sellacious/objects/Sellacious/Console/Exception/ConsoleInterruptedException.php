<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Console\Exception;

use UnexpectedValueException;

defined('_JEXEC') or die;

/**
 * Exception to be raised when user responds with exit "x" during a CLI prompt
 *
 * @since   2.5.5
 */
class ConsoleInterruptedException extends UnexpectedValueException
{
}
