<?php
/**
 * @version     1.5.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2017 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

/**
 * Build helper class
 *
 * @since   1.5.2
 */
abstract class BuildHelper
{
	/**
	 * The version information object
	 *
	 * @var   stdClass
	 *
	 * @since  1.5.3
	 */
	public static $version;

	/**
	 * Show CLI Usage instruction for this script
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	public static function usage()
	{
		echo PHP_EOL;
		echo 'Usage: php ' . BUILD_CLI_COMMAND . ' [options]' . PHP_EOL;
		echo PHP_TAB . '[options]:' . PHP_EOL;
		echo PHP_TAB . PHP_TAB . '-v <version>:' . PHP_TAB . 'Version (ex: 3.6.0-dev, 3.6.0-beta1, 3.6.0-beta1-dev, 3.6.0-rc1, 3.6.0)' . PHP_EOL;
		echo PHP_TAB . PHP_TAB . '-q <mode>:' . PHP_TAB . 'Quiet mode (0 = ASK ALWAYS, 1 = DO NOT UPDATE FILES, 2 = UPDATE ALL FILES)' . PHP_EOL;
		echo PHP_EOL;
	}

	/**
	 * Print the message on the CLI output console
	 *
	 * @param   string  $message  Message to print
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	public static function prompt($message = '')
	{
		echo $message . PHP_EOL;
	}

	/**
	 * Parse and store the version selected for this build
	 *
	 * @param   string  $v   The version string
	 * @param   string  $ts  The release date to set in 'YYY-MM-DD' format or 'now' for current date.
	 *
	 * @return  stdClass  Version information on success, null on failure
	 *
	 * @since   1.5.2
	 */
	public static function setVersion($v, $ts = 'now')
	{
		$version = static::makeVersion($v, $ts);

		if ($version)
		{
			static::$version = $version;
		}

		return $version;
	}

	/**
	 * Make a version object from the given version string
	 *
	 * @param   string  $v   The version string
	 * @param   string  $ts  The release date to set in 'YYY-MM-DD' format or 'now' for current date.
	 *
	 * @return  stdClass
	 *
	 * @since   1.5.3
	 */
	public static function makeVersion($v, $ts = 'now')
	{
		list($version, $status, $dev) = array_replace(array(null, '', ''), explode('-', $v));

		if (!preg_match('#^[0-9]+\.[0-9]+\.[0-9]+$#', $version) || ($status && !preg_match('#(dev|alpha|beta|rc)[0-9]*#', $status)) || ($dev && $dev !== 'dev'))
		{
			return null;
		}

		// Get version segments and dev status
		if ($dev || preg_match('#^dev#', $status))
		{
			$dev_status = 'Development';
		}
		elseif (preg_match('#^alpha#', $status))
		{
			$dev_status = 'Alpha';
		}
		elseif (preg_match('#^beta#', $status))
		{
			$dev_status = 'Beta';
		}
		elseif (preg_match('#^rc#', $status))
		{
			$dev_status = 'Release Candidate';
		}
		else
		{
			$status     = '';
			$dev_status = 'Stable';
		}

		list($major, $minor, $patch) = explode('.', $version);

		$extra    = ($status ?: '') . ($dev ? ($status ? '-' : '') . $dev : '');
		$versionX = array(
			'main'      => $major . '.' . $minor,
			'major'     => $major,
			'minor'     => $minor,
			'patch'     => $patch,
			'release'   => $major . '.' . $minor . '.' . $patch,
			'extra'     => $extra,
			'devLevel'  => $patch . ($status ? '-' . $status : '') . ($dev ? '-' . $dev : ''),
			'full'      => $major . '.' . $minor . '.' . $patch . ($extra ? '-' . $extra : ''),
			'devStatus' => $dev_status,
			'build'     => '',
			'relDate'   => date('j-F-Y', strtotime($ts)),
			'relTime'   => date('H:i', strtotime($ts)),
			'relTz'     => 'GMT',
			'creDate'   => date('F d, Y', strtotime($ts)),
		);

		return (object) $versionX;
	}

	/**
	 * Deletes a folder recursively
	 *
	 * @param   string  $dir  Absolute folder path
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	public static function delTree($dir)
	{
		$files = array_diff(scandir($dir), array('.', '..'));

		foreach ($files as $file)
		{
			$filename = $dir . '/' . $file;

			if (!(is_dir($filename) ? static::delTree($filename) : @unlink($filename)))
			{
				return false;
			}
		}

		return @rmdir($dir);
	}

	/**
	 * Creates an empty folder, if it already exists optionally clear it first
	 *
	 * @param   string  $dir  Absolute folder path
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	public static function createEmptyDir($dir)
	{
		if (is_dir($dir) && !static::delTree($dir))
		{
			static::prompt('ERROR: Failed to cleanup working directory "' . $dir . '". Please remove it manually and run this script again.');

			return false;
		}

		if (!is_dir($dir) && !@mkdir($dir, 0755, true))
		{
			static::prompt('ERROR: Failed to create working directory "' . $dir . '". Make sure you have write permissions to the filesystem.');

			return false;
		}

		return true;
	}

	/**
	 * Copy a single given file or the contents of given folder recursively
	 *
	 * @param   string  $source       Absolute source folder path
	 * @param   string  $destination  Absolute target folder path
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	public static function copyFiles($source, $destination)
	{
		if (is_dir($source))
		{
			// We don't create directory, it will be created with file already
			$files = scandir($source);

			foreach ($files as $file)
			{
				if ($file != "." && $file != "..")
				{
					if (!static::copyFiles("$source/$file", "$destination/$file"))
					{
						return false;
					}
				}
			}
		}
		else if (is_file($source))
		{
			static::prompt('Copy: '. str_replace(JPATH_ROOT, '', $source) . ' => ' . str_replace(BUILD_PATH_TEMP, '', $destination));

			if (!@is_dir(dirname($destination)) && !@mkdir(dirname($destination), 0755, true))
			{
				return false;
			}

			if (!@copy($source, $destination))
			{
				return false;
			}
		}

		return true;
	}
}
