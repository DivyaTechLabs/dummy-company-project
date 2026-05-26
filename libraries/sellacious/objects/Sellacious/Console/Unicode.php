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
 * Prints some unicode symbols to the CLI console
 *
 * @since   2.5.5
 */
class Unicode
{
	public const CHECK_MARK = "\u{2713}";
	public const CROSS_MARK = "\u{2717}";

	public const INFO = "\u{2139}";         // ℹ️ Info symbol
	public const WARNING = "\u{26A0}";      // ⚠️ Warning symbol
	public const ERROR = "\u{274C}";        // ❌ Error symbol

	public const RIGHT_ARROW = "\u{2192}";  // → Right arrow
	public const LEFT_ARROW = "\u{2190}";   // ← Left arrow
	public const UP_ARROW = "\u{2191}";     // ↑ Up arrow
	public const DOWN_ARROW = "\u{2193}";   // ↓ Down arrow

	public const STAR = "\u{2605}";         // ★ Star
	public const HEART = "\u{2764}";        // ❤️ Heart
	public const THUMBS_UP = "\u{1F44D}";   // 👍 Thumbs up
	public const THUMBS_DOWN = "\u{1F44E}"; // 👎 Thumbs down
}
