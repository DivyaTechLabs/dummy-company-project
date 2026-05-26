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
 * Extension package builder for File
 *
 * @since   1.5.2
 */
class SellaciousBuildFile extends SellaciousBuild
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
		if (substr($name, 0, 6) != 'files_')
		{
			$name = 'files_' . $name;
		}

		$manifest = 'administrator/manifests/files/' . str_replace('files_', '', $name) . '.xml';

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
		foreach ($this->xml->fileset->files as $eFiles)
		{
			$nodes  = $eFiles->children();
			$srcDir = (string) $eFiles['target'];
			$dstDir = (string) $eFiles['folder'];

			if (count($nodes))
			{
				// Loop through all elements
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

		// Language files
		if ($this->xml->languages)
		{
			foreach ($this->xml->languages as $language)
			{
				$folder = (string) $language['folder'];

				foreach ($language->language as $lang)
				{
					$this->addFile('language/' . $lang['tag'] . '/' . basename($lang), ($folder ? $folder . '/' . $lang : (string) $lang));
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
