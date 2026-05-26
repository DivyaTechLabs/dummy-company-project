<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Utilities;

// no direct access
defined('_JEXEC') or die;

use JText;
use RuntimeException;

/**
 * The utility to handle CSV file operations including UTF-8 conversion
 *
 * @since   __DEPLOY_VERSION__
 */
class CsvHelper
{
	/**
	 * Convert the source file to utf8 format
	 *
	 * @param   string  $filename  The source file path
	 * @param   string  $encoding  The source encoding (optional, will be auto-detected if not provided)
	 *
	 * @return  string  The path to the UTF-8 converted file
	 *
	 * @throws  RuntimeException
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public static function convertToUtf8($filename, $encoding = null)
	{
		$utf8Path = dirname($filename) . '/' . basename($filename, '.csv') . '.utf8.csv';

		if (!file_exists($utf8Path))
		{
			$contents = file_get_contents($filename);

			if ($contents === false)
			{
				throw new RuntimeException(JText::sprintf('LIB_SELLACIOUS_IMPORTER_IMPORT_ERROR_FILE_COULD_NOT_READ', basename($filename)));
			}

			// Auto-detect encoding if not provided
			if (!$encoding)
			{
				$encoding = (string) @mb_detect_encoding($contents, mb_list_encodings());
			}

			if (!$encoding)
			{
				throw new RuntimeException(JText::sprintf('LIB_SELLACIOUS_IMPORTER_IMPORT_ERROR_FILE_ENCODING_DETECT_ERROR'));
			}

			// Remove BOM, if found
			$BOM = pack('CCC', 0xef, 0xbb, 0xbf);

			if (strpos($contents, $BOM) === 0)
			{
				$contents = substr($contents, 3);
			}

			$utf8Body = @mb_convert_encoding($contents, 'UTF-8', $encoding);

			// Remove BOM, if found
			if (strpos($utf8Body, $BOM) === 0)
			{
				$utf8Body = substr($utf8Body, 3);
			}

			if ($utf8Body == '' || !file_put_contents($utf8Path, $utf8Body))
			{
				throw new RuntimeException(JText::sprintf('LIB_SELLACIOUS_IMPORTER_IMPORT_ERROR_FILE_ENCODING_CONVERSION_ERROR'));
			}
		}

		return $utf8Path;
	}

}
