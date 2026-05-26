<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Schema;

/**
 * Class to get the table and schema list for an installed extension
 *
 * @since   2.6.0
 */
class PluginSchemaReader extends AbstractSchemaReader
{
	/**
	 * The plugin group name
	 *
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected string $group;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 * @param   string  $group
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $name, string $group)
	{
		parent::__construct($name);

		$this->group = $group;
	}

	/**
	 * Get the path to schema file for current extension
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getSchemaPath(): string
	{
		return JPATH_PLUGINS . "/$this->group/$this->name" . '/schema/structure.xml';
	}

	/**
	 * Get the installation sql file path for auto-detection
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getInstallSqlPath(): string
	{
		$manifest = JPATH_PLUGINS . "/$this->group/$this->name" . "/$this->name.xml";

		if (file_exists($manifest))
		{
			$xml = simplexml_load_file($manifest);

			if ($xml && isset($xml->install->sql->file))
			{
				return JPATH_PLUGINS . "/$this->group/$this->name" . "/{$xml->install->sql->file}";
			}
		}

		return '';
	}
}
