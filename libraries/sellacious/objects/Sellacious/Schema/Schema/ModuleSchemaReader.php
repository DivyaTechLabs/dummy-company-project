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
class ModuleSchemaReader extends AbstractSchemaReader
{
	/**
	 * The module client name (site, administrator, sellacious)
	 *
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected string $client;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 * @param   string  $client
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $name, string $client)
	{
		parent::__construct($name);

		$this->client = $client;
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
		return $this->getClientPath() . "/modules/$this->name/schema/structure.xml";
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
		$path     = $this->getClientPath();
		$manifest = "$path/modules/$this->name/$this->name.xml";

		if (file_exists($manifest))
		{
			$xml = simplexml_load_file($manifest);

			if ($xml && isset($xml->install->sql->file))
			{
				return "$path/modules/$this->name/{$xml->install->sql->file}";
			}
		}

		return '';
	}

	/**
	 * Method to get the module's client path
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getClientPath(): string
	{
		return $this->client === 'administrator' ? JPATH_ADMINISTRATOR : ($this->client === 'sellacious' ? JPATH_SELLACIOUS : JPATH_SITE);
	}
}
