<?php
/**
 * @version     2.6.2
 * @package     Sellacious.Cli
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Distyman\Database\DatabaseExporter;

use Joomla\Filesystem\Folder;

/**
 * Export configuration read/write utility
 *
 * @package  Distyman\Database\DatabaseExporter
 *
 * @since   2.5.5
 */
class ExportConfiguration
{
	/**
	 * The configuration file absolute path
	 *
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	private string $filename;

	/**
	 * Constructor
	 *
	 * @param   string  $filename
	 *
	 * @since   2.5.5
	 */
	public function __construct(string $filename)
	{
		$this->filename = $filename;
	}

	/**
	 * Save the configuration with provided values
	 *
	 * @param   array<string, bool>  $preferences
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	public function save(array $preferences)
	{
		$dir = dirname($this->filename);

		if (!is_dir($dir))
		{
			Folder::create($dir);
		}

		file_put_contents($this->filename, json_encode($preferences, JSON_PRETTY_PRINT));
	}

	/**
	 * Read the configuration from the config file
	 *
	 * @return  array<string, bool>
	 *
	 * @since   2.5.5
	 */
	public function load(): array
	{
		if (file_exists($this->filename))
		{
			$params = json_decode(file_get_contents($this->filename), true);

			return is_array($params) ? $params : [];
		}

		return [];
	}
}
