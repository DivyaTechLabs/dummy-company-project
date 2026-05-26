<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access.
namespace Sellacious\Media\Parser;

use JDatabaseIterator;
use JFile;
use Joomla\Utilities\ArrayHelper;
use JPath;
use stdClass;

defined('_JEXEC') or die;

/**
 * Parse media for given paths on records
 *
 * @since   2.5.2
 */
abstract class AbstractPatternParser
{
	/**
	 * @var  array
	 *
	 * @since   2.5.2
	 */
	protected array $patterns;

	/**
	 * @var   array
	 *
	 * @since   2.5.2
	 */
	protected array $extensions = [];

	/**
	 * @param   array  $patterns
	 *
	 * @since   2.5.2
	 */
	public function __construct(array $patterns)
	{
		$this->patterns = $patterns;
	}

	/**
	 * Set the list of extensions which are allowed to be parsed and linked
	 *
	 * @param   array  $extensions
	 *
	 * @return  $this
	 *
	 * @since   2.5.2
	 */
	public function setAllowedExtensions(array $extensions): self
	{
		$this->extensions = $extensions;

		return $this;
	}

	/**
	 * Get list of all records for which we will attach new media if found
	 *
	 * @param   int  $offset
	 * @param   int  $limit
	 *
	 * @return  JDatabaseIterator
	 *
	 * @since   2.5.2
	 */
	abstract public function getRecords(int $offset = 0, int $limit = 0): JDatabaseIterator;

	/**
	 * Parse patterns using given record and provide list of valid paths
	 *
	 * @param   stdClass  $record
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	public function parse(stdClass $record): array
	{
		$values = $this->getShortcodeValues($record);

		return $this->parseSources($values);
	}

	/**
	 * Get list of shortcodes' values for given record
	 *
	 * @param   stdClass  $record
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	abstract protected function getShortcodeValues(stdClass $record): array;

	/**
	 * Parse and validate extensions for list of all sources path for given item
	 *
	 * @param   array  $values
	 *
	 * @return  string[]
	 *
	 * @since   2.5.2
	 */
	protected function parseSources(array $values): array
	{
		$parsedWithExt = [];

		foreach ($this->patterns as $path)
		{
			$path   = str_replace(DIRECTORY_SEPARATOR, '/', $path);
			$path   = rtrim($path, '/');
			$parsed = $this->parseSource(JPath::clean($path), $values);

			array_push($parsedWithExt, ...($this->parseAllowedExtensions($parsed)));
		}

		return $parsedWithExt;
	}

	/**
	 * Parse source path for given item
	 *
	 * @param   string  $path
	 * @param   array   $values
	 *
	 * @return  string
	 *
	 * @since   2.5.2
	 */
	protected function parseSource(string $path, array $values): string
	{
		preg_match_all('#%(.*?)%#i', strtolower($path), $matches, PREG_SET_ORDER);

		$required   = ArrayHelper::getColumn($matches, 1);
		$shortcodes = array_intersect(array_keys($values), $required);

		if (count($shortcodes))
		{
			foreach ($shortcodes as $shortcode)
			{
				$path = str_ireplace('%' . $shortcode . '%', $values[$shortcode] ?? '(?!.*)', $path);
			}
		}

		// Sure? if (strtoupper(JFile::stripExt(basename($path))) != '%RANDOM%')
		$path = str_ireplace('%RANDOM%', '*', $path);

		if (substr($path, -1) != '*' && strpos($path, '(?!.*)') === false && !JFile::getExt($path))
		{
			$path .= '.*';
		}

		return $path;
	}

	/**
	 * Parse path with respect to all allowed extensions
	 *
	 * @param   string  $path
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	public function parseAllowedExtensions(string $path): array
	{
		$path     = JPath::clean($path);
		$lastStar = strpos($path, '.*') !== false && strpos($path, '.*') === strlen($path) - 2;
		$lastDot  = strpos($path, '.') !== false && strpos($path, '.') === strlen($path) - 1;

		if (!$lastStar && !$lastDot)
		{
			return [$path];
		}
		elseif (count($this->extensions))
		{
			$paths = [];

			foreach ($this->extensions as $extension)
			{
				$paths[] = str_replace($lastStar ? '.*' : '.', '.' . $extension, $path);
			}

			return $paths;
		}
		else
		{
			return [str_replace($lastStar ? '.*' : '.', '', $path)];
		}
	}

	/**
	 * Get pattern that matches one from our allowed ones
	 *
	 * @param   string  $subject
	 *
	 * @return  string|null
	 *
	 * @since   2.5.2
	 */
	public function getMatchingPattern(string $subject): ?string
	{
		foreach ($this->patterns as $pattern)
		{
			// Replaced shortcodes and converted to regex so that it can be matched against
			$placeholder = preg_replace('/%[a-zA-Z0-9_]+/', '[a-zA-Z0-9-_]+', preg_quote($pattern, '/'));
			$placeholder =  "/^" . $placeholder . "$/";

			if (preg_match($placeholder, $subject))
			{
				return $pattern;
			}
		}

		return null;
	}
}
