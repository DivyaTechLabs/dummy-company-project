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
 * Extension package builder for Library
 *
 * @since   1.5.2
 */
class SellaciousBuildLibrary extends SellaciousBuild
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
		if (substr($name, 0, 4) != 'lib_')
		{
			$name = 'lib_' . $name;
		}

		$manifest = 'administrator/manifests/libraries/' . str_replace('lib_', '', $name) . '.xml';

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
		// Loop through all elements and get list of files and folders
		foreach ($this->xml->files as $eFiles)
		{
			$nodes  = $eFiles->children();
			$srcDir = 'libraries/' . $this->xml->libraryname;
			$dstDir = (string) $eFiles['folder'];

			if (count($nodes))
			{
				foreach ($nodes as $node)
				{
					$this->addFile($srcDir . '/' . $node, $dstDir . '/' . $node);
				}
			}
			else
			{
				$this->addFile($srcDir, $dstDir);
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

		// Language files
		if ($this->xml->languages)
		{
			foreach ($this->xml->languages as $language)
			{
				$folder = (string) $language['folder'];

				foreach ($language->language as $lang)
				{
					$this->addFile('language/' . $lang['tag'] . '/' . basename($lang), ($folder ? $folder . '/'  . $lang : (string) $lang));
				}
			}
		}

		// Manifest file
		$this->addFile($this->manifest, basename($this->manifest));

		// Install script file
		$this->addScriptFile('administrator/manifests/files/' . str_replace('files_', '', $this->name));

		return true;
	}
}
