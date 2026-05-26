<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Media\File;

use JFactory;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Cloud\CloudFactory;
use Sellacious\Media\File\AbstractMediaFile;

/**
 *  Cloud media object class
 *
 * @property   string  $path
 *
 * @since   2.4.0
 */
class MediaCloudFile extends AbstractMediaFile
{
	/**
	 * Get cloud path
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getPath($absolute = false)
	{
		if ($absolute)
		{
			return CloudFactory::getCloud()->getAbsolutePath($this->path);
		}

		return $this->path;
	}

	/**
	 * Get the cloud URL to file
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getUrl($absolute = false)
	{
		return CloudFactory::getCloud()->getFileUrl($this);
	}
}
