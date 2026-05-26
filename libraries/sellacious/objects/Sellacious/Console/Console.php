<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Console;

use Sellacious\Console\Exception\ConsoleInterruptedException;
use Sellacious\Console\Exception\InvalidChoiceException;

/**
 * Class to handle interaction with the CLI console
 *
 * @since   2.5.5
 */
class Console
{
	/**
	 * Method to ask the user for confirmation with a prompt message
	 *
	 * Response: 'Y' = True, 'N' = False, None = Null
	 *
	 * @param   string  $message
	 * @param   ?bool   $default
	 *
	 * @return  ?bool
	 *
	 * @throws  InvalidChoiceException|ConsoleInterruptedException
	 *
	 * @since   2.5.5
	 */
	public static function confirm(string $message, ?bool $default = null): ?bool
	{
		static::out($message);

		$input = static::in();

		if ($input === '')
		{
			return $default;
		}

		$answer = strtoupper($input);

		if ($answer === 'Y' || $answer === 'YES')
		{
			return true;
		}

		if ($answer === 'N' || $answer === 'NO')
		{
			return false;
		}

		if ($answer === 'X')
		{
			throw new ConsoleInterruptedException('User requested exit.');
		}

		throw new InvalidChoiceException($answer, 'Invalid input response by user.');
	}

	/**
	 * Method to ask the user for confirmation with a prompt message,
	 * and keep asking until user enters a valid response.
	 *
	 * This can return a boolean (input 'Y'/'N'), null (input '') or raise an exit signal (input 'X')
	 *
	 * Response: 'Y' = True, 'N' = False, None = Null
	 *
	 * @param   string  $message
	 * @param   ?bool   $default
	 *
	 * @return  ?bool
	 *
	 * @throws  ConsoleInterruptedException
	 *
	 * @since   2.5.5
	 */
	public static function confirmEnsure(string $message, ?bool $default = null): ?bool
	{
		while (true)
		{
			try
			{
				return Console::confirm($message, $default);
			}
			catch (InvalidChoiceException $e)
			{
				// Ignore, ask again
				Console::out(Formatter::format(Unicode::CROSS_MARK . ' Invalid choice: ', Formatter::FORMAT_COLOR_RED));
				Console::out(Formatter::format($e->getValue() . PHP_EOL, Formatter::FORMAT_COLOR_BLUE | Formatter::FORMAT_BOLD));
			}
		}
	}

	/**
	 * Prints a text to the CLI console
	 *
	 * @param   string  $message
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	public static function out(string $message)
	{
		echo $message;
	}

	/**
	 * Reads a text input from the CLI console
	 *
	 * @return  string
	 *
	 * @since   2.5.5
	 */
	public static function in(): string
	{
		return trim(fgets(STDIN));
	}
}
