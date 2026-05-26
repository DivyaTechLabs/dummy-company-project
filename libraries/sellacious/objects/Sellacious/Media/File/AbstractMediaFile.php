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

use JEventDispatcher;
use Joomla\CMS\Uri\Uri;

/**
 * Abstract media object class
 *
 * @property   string  $path
 *
 * @since   2.4.0
 */
abstract class AbstractMediaFile
{
	/**
	 * The name of the file this object points to
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $name;

	/**
	 * The id of the entry in db
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $id;

	/**
	 * The path to the file this object points to
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $path;

	/**
	 * The protected flag
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $protected;

	/**
	 * Constructor
	 *
	 * @param   string  $path
	 * @param   int     $id
	 *
	 * @since   2.4.0
	 */
	public function __construct($path, $id = null)
	{
		$this->path = $path;
		$this->id   = $id;
	}

	/**
	 * Get local filesystem path
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	abstract public function getPath($absolute = false);


	/**
	 * Get the local URL to file
	 *
	 * @param   bool  $absolute
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	abstract public function getUrl($absolute = false);

	/**
	 * Make this class directly accessible to string operations
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function __toString()
	{
		return $this->path;
	}

	/**
	 * Get the name of the file
	 *
	 * @return   string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return $this->name;
	}

	/**
	 * Get the id of the file
	 *
	 * @return   int
	 *
	 * @since   2.5.3
	 */
	public function getId()
	{
		return $this->id;
	}

	/**
	 * Set the name of the file
	 *
	 * @param   string  $name
	 *
	 * @since   2.4.0
	 */
	public function setName($name)
	{
		$this->name = $name;
	}

	/**
	 * Get the protected flag
	 *
	 * @return   boolean
	 *
	 * @since   2.4.0
	 */
	public function isProtected()
	{
		return $this->protected;
	}

	/**
	 * Set the protected flag
	 *
	 * @param   boolean  $protected
	 *
	 * @return   void
	 *
	 * @since   2.4.0
	 */
	public function setProtected($protected)
	{
		$this->protected = $protected;
	}
}
