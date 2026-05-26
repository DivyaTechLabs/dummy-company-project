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
class SellaciousBuildQuickStart extends SellaciousBuild
{
	/**
	 * Add any top level directory/file here without any leading or trailing slash
	 *
	 * @var   string[]
	 *
	 * @since   1.5.2
	 */
	public $contents = array(
		'administrator'    => 'administrator',
		'bin'              => 'bin',
		'cli'              => 'cli',
		'components'       => 'components',
		'images'           => 'images',
		'includes'         => 'includes',
		'installation'     => 'installation',
		'language'         => 'language',
		'layouts'          => 'layouts',
		'libraries'        => 'libraries',
		'media'            => 'media',
		'modules'          => 'modules',
		'plugins'          => 'plugins',
		'sellacious'       => 'sellacious',
		'templates'        => 'templates',
		'htaccess.txt'     => 'htaccess.txt',
		'index.php'        => 'index.php',
		'LICENSE.txt'      => 'LICENSE.txt',
		'JOOMLA.txt'       => 'README.txt',
		'robots.txt.dist'  => 'robots.txt.dist',
		'web.config.txt'   => 'web.config.txt',
		'cache/index.html' => 'cache/index.html',
		'tmp/index.html'   => 'tmp/index.html',
	);

	/**
	 * SellaciousBuild constructor.
	 *
	 * @param   string  $name  The extension name
	 *
	 * @since   1.5.2
	 */
	public function __construct($name)
	{
		BuildHelper::prompt();
		BuildHelper::prompt("Preparing build of $name...");

		foreach ($this->contents as $src => $des)
		{
			if (!file_exists(JPATH_ROOT . '/' . $src))
			{
				BuildHelper::prompt("ERROR: Quickstart source file/directory not found: $src");

				return;
			}
		}

		$this->name = $name;

		$this->setLocation();
	}

	/**
	 * Build the the source files in the appropriate folder structure to be packaged together
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	public function build()
	{
		if (!$this->name)
		{
			BuildHelper::prompt("ERROR: Cannot build quickstart package archive. Invalid build parameters given.");

			return false;
		}

		$this->cleanup();

		BuildHelper::prompt("Preparing list of source files to be copied: $this->name.");

		try
		{
			if (!$this->populateFilesList())
			{
				BuildHelper::prompt("ERROR: Could not list source files to be copied: $this->name.");

				return false;
			}
		}
		catch (Exception $e)
		{
			BuildHelper::prompt($e->getMessage());

			return false;
		}

		if (!$this->files)
		{
			BuildHelper::prompt("ERROR: No files found for the extension archive: $this->name.");

			return false;
		}

		BuildHelper::prompt('Packing up source files into ZIP archive as ' . basename($this->source) . ': ' . $this->name . '.');

		if (!$this->createArchive())
		{
			BuildHelper::prompt("ERROR: Failed to pack up source files into a ZIP archive: $this->name.");

			return false;
		}

		return true;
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
		foreach ($this->contents as $src => $content)
		{
			$this->addFile($src, $content);
		}

		return true;
	}

	/**
	 * Updates copyright and version information in files
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	protected function updateFiles()
	{
		// For a quickStart package we do not modify anything

		return true;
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
