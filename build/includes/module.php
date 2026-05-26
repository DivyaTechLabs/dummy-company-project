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
 * Extension package builder for Module
 *
 * @since   1.5.2
 */
class SellaciousBuildModule extends SellaciousBuild
{
	/**
	 * The module client id or name (0 = site, 1 = administrator, 2 = sellacious)
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $clientId;

	/**
	 * The module client base path
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $baseDir;

	/**
	 * SellaciousBuild constructor.
	 *
	 * @param   string  $name      The extension name
	 * @param   string  $clientId  The client application id or name
	 *
	 * @since   1.5.2
	 */
	public function __construct($name, $clientId)
	{
		if (substr($name, 0, 4) != 'mod_')
		{
			$name = 'mod_' . $name;
		}

		$paths = array(
			'0'             => '',
			'site'          => '',
			'1'             => 'administrator',
			'administrator' => 'administrator',
			'2'             => 'sellacious',
			'sellacious'    => 'sellacious',
		);

		if (isset($paths[$clientId]))
		{
			$this->baseDir = $paths[$clientId];
			$manifest      = ltrim($this->baseDir . '/modules/' . $name . '/' . $name . '.xml', '/');

			parent::__construct($name, $manifest);

			$this->clientId = $clientId;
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
			$srcDir = ltrim($this->baseDir . '/modules/' . $this->name, '/');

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

		// Manifest file
		$this->addFile($this->manifest, basename($this->manifest));

		// Install script file will be added after modification, it may have to execute the delete files routine upon install
		$this->addScriptFile(ltrim($this->baseDir . '/modules/' . $this->name, '/'));

		return true;
	}
}
