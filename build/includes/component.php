<?php
/**
 * @version     1.5.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2017 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * Extension package builder for Component
 *
 * @since   1.5.2
 */
class SellaciousBuildComponent extends SellaciousBuild
{
	/**
	 * SellaciousBuild constructor.
	 *
	 * @param   string  $name  The extension name
	 *
	 * @since   1.5.2
	 */
	public function __construct($name)
	{
		if (substr($name, 0, 4) != 'com_')
		{
			$name = 'com_' . $name;
		}

		$manifest = 'administrator/components/' . $name . '/' . str_replace('com_', '', $name) . '.xml';

		parent::__construct($name, $manifest);
	}

	/**
	 * Prepare a list of files that needs to be copied from the source and packaged
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	public function populateFilesList()
	{
		// Site files
		foreach ($this->xml->files as $file)
		{
			$srcDir = 'components/' . $this->name;
			$dstDir = (string) $file['folder'] ?: 'site';

			foreach ($file->children() as $node)
			{
				$this->addFile($srcDir . '/' . $node, $dstDir . '/' . $node);
			}
		}

		// Administrator files
		foreach ($this->xml->administration->files as $file)
		{
			$srcDir = 'administrator/components/' . $this->name;
			$dstDir = (string) $file['folder'] ?: 'administrator';

			foreach ($file->children() as $node)
			{
				$this->addFile($srcDir . '/' . $node, $dstDir . '/' . $node);
			}
		}

		// Sellacious files
		if ($this->xml->sellacious->files)
		{
			foreach ($this->xml->sellacious->files as $file)
			{
				if ($dst = (string) $file['destination'])
				{
					$srcDir = 'sellacious/' . $dst;
				}
				else
				{
					$srcDir = 'sellacious/components/' . $this->name;
				}

				$dstDir = (string) $file['folder'] ?: 'sellacious';

				foreach ($file->children() as $node)
				{
					$this->addFile($srcDir . '/' . $node, $dstDir . '/' . $node);
				}
			}
		}

		// Media files
		if ($this->xml->media)
		{
			foreach ($this->xml->media as $file)
			{
				$srcDir = 'media/' . ((string) $file['destination'] ?: $this->name);
				$dstDir = (string) $file['folder'] ?: 'media';

				foreach ($file->children() as $node)
				{
					$this->addFile($srcDir . '/' . $node, $dstDir . '/' . $node);
				}
			}
		}

		// Layout files
		if ($this->xml->layouts)
		{
			foreach ($this->xml->layouts as $file)
			{
				$srcDir = 'layouts/' . ((string) $file['destination']);
				$dstDir = (string) $file['folder'] ?: 'layouts';

				foreach ($file->children() as $node)
				{
					$this->addFile($srcDir . '/' . $node, $dstDir . '/' . $node);
				}
			}
		}

		// Manifest file
		$this->addFile($this->manifest, basename($this->manifest));

		// Install script file
		$this->addScriptFile('administrator/components/' . $this->name);

		return true;
	}
}
