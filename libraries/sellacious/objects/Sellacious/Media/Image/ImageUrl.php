<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Media\Image;

use Sellacious\Media\File\MediaUrl;

defined('_JEXEC') or die;

/**
 * Image url object class
 *
 * @since   2.4.0
 */
class ImageUrl extends MediaUrl implements ImageMediaInterface
{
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
		return $this;
	}
}
