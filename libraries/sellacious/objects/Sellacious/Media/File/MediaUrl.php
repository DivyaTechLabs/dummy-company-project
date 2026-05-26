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

use Joomla\CMS\Uri\Uri;

/**
 *  External media object class
 *
 * @property   string  $path
 *
 * @since   2.4.0
 */
class MediaUrl extends AbstractMediaFile
{
	/**
	 * Get local filesystem path
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getPath($absolute = false)
	{
		if (parse_url($this->path, PHP_URL_SCHEME) == '')
		{
			return $absolute ?  JPATH_ROOT . '/' . $this->path : $this->path;
		}

		return $this->path;
	}

	/**
	 * Get the local URL to file
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getUrl($absolute = false)
	{
		if (parse_url($this->path, PHP_URL_SCHEME) == '')
		{
			return $absolute ? Uri::root() . $this->path : Uri::root(true) . '/' . $this->path;
		}

		return $this->path;
	}
}
