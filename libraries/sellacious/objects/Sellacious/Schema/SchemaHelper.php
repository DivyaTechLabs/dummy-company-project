<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema;

use Sellacious\Schema\Schema\AbstractSchemaReader;
use Sellacious\Schema\Schema\ComponentSchemaReader;
use Sellacious\Schema\Schema\JoomlaSchemaReader;
use Sellacious\Schema\Schema\ModuleSchemaReader;
use Sellacious\Schema\Schema\PluginSchemaReader;
use Sellacious\Schema\Sync\Patch\TablePatch;
use Sellacious\Schema\Sync\Patch\TablePatchSql;
use Sellacious\Schema\Viewer\PatchViewer;
use Joomla\CMS\Factory;
use stdClass;

/**
 * Schema helper class
 *
 * @since   2.6.0
 */
class SchemaHelper
{
	/**
	 * Get installed extension
	 *
	 * @param   string[]  $types
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.6.0
	 */
	public static function getExtensions(array $types): array
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.extension_id, a.element, a.client_id, a.folder, a.type, LOWER(a.name) AS name')
			->from($db->qn('#__extensions', 'a'))
			->order('a.name');

		// Exclude joomla core extensions
		$query->where('a.extension_id >= 10000');

		if ($types)
		{
			$query->where('a.type IN (' . implode(', ', $db->q($types)) . ')');
		}

		$extensions = (array) $db->setQuery($query)->loadObjectList();

		foreach ($extensions as $extension)
		{
			$extension->client = $extension->client_id == 2 ? 'sellacious' : ($extension->client_id == 1 ? 'administrator' : 'site');
		}

		return $extensions;
	}

	/**
	 * Get an extension record
	 *
	 * @param   int  $extId
	 *
	 * @return  ?stdClass
	 *
	 * @since   2.6.0
	 */
	public static function getExtension(int $extId)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.extension_id, a.element, a.client_id, a.folder, a.type, LOWER(a.name) AS name')
			->from($db->qn('#__extensions', 'a'))
			->where('a.extension_id = ' . $extId);

		$extension = $db->setQuery($query)->loadObject();

		if ($extension)
		{
			$extension->client = $extension->client_id == 2 ? 'sellacious' : ($extension->client_id == 1 ? 'administrator' : 'site');
		}

		return $extension;
	}

	/**
	 * Get the joomla cms extension record
	 *
	 * @return  ?stdClass
	 *
	 * @since   2.6.0
	 */
	public static function getCmsExtension(): ?stdClass
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.extension_id, a.element, a.client_id, a.folder, a.type, LOWER(a.name) AS name')
			->from($db->qn('#__extensions', 'a'));

		$query->where('a.type = ' . $db->q('file'))->where('a.element = ' . $db->q('joomla'));

		$extension = $db->setQuery($query)->loadObject();

		if ($extension)
		{
			$extension->client = $extension->client_id == 2 ? 'sellacious' : ($extension->client_id == 1 ? 'administrator' : 'site');
		}

		return $extension;
	}

	/**
	 * Get the schema reader instance for given extension
	 *
	 * @param   stdClass  $extension
	 *
	 * @return  AbstractSchemaReader
	 *
	 * @since   2.6.0
	 */
	public static function getSchemaReader(stdClass $extension)
	{
		if ($extension->type === 'component')
		{
			$reader = new ComponentSchemaReader($extension->element);
		}
		elseif ($extension->type === 'module')
		{
			$reader = new ModuleSchemaReader($extension->element, $extension->client);
		}
		elseif ($extension->type === 'plugin')
		{
			$reader = new PluginSchemaReader($extension->element, $extension->folder);
		}
		else
		{
			$reader = new JoomlaSchemaReader;
		}

		return $reader;
	}

	/**
	 * Render patches in the specified tabular format
	 *
	 * @param   TablePatch[]  $patches
	 *
	 * @return  array
	 *
	 * @since   2.6.0
	 */
	public static function renderPatches(array $patches): array
	{
		$rows = [];

		foreach ($patches as $patch)
		{
			$viewer = new PatchViewer($patch);

			$rows[] = $viewer->render();
		}

		return array_reduce($rows, 'array_merge', []);
	}

	/**
	 * Run the patches update query to update the database
	 *
	 * @param   TablePatch[]  $patches
	 * @param   bool          $safe
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public static function applyPatches(array $patches, bool $safe = true)
	{
		$dbo     = Factory::getDbo();
		$patcher = new TablePatchSql;

		foreach ($patches as $patch)
		{
			$statements = $patcher->generate($patch, $safe);

			foreach ($statements as $statement)
			{
				$dbo->setQuery($statement)->execute();
			}
		}
	}

	/**
	 * Parse installation SQL file to get table names
	 *
	 * @return  string[]
	 *
	 * @since   2.6.0
	 */
	public static function getTablesFromInstallSql(string $path): array
	{
		if ($path && file_exists($path))
		{
			preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`([^`]+)`/i', file_get_contents($path), $matches);

			return $matches[1] ?? [];
		}

		return [];
	}
}
