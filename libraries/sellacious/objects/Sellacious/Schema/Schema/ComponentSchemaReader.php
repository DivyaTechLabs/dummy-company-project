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
class ComponentSchemaReader extends AbstractSchemaReader
{
	/**
	 * Get the path to schema file for current extension
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getSchemaPath(): string
	{
		return JPATH_ADMINISTRATOR . "/components/$this->name/schema/structure.xml";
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
		$manifest = JPATH_ADMINISTRATOR . '/components/' . $this->name . '/' . substr($this->name, 4) . '.xml';

		if (file_exists($manifest))
		{
			$xml = simplexml_load_file($manifest);

			if ($xml && isset($xml->install->sql->file))
			{
				return JPATH_ADMINISTRATOR . '/components/' . $this->name . '/' . $xml->install->sql->file;
			}
		}

		return '';
	}
}
