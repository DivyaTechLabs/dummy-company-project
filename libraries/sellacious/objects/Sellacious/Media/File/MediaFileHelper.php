<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Media\File;

use Exception;
use JLog;
use Sellacious\Media\Cloud\CloudFactory;
use Sellacious\Media\Storage\MediaDatabaseTable;
use SellaciousHelper;

/**
 * Media file helper utility class
 *
 * @since   1.7.0
 */
class MediaFileHelper
{
	/**
	 * Get all files for the given context
	 *
	 * @param   string  $tableName
	 * @param   int     $recordId
	 * @param   string  $field
	 *
	 * @return  AbstractMediaFile[]
	 *
	 * @since   1.7.0
	 */
	public static function getFiles($tableName, $recordId, $field)
	{
		$files = array();

		try
		{
			$storage = new MediaDatabaseTable($tableName);
			$items   = $storage->getList($field, $recordId);
			$helper  = SellaciousHelper::getInstance();

			foreach ($items as $item)
			{
				if ($item->is_external && $helper->core->isValidUrl($item->path))
				{
					$file = new MediaUrl($item->path, $item->id);
				}
				elseif ($item->on_cloud && CloudFactory::isAvailable())
				{
					$file = new MediaCloudFile($item->path, $item->id);
				}
				elseif (file_exists(JPATH_ROOT . '/' . $item->path))
				{
					$file = new MediaFile($item->path, $item->id);
				}

				if (isset($file))
				{
					if ($item->protected)
					{
						$file->setProtected(true);
					}

					if ($item->original_name)
					{
						$file->setName($item->original_name);
					}

					$files[] = $file;
				}
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $files;
	}

	/**
	 * Get a single file for the given context
	 *
	 * @param   string  $tableName
	 * @param   int     $recordId
	 * @param   string  $field
	 *
	 * @return  AbstractMediaFile
	 *
	 * @since   1.7.0
	 */
	public static function getFile($tableName, $recordId, $field)
	{
		try
		{
			$storage = new MediaDatabaseTable($tableName);
			$items   = $storage->getList($field, $recordId);
			$helper  = SellaciousHelper::getInstance();

			foreach ($items as $item)
			{
				if ($item->is_external && $helper->core->isValidUrl($item->path))
				{
					$file = new MediaUrl($item->path, $item->id);
				}
				elseif ($item->on_cloud && CloudFactory::isAvailable())
				{
					$file = new MediaCloudFile($item->path, $item->id);
				}
				elseif (file_exists(JPATH_ROOT . '/' . $item->path))
				{
					$file = new MediaFile($item->path, $item->id);
				}

				if (isset($file))
				{
					if ($item->protected)
					{
						$file->setProtected(true);
					}

					if ($item->original_name)
					{
						$file->setName($item->original_name);
					}

					return $file;
				}
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return null;
	}

	/**
	 * Method to get a file object by id
	 *
	 * @param   integer  $id  The $id in media table
	 *
	 * @return  AbstractMediaFile
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getFileById($id)
	{
		$helper = SellaciousHelper::getInstance();
		$item   = $helper->media->getItem($id);

		if (!$item->id)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_FILE_NOT_FOUND'));
		}

		if ($item->is_external && $helper->core->isValidUrl($item->path))
		{
			$file = new MediaUrl($item->path, $item->id);
		}
		elseif ($item->on_cloud && CloudFactory::isAvailable())
		{
			$file = new MediaCloudFile($item->path, $item->id);
		}
		elseif (file_exists(JPATH_ROOT . '/' . $item->path))
		{
			$file = new MediaFile($item->path, $item->id);
		}

		if (isset($file))
		{
			if ($item->protected)
			{
				$file->setProtected(true);
			}

			if ($item->original_name)
			{
				$file->setName($item->original_name);
			}

			return $file;
		}

		return null;
	}

	/**
	 * Get filesystem paths
	 *
	 * @param   AbstractMediaFile[]  $files     The original files
	 * @param   bool                 $absolute  Whether to use absolute path
	 *
	 * @return  string[]
	 *
	 * @since   1.7.0
	 */
	public static function getPaths(array $files, $absolute = false)
	{
		$paths = array();

		foreach ($files as $file)
		{
			$paths[] = $file->getPath($absolute);
		}

		return $paths;
	}

	/**
	 * Get URL to files
	 *
	 * @param   AbstractMediaFile[]  $files     The original files
	 * @param   bool                 $absolute  Whether to use absolute path
	 *
	 * @return  string[]
	 *
	 * @since   1.7.0
	 */
	public static function getUrls(array $files, $absolute = false)
	{
		$urls = array();

		foreach ($files as $file)
		{
			$urls[] = $file->getUrl($absolute);
		}

		return $urls;
	}
}
