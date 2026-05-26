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
 * Base class for install package builder
 *
 * @since   1.5.2
 */
abstract class SellaciousBuild
{
	/**
	 * The new release version information for this extension
	 *
	 * @var   \stdClass
	 *
	 * @since   1.5.3
	 */
	protected $version = null;

	/**
	 * Name of the parent extension, usually a package
	 *
	 * @var   SellaciousBuild
	 *
	 * @since   1.5.2
	 */
	protected $parent;

	/**
	 * Name of the extension
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $name;

	/**
	 * The extension manifest file path (relative to site root)
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $manifest;

	/**
	 * The extension manifest xml
	 *
	 * @var   SimpleXMLElement
	 *
	 * @since   1.5.2
	 */
	protected $xml;

	/**
	 * The extension install script
	 *
	 * @var   SimpleXMLElement
	 *
	 * @since   1.5.2
	 */
	protected $script;

	/**
	 * The extension temporary working directory to prepare build (relative @see  $source)
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $location;

	/**
	 * The extension temporary working directory to prepare build (absolute @see  $location)
	 *
	 * @var   string
	 *
	 * @since   1.5.2
	 */
	protected $source;

	/**
	 * The files to be archived [destination => source]
	 * where destination is build-root relative and source is site-root relative
	 *
	 * @var   string[]
	 *
	 * @since   1.5.2
	 */
	protected $files = array();

	/**
	 * The files list which are included in this extension (including child extensions, for packages)
	 * where destination is build-root relative and source is site-root relative
	 *
	 * @var   string[]
	 *
	 * @since   1.5.2
	 */
	protected $index = array();

	/**
	 * The files that needs to be excluded from being archived
	 *
	 * @var   string[]
	 *
	 * @since   1.5.2
	 */
	protected $exclude = array('.DS_Store', 'thumbs.db', 'desktop.ini');

	/**
	 * SellaciousBuild constructor to initialize and prepare required parameters
	 *
	 * @param   string  $name      The extension name
	 * @param   string  $manifest  The extension manifest file
	 *
	 * @since   1.5.2
	 */
	public function __construct($name, $manifest)
	{
		BuildHelper::prompt();
		BuildHelper::prompt("Preparing build of $name...");

		if (!is_file(JPATH_ROOT . '/' . $manifest))
		{
			BuildHelper::prompt("ERROR: Manifest file not found for $name: $manifest.");

			return;
		}

		$xml = simplexml_load_file(JPATH_ROOT . '/' . $manifest);

		if (!$xml)
		{
			BuildHelper::prompt("ERROR: Could not parse manifest file for $name: $manifest.");

			return;
		}

		$this->version = $this->promptVersion($name, $xml);

		if (false === $this->version)
		{
			BuildHelper::prompt("ERROR: Unable to determine release version for $name: $manifest.");

			return;
		}

		$this->name     = $name;
		$this->manifest = $manifest;
		$this->xml      = $xml;

		$this->setLocation();
	}

	/**
	 * SellaciousBuild destructor to perform cleanup after the build has finished
	 *
	 * @since   1.5.2
	 */
	public function __destruct()
	{
		BuildHelper::prompt("Cleaning up working directory $this->name.");

		$this->cleanup();

		BuildHelper::prompt("Finished processing $this->name.");
		BuildHelper::prompt();
	}

	/**
	 * Set a parent extension reference binding for this extensions
	 *
	 * @param   SellaciousBuild  $extension  The parent extension buider object
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	public function setParent($extension)
	{
		$this->parent = $extension;
	}

	/**
	 * Prompt the CLI to ask for version information
	 *
	 * @param   string            $name      The extension name for which asking this
	 * @param   SimpleXMLElement  $manifest  Extension manifest XML object
	 *
	 * @return  stdClass
	 *
	 * @since   1.5.3
	 *
	 * @see     BuildHelper::makeVersion()
	 */
	public function promptVersion($name, $manifest)
	{
		if (BUILD_QUITE_MODE == 2)
		{
			return clone BuildHelper::$version;
		}
		elseif (BUILD_QUITE_MODE == 1)
		{
			return null;
		}

		$version = BuildHelper::$version;

		// Ask version and release date from CLI user
		BuildHelper::prompt("\n\n*** Enter the build options for: $name. Type a dot \".\" to skip changing metadata for this extension. ***");

		$value = readline("Version Number (Press enter to use {$version->full}) > ");

		if ($value === '.')
		{
			return null;
		}
		elseif ($value === '')
		{
			$vVer = $version->full;
		}
		else
		{
			$vVer = $value;
		}

		$vDate = null;

		while (!$vDate)
		{
			$value = readline("Release Date (Press enter to use current date) > ");

			if ($value === '.')
			{
				return null;
			}
			elseif ($value === '')
			{
				$vDate = 'now';
			}
			elseif (strtotime($value) === false)
			{
				BuildHelper::prompt('Invalid date entered. Acceptable format is YYYY-MM-DD');

				$vDate = null;
			}
			else
			{
				$vDate = $value;
			}
		}

		$nVersion = BuildHelper::makeVersion($vVer, $vDate);

		return $nVersion ?: $this->promptVersion($name, $manifest);
	}

	/**
	 * Set a custom location for the extensions zip archive
	 *
	 * @param   string  $location  The new folder path (relative to build temp path)
	 * @param   string  $filename  The new file name (optional)
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	public function setLocation($location = null, $filename = null)
	{
		$this->location = ($location ? $location . '/' : '') . ($filename ?: $this->name);
		$this->source   = BUILD_PATH_TEMP . '/' . $this->location;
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
		if (!$this->name || !$this->xml)
		{
			BuildHelper::prompt("ERROR: Cannot build extension archive. Invalid build parameters given for $this->name.");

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

		BuildHelper::prompt("Updating source files copyright, release dates, and version information: $this->name.");

		if (!$this->updateFiles())
		{
			BuildHelper::prompt("ERROR: Failed to update source files copyright, release dates, and version information: $this->name.");

			return false;
		}

		$this->saveIndex();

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
	abstract public function populateFilesList();

	/**
	 * Updates copyright and version information in files
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	protected function updateFiles()
	{
		foreach ($this->files as $filename => $src)
		{
			if (!preg_match('#\.(css|less|ini|js|php|xml|sql)$#', $filename))
			{
				continue;
			}

			if ($src === null)
			{
				BuildHelper::prompt('Marking: ' . $filename);

				$path = $this->source . '/' . $filename;
			}
			else
			{
				$srcNew = $this->version ? preg_replace('#__DEPLOY_VERSION__#', $this->version->release, $src) : $src;

				BuildHelper::prompt('Marking: ' . $srcNew);

				if ($srcNew !== $src)
				{
					rename(JPATH_ROOT . '/' . $src, JPATH_ROOT . '/' . $srcNew);

					$this->files[$filename] = $src = $srcNew;
				}

				$path = JPATH_ROOT . '/' . $srcNew;
			}

			$contents = file_get_contents($path);
			$contents = $this->updateFile($contents, basename($path));

			if ($contents)
			{
				file_put_contents($path, $contents);
			}
		}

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
		try
		{
			$dir = dirname($this->source);

			if (!is_dir($dir))
			{
				BuildHelper::createEmptyDir($dir);
			}

			if (!is_dir($this->source . '/zipper'))
			{
				BuildHelper::createEmptyDir($this->source . '/zipper');
			}

			foreach ($this->files as $file => $src)
			{
				$source = $src === null ? $this->source . '/' . $file : JPATH_ROOT . '/' . $src;

				chmod($source, 0644);

				BuildHelper::copyFiles($source, $this->source . '/zipper/' . $file);
			}

			BuildHelper::prompt(PHP_EOL . 'Compressing ' . $this->name . ' as ' . basename($this->source . '.zip'));

			chdir($this->source . '/zipper');

			if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
			{
				system(JPATH_ROOT . '/build/bin/7zr.exe a -tzip ' . $this->source . '.zip .');
			}
			else
			{
				system('zip -r ' . $this->source . '.zip * > /dev/null');
			}

			return true;
		}
		catch (Exception $e)
		{
			BuildHelper::prompt('Archive creation failed for : ' . $this->name . '. ' . $e->getMessage());

			return false;
		}
	}

	/**
	 * Add a given file or folder to the list of files to be copied from the source
	 *
	 * @param   string  $source       The source file/folder path relative to site root
	 * @param   string  $destination  The target file/folder path relative to build source folder
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	protected function addFile($source, $destination)
	{
		if ($source === null)
		{
			$this->files[$destination] = null;
		}
		elseif (!in_array(basename($source), $this->exclude))
		{
			if (!file_exists(JPATH_ROOT . '/' . $source))
			{
				throw new Exception('Error: Missing file/folder "' . $source . '" missing for ' . $this->name . '.');
			}

			if (is_dir(JPATH_ROOT . '/' . $source))
			{
				$files = scandir(JPATH_ROOT . '/' . $source);
				$files = array_diff($files, array('.', '..'));

				foreach ($files as $file)
				{
					$this->addFile($source . '/' . $file, $destination . '/' . $file);
				}
			}
			elseif (is_file(JPATH_ROOT . '/' . $source))
			{
				$destination = $this->version ? preg_replace('#__DEPLOY_VERSION__#', $this->version->release, $destination) : $destination;

				$this->files[$destination] = $source;

				$this->addToIndex($source);
			}
		}

		return true;
	}

	/**
	 * Add the scriptFile file to the list of files to be copied from the source after processing it.
	 *
	 * @param   string  $sourceDir  The source folder path relative to site root from where to copy the file
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	protected function addScriptFile($sourceDir)
	{
		$script   = (string) $this->xml->scriptfile;
		$filename = JPATH_ROOT . '/' . $sourceDir . '/' . $script;

		if ($script && is_file($filename))
		{
			$contents = @file_get_contents($filename);
			$new      = $this->updateFile($contents, basename($filename));

			// If the content was modified update the original file as well
			if ($new)
			{
				$contents = $new;
			}

			file_put_contents($filename, $contents);

			if ($contents)
			{
				$dir = dirname($this->source . '/' . $script);

				if (!is_dir($dir))
				{
					BuildHelper::createEmptyDir($dir);
				}

				// Auto-populated scriptFile array of deleted files from computed data.
				$deleted  = $this->getDeletedFiles();
				$contents = str_replace("__DELETED_FILES__", $deleted ? implode("',\n\t\t\t'", $deleted) : '', $contents);

				file_put_contents($this->source . '/' . $script, $contents);

				return $this->addFile(null, $script);
			}
		}

		return true;
	}

	/**
	 * Add a given file or folder to the files index which are/were contained in the extension or child extensions
	 *
	 * @param   string  $source  The target file/folder path relative to build source folder
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	public function addToIndex($source)
	{
		$this->index[$source] = true;

		if ($this->parent)
		{
			$this->parent->addToIndex($source);
		}
	}

	/**
	 * Save a list of included files in the file-list folder for version tracking purposes.
	 * This file list needs to be preserver so that we can selectively build the list of files to be deleted upon installation/update.
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	protected function saveIndex()
	{
		if (!$this->version)
		{
			return true;
		}

		$index    = JPATH_ROOT . '/build/index/' . $this->version->full . '/files/' . $this->location . '.lst';
		$newFiles = array_filter(array_keys($this->index), 'strlen');

		if (!is_dir(dirname($index)))
		{
			@mkdir(dirname($index), 0755, true);
		}

		$contents = implode(PHP_EOL, $newFiles);

		return (bool) @file_put_contents($index, $contents);
	}

	/**
	 * Get list of files from entire available version history for this extension
	 *
	 * @return  string[]
	 *
	 * @since   1.5.2
	 */
	protected function getOldFiles()
	{
		// Process previous versions file list and combine them to create a consolidated file list
		$versions = scandir(JPATH_ROOT . '/' . JPATH_INDEX_DIR);
		$verFiles = array();

		foreach ($versions as $ver)
		{
			$indexFile = JPATH_ROOT . '/' . JPATH_INDEX_DIR . '/' . $ver . '/files/' . $this->location . '.lst';

			if (preg_match('#^\d+\.\d+\.\d+$#', $ver) && (!$this->version->full || version_compare($this->version->full, $ver, '>')) && is_file($indexFile))
			{
				$lines = file_get_contents($indexFile);
				$lines = preg_split('#[\r\n]+#', $lines);

				if ($lines)
				{
					$verFiles[] = array_filter(array_map('trim', $lines), 'strlen');
				}
			}
		}

		$oldFiles = array_reduce($verFiles, 'array_merge', array());

		return array_unique($oldFiles);
	}

	/**
	 * Get list of files that existed in entire available version history for this extension but not in current one.
	 *
	 * @return  string[]
	 *
	 * @since   1.5.2
	 */
	protected function getDeletedFiles()
	{
		$oldFiles = $this->getOldFiles();
		$deleted  = array_diff($oldFiles, array_keys($this->index));

		return $deleted;
	}

	/**
	 * Cleanup the working directory
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	protected function cleanup()
	{
		if (strlen($this->source) && is_dir($this->source))
		{
			BuildHelper::delTree($this->source);
		}
	}

	/**
	 * Update a single file
	 *
	 * @param   string  $contents
	 * @param   string  $filename
	 *
	 * @return  array
	 *
	 * @since   1.5.2
	 */
	protected function updateFile($contents, $filename)
	{
		$ext     = substr($filename, '-4');
		$year    = date('Y');
		$change  = false;

		// XML needs special handling.
		if (($ext == '.xml' || strpos($contents, "<<<'XML_FORMAT'")) && $this->version)
		{
			$change   = true;
			$contents = preg_replace('#<version>[^<]*</version>#', '<version>' . $this->version->full . '</version>', $contents);
			$contents = preg_replace('#<creationDate>[^<]*</creationDate>#', '<creationDate>' . $this->version->creDate . '</creationDate>', $contents);
		}

		if ($ext == '.xml' && preg_match('#<UPDATE_CHANNEL/>#', $contents))
		{
			$updateChannels = <<<XML
			<updateservers>
				<server type="extension" name="Sellacious Updates - {$this->name}">https://www.sellacious.com/release/updates/v1.6/{$this->name}.xml</server>
			</updateservers>
XML;
			$change         = true;
			$contents       = preg_replace('#<UPDATE_CHANNEL/>#', $updateChannels, $contents);
		}

		if ($ext == '.xml' && $this->version && preg_match('#^(?:<\?xml\b[^>]*>\s*)?<schema\b[^>]*>#i', $contents))
		{
			$change   = true;
			$contents = preg_replace('#(<schema\b[^>]*\bversion=["\'])[^"\']*(["\'])#i', '${1}' . $this->version->release . '${2}', $contents);
		}

		// Check if we need to change the copyright date.
		$copyrightO = '#2012\s*-\s*[0-9]{2,4}\s+Codeacious\s+Technologies\s+Pvt\s+Ltd#';

		if ($this->version && preg_match($copyrightO, $contents))
		{
			$change   = true;
			$contents = preg_replace($copyrightO, '2012-' . $year . ' Codeacious Technologies Pvt Ltd', $contents);
		}

		// Check if we need to change the since version.
		if ($this->version && preg_match('#__DEPLOY_VERSION__#', $contents))
		{
			$change   = true;
			$contents = preg_replace('#__DEPLOY_VERSION__#', $this->version->release, $contents);
		}

		// Ideally, file version would be updated for only modified files, however let's cut it short
		if ($this->version && preg_match('#@version\s{5}\d+\.\d+\.\d+#', $contents))
		{
			$change   = true;
			$contents = preg_replace('#@version\s{5}\d+\.\d+\.\d+#', '@version     ' . $this->version->release, $contents);
		}

		return $change ? $contents : null;
	}
}
