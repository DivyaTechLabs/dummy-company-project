<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Media\Cloud;

use Sellacious\Media\File\MediaCloudFile;
use Sellacious\Media\Image\CloudImage;

/**
 * The Interface of a Cloud Service Class
 * IMPORTANT: The constructor should not fail or throw an exception,
 * instead return false in isAvailable() call and handle the situation gracefully.
 *
 * @since   2.4.0
 */
interface CloudServiceInterface
{
	/**
	 * Method to check if credentials are available
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isAvailable();

	/**
	 * Method to get the credentials
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getCredentials();

	/**
	 * Get the cloud URL to file
	 *
	 * @param   MediaCloudFile  $file  The file object
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getFileUrl(MediaCloudFile $file);

	/**
	 * Get the cloud URL to Image
	 *
	 * @param   CloudImage  $image  The image object
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getImageUrl(CloudImage $image);

	/**
	 * Get the absolute path in cloud
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getAbsolutePath($path);

}
