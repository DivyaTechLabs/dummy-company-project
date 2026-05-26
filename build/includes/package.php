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
 * Extension package builder for Package
 *
 * @since   1.5.2
 */
class SellaciousBuildPackage extends SellaciousBuild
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
		if (substr($name, 0, 4) != 'pkg_')
		{
			$name = 'pkg_' . $name;
		}

		$manifest = 'administrator/manifests/packages/' . $name . '.xml';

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
		foreach ($this->xml->files as $files)
		{
			foreach ($files as $file)
			{
				$item = new stdClass;

				$item->name   = (string) $file;
				$item->type   = (string) $file['type'];
				$item->id     = (string) $file['id'];
				$item->client = (string) $file['client'];
				$item->group  = (string) $file['group'];
				$item->folder = (string) $files['folder'];

				$extension = $this->getExtension($item);

				if ($extension)
				{
					$srcDir = $this->name . '/' . $item->folder;

					$extension->setParent($this);
					$extension->setLocation($srcDir, basename($item->name, '.zip'));

					if (!$extension->build())
					{
						BuildHelper::prompt('ERROR: Failed to pack extension "' . $item->name . '" for the package "' . $this->name . '". Skipping the package.');

						return false;
					}

					// Add file directly as this has no source map and already exists at working directory
					$this->addFile(null, $item->folder . '/' . $item->name);

					// Cleanup is necessary to exclude temporary files from being packed into the package.
					$extension->cleanup();
				}
			}
		}

		// Manifest file
		$this->addFile($this->manifest, basename($this->manifest));

		// Install script file will be added after modification, it may have to execute the delete files routine upon install
		$this->addScriptFile('administrator/manifests/packages/' . str_replace('pkg_', '', $this->name));

		return true;
	}

	/**
	 * Get the extension to be included in the package
	 *
	 * @param   stdClass  $item  The file node to identify the extension in the package manifest
	 *
	 * @return  SellaciousBuild
	 *
	 * @since   1.5.2
	 */
	protected function getExtension($item)
	{
		switch ($item->type)
		{
			case 'component':
				$extension = new SellaciousBuildComponent($item->id);
				break;
			case 'file':
				$extension = new SellaciousBuildFile($item->id);
				break;
			case 'library':
				$extension = new SellaciousBuildLibrary($item->id);
				break;
			case 'module':
				$extension = new SellaciousBuildModule($item->id, $item->client);
				break;
			case 'package':
				$extension = new SellaciousBuildPackage($item->id);
				break;
			case 'plugin':
				$extension = new SellaciousBuildPlugin($item->id, $item->group);
				break;
			case 'template':
				$extension = new SellaciousBuildTemplate($item->id);
				break;
			default:
				return null;
		}

		return $extension;
	}

	/**
	 * Creates a zip archive from the files
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	protected function createArchive()
	{
		if (parent::createArchive())
		{
			rename($this->source . '.zip', $this->source . '_v' . BuildHelper::$version->full . '.zip');

			return true;
		}

		return false;
	}
}
