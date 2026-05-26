<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Distyman\RSFirewall;

// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\Helper\RSFHelper;
use Distyman\RSFirewall\Traits\ConfigTrait;
use Exception;
use JFile;
use JHtml;
use Joomla\CMS\Factory;
use JText;

/**
 * Class for managing RSFirewall GeoLite2 Country Database
 *
 * @since   2.4.0
 */
class GeoIP
{
	const GEOIP_PATH = JPATH_ADMINISTRATOR . '/components/com_rsfirewall/assets/geoip/';
	const GEOIP_FILENAME = 'GeoLite2-Country.mmdb';

	use ConfigTrait;

	/**
	 * Check if whether GeoIP database exists or not
	 *
	 * @var   boolean
	 *
	 * @since  2.4.0
	 */
	protected $isAvailable = false;

	/**
	 * Check if GeoIP database is old and needs to be updated
	 *
	 * @var   boolean
	 *
	 * @since  2.4.0
	 */
	protected $isOld = false;

	/**
	 * GeoIP database last modified date as a time string
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $lastModified = null;

	/**
	 * Initiate properties
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		if (RSFHelper::isEnabled())
		{
			$this->init();
		}
	}

	/**
	 * GeoIP database last modified date as a time string
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getLastModified()
	{
		return $this->lastModified;
	}

	/**
	 * Check if whether GeoIP database exists or not
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isAvailable()
	{
		return $this->isAvailable;
	}

	/**
	 * Check if GeoIP database is old and needs to be updated
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isOld()
	{
		return $this->isOld;
	}

	/**
	 * Upload GeoIP database to the site
	 *
	 * @param   string  $filename  Name of the file with extension (without path)
	 * @param   string  $fullPath  Full path of the file with the name and extension
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function upload($filename, $fullPath)
	{
		if (!RSFHelper::isEnabled())
		{
			throw new Exception(JText::_('COM_DISTYMAN_RSFIREWALL_NOT_INSTALLED'));
		}

		jimport('joomla.filesystem.file');

		// Get base path
		$path = self::GEOIP_PATH;

		// Check extension is .dat or .gz
		$ext = JFile::getExt($filename);

		// Not a valid extension
		if (!in_array($ext, array('mmdb', 'gz')))
		{
			throw new Exception(JText::_('COM_RSFIREWALL_GEOIP_DB_INCORRECT_FORMAT'));
		}

		// Remove the extension for further checking
		$filename = str_replace('.gz', '', $filename);

		// Directory must be writable
		if (!is_writable($path))
		{
			throw new Exception(JText::sprintf('COM_RSFIREWALL_GEOIP_DB_FOLDER_NOT_WRITABLE', $path));
		}

		// File already exists but isn't writable (can't overwrite)
		if (file_exists($path . $filename) && !is_writable($path . $filename))
		{
			throw new Exception(JText::sprintf('COM_RSFIREWALL_GEOIP_DB_EXISTS_NOT_WRITABLE', $path));
		}

		if (is_uploaded_file($fullPath) && $ext != 'gz')
		{
			JFile::upload($fullPath, $path . '/' . $filename, false, true);
		}

		if ($ext == 'gz')
		{
			$this->decompress($fullPath);
		}
	}

	/**
	 * Decompress the uploaded file
	 *
	 * @param   string  $tgzFilePath  Full path of the uploaded file
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function decompress($tgzFilePath)
	{
		// Open .tgz file for reading
		$gzHandle = @gzopen($tgzFilePath, 'rb');

		if (!$gzHandle)
		{
			throw new Exception(JText::sprintf('COM_RSFIREWALL_GEOIP_DB_UNABLE_TO_READ', $tgzFilePath));
		}

		// Get base path
		$path = self::GEOIP_PATH;

		jimport('joomla.filesystem.file');

		while (!gzeof($gzHandle))
		{
			if ($block = gzread($gzHandle, 512))
			{
				$meta['filename'] = trim(substr($block, 0, 99));
				$meta['filesize'] = octdec(trim(substr($block, 124, 12)));

				if ($bytes = ($meta['filesize'] % 512))
				{
					$meta['nullbytes'] = 512 - $bytes;
				}
				else
				{
					$meta['nullbytes'] = 0;
				}

				if ($meta['filesize'])
				{
					// Let's see if somebody edited the archive manually and archived a folder...
					$meta['filename'] = str_replace('\\', '/', $meta['filename']);

					if (strpos($meta['filename'], '/') !== false)
					{
						$parts            = explode('/', $meta['filename']);
						$meta['filename'] = end($parts);
					}

					// Make sure file does not contain invalid characters
					if (preg_match('/[^a-z_\-\.0-9]/i', JFile::stripExt($meta['filename'])))
					{
						throw new Exception(JText::_('COM_SELLACIOUS_RSFIREWALL_GEOIP_ERROR_INVALID_FILENAME'));
					}

					$chunk   = 1024 * 1024;
					$left    = $meta['filesize'];
					$fHandle = @fopen($path . '/' . $meta['filename'], 'wb');

					if (!$fHandle)
					{
						throw new Exception(JText::sprintf('COM_SELLACIOUS_RSFIREWALL_GEOIP_ERROR_UNABLE_TO_WRITE', htmlentities($meta['filename'], ENT_COMPAT, 'utf-8')));
					}

					do
					{
						$left = $left - $chunk;

						if ($left < 0)
						{
							$chunk = $left + $chunk;
						}

						$data = gzread($gzHandle, $chunk);

						fwrite($fHandle, $data);

					}
					while ($left > 0);

					fclose($fHandle);
				}

				if ($meta['nullbytes'] > 0)
				{
					gzread($gzHandle, $meta['nullbytes']);
				}
			}
		}

		gzclose($gzHandle);
	}

	/**
	 * Initiate properties
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function init()
	{
		$now = Factory::getDate('now')->toUnix();

		// Check for GeoIP server files
		$this->isAvailable = file_exists(self::GEOIP_PATH . self::GEOIP_FILENAME);

		if ($this->isAvailable)
		{
			$mtime              = filemtime(self::GEOIP_PATH . self::GEOIP_FILENAME);
			$this->isOld        = $now - $mtime > 86400 * 30;
			$this->lastModified = JHtml::_('date.relative', Factory::getDate($mtime)->toSql());
		}
	}
}
