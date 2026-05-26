<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\Google;

use JCache;
use JFactory;
use Sellacious\Media\File\MediaFile;

/**
 * Handles multiple keys for usage, it handles expired keys automatically internally
 *
 * @package   Sellacious
 *
 * @since   2.5.1
 */
class KeyManager
{
	/**
	 * @var   string
	 *
	 * @since   2.5.1
	 */
	protected $id;

	/**
	 * @var   array
	 *
	 * @since   2.5.1
	 */
	protected $keys = [];

	/**
	 * @param   string  $id    The id which will be used to identify context on jcache
	 * @param   array   $keys  The list of keys which can be used
	 *
	 * @since   2.5.1
	 */
	public function __construct($id, $keys = [])
	{
		$this->id = $id;

		foreach ($keys as $key)
		{
			/** @var MediaFile $key */
			// As of now we only support file base key for this key manager
			$this->keys[$key->getPath(true)] = $key;
		}
	}

	/**
	 * Get valid key which is not expired
	 *
	 * @return  false|string
	 *
	 * @since   2.5.1
	 */
	public function getNotExpiredKey()
	{
		$jcache  = JCache::getInstance();
		$groups  = explode('.', $this->id);
		$id      = array_pop($groups);
		$group   = implode('.', $groups);
		$expired = $jcache->get($id, $group);

		$now = JFactory::getDate();

		foreach ($this->keys as $i => $key)
		{
			if (!isset($expired[$i]) || $now->diff(JFactory::getDate($expired[$i]))->days >= 1)
			{
				unset($expired[$i]);

				$jcache->store($expired, $id, $group);

				return $i;
			}
		}

		return false;
	}

	/**
	 * Set a key as expired key
	 *
	 * @param   string  $key  The identifier of key which needs to marked as expired
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	public function expire($key)
	{
		$jcache  = JCache::getInstance();
		$groups  = explode('.', $this->id);
		$id      = array_pop($groups);
		$group   = implode('.', $groups);
		$expired = $jcache->get($id, $group);

		if (!$expired)
		{
			$expired = [];
		}

		$expired[$key] = JFactory::getDate();

		$jcache->store($expired, $id, $group);
	}
}
