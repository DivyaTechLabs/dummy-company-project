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
 * Extension package builder for Plugin
 *
 * @since   1.5.2
 */
class SellaciousBuildPlugin extends SellaciousBuild
{
	/**
	 * The plugin group name
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $group;

	/**
	 * The plugin full name name (plg_abc_xyz)
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $shortName;

	/**
	 * SellaciousBuild constructor.
	 *
	 * @param   string  $name   The plugin name
	 * @param   string  $group  The plugin group
	 *
	 * @since   1.5.2
	 */
	public function __construct($name, $group)
	{
		$shortName = $name;
		$name      = "plg_{$group}_{$name}";
		$manifest  = 'plugins/' . $group . '/' . $shortName . '/' . $shortName . '.xml';

		parent::__construct($name, $manifest);

		if ($this->name)
		{
			$this->group     = $group;
			$this->shortName = $shortName;
		}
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
			$srcDir = 'plugins/' . $this->group . '/' . $this->shortName;

			foreach ($file->children() as $node)
			{
				$this->addFile($srcDir . '/' . $node, (string) $node);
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
					$this->addFile('language/' . $lang['tag'] . '/' . basename($lang), ($folder ? $folder . '/' . $lang : (string) $lang));
				}
			}
		}

		// Manifest file
		$this->addFile($this->manifest, basename($this->manifest));

		// Install script file @todo: this file location is unknown so far

		return true;
	}
}
