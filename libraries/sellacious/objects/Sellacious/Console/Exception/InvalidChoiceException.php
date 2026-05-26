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

use Throwable;
use UnexpectedValueException;

defined('_JEXEC') or die;

/**
 * Exception to be raised when user responds with an invalid choice during a CLI prompt
 *
 * @since   2.5.5
 */
class InvalidChoiceException extends UnexpectedValueException
{
	/**
	 * The actual entered value which was deemed invalid
	 *
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	private string $value;

	/**
	 * Constructor
	 *
	 * @param   string      $value
	 * @param   string      $message
	 * @param   int         $code
	 * @param   ?Throwable  $previous
	 *
	 * @since   2.5.5
	 */
	public function __construct($value, $message = '', $code = 0, Throwable $previous = null)
	{
		$this->value = $value;

		parent::__construct($message, $code, $previous);
	}

	/**
	 * Get the entered value
	 *
	 * @return  string
	 *
	 * @since   2.5.5
	 */
	public function getValue(): string
	{
		return $this->value;
	}
}
