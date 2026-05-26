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

use JEventDispatcher;
use Joomla\CMS\Uri\Uri;

/**
 * Image object class
 *
 * @property   string  $path
 *
 * @since   1.7.0
 */
class MediaFile extends AbstractMediaFile
{
	/**
	 * Get local filesystem path
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   1.7.0
	 */
	public function getPath($absolute = false)
	{
		return $absolute ? JPATH_ROOT . '/' . $this->path : $this->path;
	}

	/**
	 * Get the local URL to file
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   1.7.0
	 */
	public function getUrl($absolute = false)
	{
		$path = ltrim($this->path, '/');

		return $absolute ? Uri::root() . $path : Uri::root(true) . '/' . $path;
	}

	/**
	 * Get the direct download URL to file.
	 * This can be intercepted by cloud plugins to provide alternate links. Local links will not be returned.
	 *
	 * @return  string
	 *
	 * @deprecated   For cloud support use MediaCloudFile class object instead
	 *
	 * @since   2.4.0
	 */
	public function getCloudUrl()
	{
		$url        = null;
		$dispatcher = JEventDispatcher::getInstance();

		if ($this->id)
		{
			$dispatcher->trigger('onRequestMediaDownloadUrl', array('sellacious.media', $this->id, &$url));
		}
		else
		{
			$dispatcher->trigger('onRequestFileDownloadUrl', array('sellacious.media', $this->path, &$url));
		}

		return $url;
	}
}
