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

/**
 * Class to support text formatting for CLI console output
 *
 * @since   2.5.5
 */
class Formatter
{
	const FORMAT_NONE = 0;
	const FORMAT_BOLD = 1 << 0;
	const FORMAT_UNDERLINE = 1 << 1;
	const FORMAT_REVERSED = 1 << 2;
	const FORMAT_BLINK = 1 << 3;
	const FORMAT_DIM = 1 << 4;
	const FORMAT_ITALIC = 1 << 5;
	const FORMAT_HIDDEN = 1 << 6;
	const FORMAT_CROSSED_OUT = 1 << 7;

	const FORMAT_COLOR_BLACK = 1 << 11;
	const FORMAT_COLOR_RED = 1 << 12;
	const FORMAT_COLOR_GREEN = 1 << 13;
	const FORMAT_COLOR_YELLOW = 1 << 14;
	const FORMAT_COLOR_BLUE = 1 << 15;
	const FORMAT_COLOR_MAGENTA = 1 << 16;
	const FORMAT_COLOR_CYAN = 1 << 17;
	const FORMAT_COLOR_WHITE = 1 << 18;

	const FORMAT_BG_BLACK = 1 << 21;
	const FORMAT_BG_RED = 1 << 22;
	const FORMAT_BG_GREEN = 1 << 23;
	const FORMAT_BG_YELLOW = 1 << 24;
	const FORMAT_BG_BLUE = 1 << 25;
	const FORMAT_BG_MAGENTA = 1 << 26;
	const FORMAT_BG_CYAN = 1 << 27;
	const FORMAT_BG_WHITE = 1 << 28;

	/**
	 * Method to format the given text using the given format code(s)
	 * Use binary OR operator to combine multiple format styles
	 *
	 * @param   string  $message
	 * @param   int     $format
	 *
	 * @return  string
	 *
	 * @since   2.5.5
	 */
	public static function format(string $message, int $format = self::FORMAT_NONE): string
	{
		$codes = [];

		self::applyTextAttributes($format, $codes);

		self::applyForegroundColor($format, $codes);

		self::applyBackgroundColor($format, $codes);

		if ($codes)
		{
			$formatCode = implode(';', $codes);

			return "\033[{$formatCode}m$message\033[0m";
		}

		return $message;
	}

	/**
	 * Get the text formatting codes from given format code
	 *
	 * @param   int    $format
	 * @param   array  &$codes
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	protected static function applyTextAttributes(int $format, array &$codes)
	{
		if ($format & self::FORMAT_BOLD)
		{
			$codes[] = '1';
		}
		if ($format & self::FORMAT_DIM)
		{
			$codes[] = '2';
		}
		if ($format & self::FORMAT_ITALIC)
		{
			$codes[] = '3';
		}
		if ($format & self::FORMAT_UNDERLINE)
		{
			$codes[] = '4';
		}
		if ($format & self::FORMAT_BLINK)
		{
			$codes[] = '5';
		}
		if ($format & self::FORMAT_REVERSED)
		{
			$codes[] = '7';
		}
		if ($format & self::FORMAT_HIDDEN)
		{
			$codes[] = '8';
		}
		if ($format & self::FORMAT_CROSSED_OUT)
		{
			$codes[] = '9';
		}
	}

	/**
	 * Apply the text color formatting codes from given format code
	 *
	 * @param   int    $format
	 * @param   array  &$codes
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	protected static function applyForegroundColor(int $format, array &$codes)
	{
		if ($format & self::FORMAT_COLOR_BLACK)
		{
			$codes[] = '30';
		}
		elseif ($format & self::FORMAT_COLOR_RED)
		{
			$codes[] = '31';
		}
		elseif ($format & self::FORMAT_COLOR_GREEN)
		{
			$codes[] = '32';
		}
		elseif ($format & self::FORMAT_COLOR_YELLOW)
		{
			$codes[] = '33';
		}
		elseif ($format & self::FORMAT_COLOR_BLUE)
		{
			$codes[] = '34';
		}
		elseif ($format & self::FORMAT_COLOR_MAGENTA)
		{
			$codes[] = '35';
		}
		elseif ($format & self::FORMAT_COLOR_CYAN)
		{
			$codes[] = '36';
		}
		elseif ($format & self::FORMAT_COLOR_WHITE)
		{
			$codes[] = '37';
		}
	}

	/**
	 * Apply the background color formatting codes from given format code
	 *
	 * @param   int    $format
	 * @param   array  &$codes
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	protected static function applyBackgroundColor(int $format, array &$codes)
	{
		if ($format & self::FORMAT_BG_BLACK)
		{
			$codes[] = '40';
		}
		elseif ($format & self::FORMAT_BG_RED)
		{
			$codes[] = '41';
		}
		elseif ($format & self::FORMAT_BG_GREEN)
		{
			$codes[] = '42';
		}
		elseif ($format & self::FORMAT_BG_YELLOW)
		{
			$codes[] = '43';
		}
		elseif ($format & self::FORMAT_BG_BLUE)
		{
			$codes[] = '44';
		}
		elseif ($format & self::FORMAT_BG_MAGENTA)
		{
			$codes[] = '45';
		}
		elseif ($format & self::FORMAT_BG_CYAN)
		{
			$codes[] = '46';
		}
		elseif ($format & self::FORMAT_BG_WHITE)
		{
			$codes[] = '47';
		}
	}
}
