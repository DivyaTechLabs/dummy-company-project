<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
namespace Sellacious\Media;

use Exception;
use JFactory;
use JFolder;
use JHttpFactory;
use RuntimeException;
use stdClass;

defined('_JEXEC') or die;

/**
 * Sellacious media helper object.
 *
 * @since   1.5.2
 */
class MediaHelper
{
	/**
	 * Get the mime/ext list for provided type category
	 *
	 * @param   string|string[]  $type  The category or categories to load
	 *
	 * @return  array  An array containing two array elements [mime, extensions]
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	public static function getTypeInfo($type)
	{
		$types = is_string($type) ? explode(',', $type) : (array) $type;

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.mime, a.extension')->from($db->qn('#__sellacious_mimes', 'a'))->where('a.state = 1');

		if (count($types))
		{
			$query->where('a.category IN (' . implode(', ', $db->q($types)) . ')');
		}

		$result = (array) $db->setQuery($query)->loadObjectList();

		$mime = array();
		$ext  = array();

		foreach ($result as $value)
		{
			$value->extension = strtolower($value->extension);
			$value->mime      = strtolower($value->mime);

			$mime[] = $value->mime;
			$ext[]  = $value->extension;
			$ext[]  = ltrim($value->extension, '.');
		}

		return array($mime, $ext);
	}

	/**
	 * Get the mime, ext, type name list for given file extension(s)
	 *
	 * @param   string|string[]  $ext  The file extensions
	 *
	 * @return  stdClass[]
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	public static function getExtInfo($ext)
	{
		$extensions = is_string($ext) ? explode(',', $ext) : (array) $ext;

		if (!$extensions)
		{
			return array();
		}

		foreach ($extensions as $i => $extension)
		{
			$extensions[$i] = '.' . ltrim($extension, '.');
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.mime, a.extension, a.note')
			->from($db->qn('#__sellacious_mimes', 'a'))
			->where('a.state = 1')
			->where('a.extension IN (' . implode(', ', $db->q($extensions)) . ')');

		$result = (array) $db->setQuery($query)->loadObjectList();

		return $result;
	}

	/**
	 * Get extension for the given mime
	 *
	 * @param   string  $mime  The Mime type
	 *
	 * @return  string  If found, the extension name with a dot in the beginning
	 *
	 * @since   2.4.1
	 */
	public static function getExtensionByMime($mime)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.extension')
			->from($db->qn('#__sellacious_mimes', 'a'))
			->where('a.state = 1')
			->where('a.mime = ' . $db->q($mime));

		$db->setQuery($query);

		return (string) $db->loadResult();
	}

	/**
	 * Get the file extension from the given file name.
	 *
	 * @param   string  $fileName  The file name to process
	 *
	 * @return  string
	 *
	 * @since   1.5.2
	 */
	public static function getExtension($fileName)
	{
		$dot = strrpos($fileName, '.');

		return $dot === false ? '' : substr($fileName, $dot + 1);
	}

	/**
	 * Sanitize URL to generate a filename
	 *
	 * @param   string  $url      The URL string to process
	 * @param   string  $pattern  A pattern for the new filename. Short-code: @@ = Auto-generated string, * = Original name.
	 * @param   int     $length   The desired length of the new file name.
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public static function createFilenameFromUrl($url, $pattern = '*', $length = 100)
	{
		$name = $pattern ?: '*';

		if (stripos($name, '@@') !== false)
		{
			$uid      = JFactory::getUser()->id;
			$autoName = uniqid($uid ? $uid . '_' : '');

			$name = str_ireplace('@@', $autoName, $name);
		}

		if (stripos($name, '*') !== false)
		{
			$filename = str_replace(' ', '_', urldecode(basename($url)));
			$filename = preg_replace('/[^A-Za-z0-9_\-().]/', '', $filename);
			$name     = str_ireplace('*', $filename, $name);
		}

		// Finally, reduce the filename to desired length
		return static::reduceFileName($name, $length);
	}

	/**
	 * Reduces the length of a file name while preserving its extension.
	 *
	 * @param   string  $fileName     The original file name.
	 * @param   int     $length       The desired length of the shortened file name.
	 * @param   string  $appendChars  The characters to append when shortening the file name.
	 *
	 * @return  string  The shortened file name.
	 *
	 * @since   2.4.1
	 */
	public static function reduceFileName($fileName, $length = 100, $appendChars = '[...]')
	{
		// Retrieve file extension and calculate lengths
		$ext           = pathinfo($fileName, PATHINFO_EXTENSION);
		$extLen        = strlen($ext) + 1;
		$appendCharLen = strlen($appendChars);
		$minLen        = $extLen + $appendCharLen + 2;

		// Return original file name if it's already short or doesn't meet minimum length requirement
		if (strlen($fileName) <= $length || $length < $minLen || $length == 0)
		{
			return $fileName;
		}

		// Calculate reduced file name length and retrieve file name without extension
		$reducedLen       = $length - $extLen - $appendCharLen;
		$fileNameNoExt    = pathinfo($fileName, PATHINFO_FILENAME);
		$fileNameNoExtLen = strlen($fileNameNoExt);

		// Calculate the number of characters to keep from each side of the file name without extension
		$len = $reducedLen / 2;

		// Extract the first and second halves of the file name without extension
		$name1 = substr($fileNameNoExt, 0, ceil($len));
		$name2 = substr($fileNameNoExt, intval($fileNameNoExtLen - floor($len)), intval($fileNameNoExtLen - 1));

		// Combine the shortened file name parts with the append characters and extension
		$name = $name1 . $appendChars . $name2;

		return $name . '.' . $ext;
	}

	/**
	 * Remove the file extension from the given file name.
	 *
	 * @param   string  $fileName  The file name to process
	 *
	 * @return  string
	 *
	 * @since   1.5.2
	 */
	public static function stripExtension($fileName)
	{
		return preg_replace('#\.[^.]*$#', '', $fileName);
	}

	/**
	 * Sanitize a path for special characters and extra path separators
	 *
	 * @param   string  $path   The path to sanitize
	 * @param   bool    $extra  Whether to make the path more safe, usable when building new path to write to,
	 *                          while reading this can be set to false.
	 *
	 * @return  mixed
	 *
	 * @since   1.5.2
	 */
	public static function sanitize($path, $extra = false)
	{
		$regex = $extra ? array(
			'ds'         => '#[/\\\\]+#',
			'ds-dot-dot' => '#[/\\\\](\.){2,}#',
			'special'    => '#[^A-Za-z0-9\.\_\-\/ ]+#',
			'spaces'     => '#[ ]+#',
		) : array(
			'ds'         => '#[/\\\\]+#',
			'ds-dot-dot' => '#[/\\\\](\.){2,}#',
		);

		return preg_replace($regex, array('/', '/', '-', ' '), $path);
	}

	/**
	 * Get the Mime type for the given file
	 *
	 * @param   string   $file     The link to the file to be checked
	 * @param   boolean  $isImage  True if the passed file is an image else false
	 *
	 * @return  string   The mime type detected or null
	 *
	 * @since   1.6.0
	 */
	public static function getMimeType($file, $isImage = false)
	{
		try
		{
			$mime = null;

			if ($isImage)
			{
				if (function_exists('exif_imagetype'))
				{
					$mime = image_type_to_mime_type(exif_imagetype($file));
				}

				if (($mime === null || $mime === 'application/octet-stream') && function_exists('getimagesize'))
				{
					$sz   = getimagesize($file);
					$mime = isset($sz['mime']) ? $sz['mime'] : null;
				}
			}

			if (($mime === null || $mime === 'application/octet-stream') && function_exists('mime_content_type'))
			{
				$mime = mime_content_type($file);
			}

			if (($mime === null || $mime === 'application/octet-stream') && function_exists('finfo_open'))
			{
				$finfo = finfo_open(FILEINFO_MIME_TYPE);
				$mime  = finfo_file($finfo, $file);
				finfo_close($finfo);
			}
		}
		catch (Exception $e)
		{
		}

		return $mime;
	}

	/**
	 * Check whether the given file is an image
	 *
	 * @param   string  $file       The absolute path to the file to be checked
	 * @param   bool    $mimeCheck  Whether to check mime type as well
	 *
	 * @return  bool
	 *
	 * @since   1.7.0
	 */
	public static function isImage($file, $mimeCheck = true)
	{
		try
		{
			$ext = static::getExtension($file);

			list($mimes, $extensions) = static::getTypeInfo('image');

			if (!in_array(strtolower($ext), $extensions))
			{
				return false;
			}

			if ($mimeCheck)
			{
				$mime = static::getMimeType($file);

				if (!in_array(strtolower($mime), $mimes))
				{
					return false;
				}
			}

			return true;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Recursively deletes any empty sub-folders in the given folder
	 *
	 * @param   string  $path           The main folder absolute path
	 * @param   bool    $removeCurrent  Whether to remove the given parent directory as well
	 *
	 * @return  bool
	 *
	 * @since   1.7.0
	 */
	public static function removeEmptyDir($path, $removeCurrent = true)
	{
		if (!is_dir($path))
		{
			return true;
		}

		$empty = true;

		foreach (glob($path . '/*') as $file)
		{
			$empty = is_dir($file) ? $empty & static::removeEmptyDir($file) : false;
		}

		if ($empty && $removeCurrent)
		{
			return \JFolder::delete($path);
		}

		return $empty;
	}

	/**
	 * Download the image as the image type the original image was
	 *
	 * @param   string  $file  The output file absolute path
	 * @param   string  $name  The output file name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function download($file, $name = null)
	{
		if (file_exists($file) && filesize($file))
		{
			$mime = self::getMimeType($file);

			header('Content-Type: ' . $mime);
			header('Content-Disposition: attachment; filename="' . basename($name ?: $file) . '"');
			header('Content-Transfer-Encoding: binary');
			header('Cache-Control: private');
			header('Pragma: private');
			header('Expires: Sat, 08 Mar 1986 00:03:00 GMT');

			readfile($file);

			jexit();
		}
	}

	/**
	 * Download file from url and save it to given path
	 *
	 * @param   string  $url   The url to download from
	 * @param   string  $path  The destination path where the downloaded file will be saved
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public static function downloadFromUrl($url, $path)
	{
		$http     = JHttpFactory::getHttp();
		$response = $http->get($url, null, 30);

		if ($response->code != 200)
		{
			return false;
		}

		JFolder::create(dirname($path));

		if (!file_put_contents($path, $response->body))
		{
			return false;
		}

		return true;
	}

	/**
	 * Get folder path computed from a url
	 *
	 * @param   string  $url  The url to process
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function urlToPath($url)
	{
		return preg_replace(array('/^https?:(\/)*/', '/(\s|[^A-Za-z0-9\-\/.])+/'), array('', '-'), $url);
	}

	/**
	 * Get sanitized unique filename for media which will be copied/moved
	 *
	 * @param   string   $pattern    The result filename pattern
	 * @param   string   $original   The source file path or name
	 * @param   string   $extension  The desired file extension
	 * @param   string   $folder     The destination folder path (optional)
	 *
	 * @return  string
	 *
	 * @since   2.5.2
	 */
	public static function generateFilename(string $pattern, string $original, string $extension, string $folder = ''): string
	{
		$filename  = $pattern ?: '*';
		$extension = ltrim($extension, '.');

		if (stripos($filename, '@@') !== false)
		{
			$uid      = JFactory::getUser()->id;
			$autoName = uniqid($uid . '_');
			$filename = str_ireplace('@@', $autoName, $filename);
		}

		if (stripos($filename, '*') !== false)
		{
			$basename = basename($original, '.' . $extension);
			$filename = str_ireplace('*', $basename, $filename);
		}

		$path = $filename . '.' . $extension;

		if ($folder)
		{
			$path = $folder . '/' . $path;
		}

		return MediaHelper::sanitize($path);
	}
}
