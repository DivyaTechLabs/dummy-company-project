<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Builder;

use Sellacious\Schema\Schema\AbstractSchemaReader;
use Sellacious\Schema\Schema\ComponentSchemaReader;
use Sellacious\Schema\Schema\JoomlaSchemaReader;
use Sellacious\Schema\Schema\ModuleSchemaReader;
use Sellacious\Schema\Schema\PluginSchemaReader;
use Sellacious\Schema\SchemaHelper;

/**
 * Main schema generation class
 *
 * @since   2.6.0
 */
class SchemaBuilder
{
	/**
	 * Method to generate table schemas for all installed extensions
	 *
	 * @return  array<?string>
	 *
	 * @since   2.6.0
	 */
	public function generate()
	{
		$extensions = SchemaHelper::getExtensions(['component', 'module', 'plugin']);
		$paths      = [];

		foreach ($extensions as $extension)
		{
			if ($extension->type === 'component')
			{
				$paths[$extension->element] = $this->processExtension(new ComponentSchemaReader($extension->element));
			}
			elseif ($extension->type === 'module')
			{
				$paths[$extension->element] = $this->processExtension(new ModuleSchemaReader($extension->element, $extension->client));
			}
			elseif ($extension->type === 'plugin')
			{
				$name = 'plg_' . $extension->folder . '_' . $extension->element;

				$paths[$name] = $this->processExtension(new PluginSchemaReader($extension->element, $extension->folder));
			}
		}

		$paths[] = $this->processExtension(new JoomlaSchemaReader);

		return $paths;
	}

	/**
	 * Method to rebuild the schema manifest for given schema object
	 *
	 * @param   AbstractSchemaReader  $eSchema
	 *
	 * @return  ?string
	 *
	 * @since   2.6.0
	 */
	public function processExtension($eSchema): ?string
	{
		$schemas = $eSchema->readInstalled()->getSchema();

		if ($schemas)
		{
			$writer = new SchemaWriter;

			foreach ($schemas as $schema)
			{
				$writer->addTable($schema);
			}

			$path = $eSchema->getSchemaPath();

			$writer->write($path);

			return $path;
		}

		return null;
	}
}
