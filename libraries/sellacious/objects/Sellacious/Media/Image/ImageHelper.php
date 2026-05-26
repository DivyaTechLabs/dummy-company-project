<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Media\Image;

use Exception;
use JFactory;
use JLog;
use Sellacious\Media\Cloud\CloudFactory;
use Sellacious\Media\File\MediaFileHelper;
use Sellacious\Media\MediaFactory;
use Sellacious\Media\MediaHelper;
use Sellacious\Media\Storage\MediaDatabaseTable;
use SellaciousHelper;

/**
 * Image helper utility class
 *
 * @since   1.7.0
 */
class ImageHelper extends MediaFileHelper
{
	/**
	 * Get all images for the given context
	 *
	 * @param   string  $tableName
	 * @param   int     $recordId
	 * @param   string  $field
	 *
	 * @return  ImageMediaInterface[]
	 *
	 * @since   1.7.0
	 */
	public static function getImages($tableName, $recordId, $field = 'images')
	{
		$images = array();

		try
		{
			$helper  = SellaciousHelper::getInstance();
			$storage = new MediaDatabaseTable($tableName);
			$items   = $storage->getList($field, $recordId);

			list(, $extensions) = MediaHelper::getTypeInfo('image');

			foreach ($items as $item)
			{
				$ext = MediaHelper::getExtension($item->path);

				if (in_array(strtolower($ext), $extensions))
				{
					if ($item->is_external && $helper->core->isValidUrl($item->path))
					{
						$image = new ImageUrl($item->path, $item->id);
					}
					elseif ($item->on_cloud && CloudFactory::isAvailable())
					{
						$image = new CloudImage($item->path, $item->id);
					}
					elseif (file_exists(JPATH_ROOT . '/' . $item->path))
					{
						$image = new Image($item->path, $item->id);
					}

					if (isset($image))
					{
						if ($item->protected)
						{
							$image->setProtected(true);
						}

						if ($item->original_name)
						{
							$image->setName($item->original_name);
						}

						$images[] = $image;
					}
				}
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $images;
	}

	/**
	 * Get a single image for the given context
	 *
	 * @param   string  $tableName
	 * @param   int     $recordId
	 * @param   string  $field
	 *
	 * @return  ImageMediaInterface
	 *
	 * @since   1.7.0
	 */
	public static function getImage($tableName, $recordId, $field = 'images')
	{
		try
		{
			$helper  = SellaciousHelper::getInstance();
			$storage = new MediaDatabaseTable($tableName);
			$items   = $storage->getList($field, $recordId);

			list(, $extensions) = MediaHelper::getTypeInfo('image');

			foreach ($items as $item)
			{
				$ext = MediaHelper::getExtension($item->path);

				if (in_array(strtolower($ext), $extensions))
				{
					if ($item->is_external && $helper->core->isValidUrl($item->path))
					{
						$image = new ImageUrl($item->path, $item->id);
					}
					elseif ($item->on_cloud && CloudFactory::isAvailable())
					{
						$image = new CloudImage($item->path, $item->id);
					}
					elseif (file_exists(JPATH_ROOT . '/' . $item->path))
					{
						$image = new Image($item->path, $item->id);
					}

					if (isset($image))
					{
						if ($item->protected)
						{
							$image->setProtected(true);
						}

						if ($item->original_name)
						{
							$image->setName($item->original_name);
						}

						return $image;
					}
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
	 * Get a placeholder image for the given context
	 *
	 * @param   string  $tableName
	 * @param   string  $field
	 *
	 * @return  Image
	 *
	 * @since   1.7.0
	 */
	public static function getBlank($tableName, $field = 'images')
	{
		if (strpos($tableName, '/') === false)
		{
			list($component, $tableName) = array('com_sellacious', $tableName);
		}
		else
		{
			list($component, $tableName) = explode('/', $tableName);
		}

		$scope = MediaFactory::getScope($component, $tableName, $field);

		return $scope->getBlankImage();
	}

	/**
	 * Get resized versions of given set of images for the given context
	 *
	 * @param   Image[]  $images   The original images
	 * @param   int      $width    Max width of the image
	 * @param   int      $height   Max height of the image
	 * @param   bool     $blank    Whether to use fallback to blank image
	 * @param   int      $quality  The output image quality in percentage [1-100]
	 * @param   int      $mode     Scale option for the image, see constants ResizeImage::RESIZE_*
	 *
	 * @return  ImageMediaInterface[]
	 *
	 * @since   1.7.0
	 */
	public static function getResized(array $images, $width, $height, $blank = false, $quality = 60, $mode = ResizeImage::RESIZE_BOUND)
	{
		$thumbs = array();

		foreach ($images as $image)
		{
			if ($image instanceof ImageMediaInterface)
			{
				set_time_limit(30);

				try
				{
					if ($r = $image->getResized($width, $height, $quality, $mode))
					{
						$thumbs[] = $r;
					}
				}
				catch (Exception $e)
				{
					$thumbs[] = $image;
				}
			}
		}

		if (!$thumbs && $blank)
		{
			$placeholder = static::getBlank('com_sellacious/products', 'images');
			$thumbs      = static::getResized(array($placeholder), $width, $height, false, $quality, $mode);
		}

		return $thumbs;
	}
}
