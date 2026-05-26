<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Media\Image;

defined('_JEXEC') or die;

use Sellacious\Media\Cloud\CloudFactory;
use Sellacious\Media\File\MediaCloudFile;

/**
 * Image url object class
 *
 * @property-read   int   $width
 * @property-read   int   $height
 * @property-read   int   $quality
 * @property-read   int   $mode
 * @property-read   bool  $resized
 *
 * @since   2.4.0
 */
class CloudImage extends MediaCloudFile implements ImageMediaInterface
{
	/**
	 * The CloudImage object instance containing the reference to the source file if this object points to a copy
	 *
	 * @var   static
	 *
	 * @since 2.4.0
	 */
	protected $source;

	/**
	 * The resize width
	 *
	 * @var   integer
	 *
	 * @since 2.4.0
	 */
	protected $width;

	/**
	 * The resize height
	 *
	 * @var   integer
	 *
	 * @since 2.4.0
	 */
	protected $height;

	/**
	 * The resize quality
	 *
	 * @var   integer
	 *
	 * @since 2.4.0
	 */
	protected $quality;

	/**
	 * The resize mode
	 *
	 * @var   integer
	 *
	 * @since 2.4.0
	 */
	protected $mode;

	/**
	 * The resized flag
	 *
	 * @var   boolean
	 *
	 * @since 2.4.0
	 */
	protected $resized = false;

	/**
	 * Get the local URL to file
	 *
	 * @param   bool  $absolute  Whether to retrieve the absolute path or not
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getUrl($absolute = false)
	{
		return CloudFactory::getCloud()->getImageUrl($this);
	}

	/**
	 * Method to get a custom resized copy of the same image
	 *
	 * @param   int  $width    Max width of the image
	 * @param   int  $height   Max height of the image
	 * @param   int  $quality  The output image quality in percentage [1-100]
	 * @param   int  $mode     Scale option for the image, see constants self::RESIZE_*
	 *
	 * @return  static
	 *
	 * @since   2.4.0
	 */
	public function getResized($width, $height, $quality = 60, $mode = ResizeImage::RESIZE_BOUND)
	{
		$image = new CloudImage($this->path, $this->id);

		return $image->setResized($width, $height, $quality, $mode);
	}

	/**
	 * Method to set the resize parameters
	 *
	 * @param   int  $width    Max width of the image
	 * @param   int  $height   Max height of the image
	 * @param   int  $quality  The output image quality in percentage [1-100]
	 * @param   int  $mode     Scale option for the image, see constants self::RESIZE_*
	 *
	 * @return  static
	 *
	 * @since   2.4.0
	 */
	public function setResized($width = 0, $height = 0, $quality = 60, $mode = ResizeImage::RESIZE_BOUND)
	{
		$this->width   = $width;
		$this->height  = $height;
		$this->quality = $quality;
		$this->mode    = $mode;
		$this->resized = true;

		return $this;
	}

	/**
	 * Magic method to read properties
	 *
	 * @param   string  $name
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function __get($key)
	{
		if (isset($this->$key))
		{
			return $this->$key;
		}

		return null;
	}
}
