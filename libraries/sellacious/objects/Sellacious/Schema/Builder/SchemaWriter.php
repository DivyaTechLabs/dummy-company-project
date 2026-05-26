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

use Joomla\CMS\Filesystem\Path;
use Sellacious\Schema\Schema\TableSchema;
use DOMDocument;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use SimpleXMLElement;

/**
 * Write schema definitions to XML file for an extension
 *
 * @since   2.6.0
 */
class SchemaWriter
{
	/**
	 * @var   SimpleXMLElement
	 *
	 * @since   2.6.0
	 */
	protected SimpleXMLElement $xml;

	/**
	 * Constructor
	 *
	 * @since   2.6.0
	 */
	public function __construct()
	{
		$this->xml = new SimpleXMLElement('<schema></schema>');
	}

	/**
	 * Add a table schema definition
	 *
	 * @param   TableSchema  $schema
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	public function addTable(TableSchema $schema)
	{
		$tNode = $this->xml->addChild('table');

		$tNode->addAttribute('name', $schema->name);
		$tNode->addAttribute('engine', $schema->engine);
		$tNode->addAttribute('charset', $schema->charset);
		$tNode->addAttribute('collation', $schema->collation);

		if ($schema->comment)
		{
			$tNode->addAttribute('comment', $schema->comment);
		}

		foreach ($schema->columns as $column)
		{
			$colNode = $tNode->addChild('column');

			$colNode->addAttribute('name', $column['name']);
			$colNode->addAttribute('type', $column['type']);

			if (stripos($column['extra'], 'AUTO_INCREMENT') === false)
			{
				if ($column['null'])
				{
					$colNode->addAttribute('null', 'true');

					if ($column['default'] === null)
					{
						$colNode->addAttribute('default', 'NULL');
					}
				}
			}

			if ($column['default'] !== null)
			{
				$colNode->addAttribute('default', (string) $column['default']);
			}

			if ($column['extra'])
			{
				$colNode->addAttribute('extra', $column['extra']);
			}

			if ($column['comment'])
			{
				$colNode->addAttribute('comment', $column['comment']);
			}
		}

		foreach ($schema->indexes as $index)
		{
			$indexNode = $tNode->addChild('index');

			$indexNode->addAttribute('name', $index['name']);

			if ($index['unique'])
			{
				$indexNode->addAttribute('unique', 'true');
			}

			$indexNode->addAttribute('type', $index['type']);

			foreach ($index['column'] as $col)
			{
				$indexNode->addChild('column', $col);
			}
		}
	}

	/**
	 * Write schema data to the specified output file
	 *
	 * @param   string  $path  Output file path
	 *
	 * @return  bool
	 *
	 * @since   2.6.0
	 */
	public function write(string $path)
	{
		if (!$this->xml->table)
		{
			return false;
		}

		if (!Folder::exists(dirname($path)))
		{
			Folder::create(dirname($path));
		}

		$this->xml['xmlns:xsi']                     = 'http://www.w3.org/2001/XMLSchema-instance';
		$this->xml['xsi:noNamespaceSchemaLocation'] = $this->getXsdPath($path);
		$this->xml['version']                       = '2.6.0';

		$dom = new DOMDocument('1.0', 'UTF-8');

		$dom->preserveWhiteSpace = false;
		$dom->formatOutput       = true;

		$dom->loadXML($this->xml->asXML());

		$formattedXml = preg_replace_callback('/^ +/m', fn($matches) => str_repeat("\t", floor(strlen($matches[0]) / 2)), $dom->saveXML());

		return File::write($path, $formattedXml);
	}

	/**
	 * Generate the relative path to XSD schema definition file
	 *
	 * @param   string  $path
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getXsdPath(string $path)
	{
		$from = Path::clean($path, '/');
		$to   = Path::clean(JPATH_SELLACIOUS . '/schema/schema.xsd', '/');

		$from = explode('/', $from);
		$to   = explode('/', $to);

		while (isset($from[0], $to[0]) && $from[0] === $to[0])
		{
			array_shift($from);
			array_shift($to);
		}

		return str_repeat('../', count($from) - 1) . implode('/', $to);
	}
}
