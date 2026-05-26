<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Sync\Compare;

use Sellacious\Schema\SchemaHelper;
use Sellacious\Schema\Sync\Patch\TablePatch;
use stdClass;

/**
 * Schema comparison between two set of tables
 *
 * @since   2.6.0
 */
class SchemaComparator
{
	/**
	 * The list if identified differences
	 *
	 * @var   TablePatch[]
	 *
	 * @since   2.6.0
	 */
	protected array $patches = [];

	/**
	 * Method to compare the entire available schema set
	 *
	 * @return  TablePatch[]
	 *
	 * @since   2.6.0
	 */
	public function compare()
	{
		$this->patches = [];

		$extensions = SchemaHelper::getExtensions(['component', 'module', 'plugin']);

		foreach ($extensions as $extension)
		{
			$this->patches += $this->schemaCompare($extension);
		}

		$cms = SchemaHelper::getCmsExtension();

		if ($cms)
		{
			$this->patches += $this->schemaCompare($cms);
		}

		return $this->patches;
	}

	/**
	 * Compare the schema for given extension
	 *
	 * @param   stdClass  $extension
	 *
	 * @return  TablePatch[]
	 *
	 * @since   2.6.0
	 */
	public function schemaCompare(stdClass $extension)
	{
		$patches = [];
		$reader  = SchemaHelper::getSchemaReader($extension);
		$bSchema = $reader->readXml()->getSchema();

		if ($bSchema)
		{
			$cSchema = $reader->readInstalled()->getSchema();

			foreach ($bSchema as $name => $bTable)
			{
				$cTable     = $cSchema[$name] ?? null;
				$comparator = new TableComparator($extension->name, $bTable, $cTable);
				$patch      = $comparator->compare();

				if (count($patch))
				{
					$patches[$name] = $patch;
				}
			}
		}

		return $patches;
	}
}
