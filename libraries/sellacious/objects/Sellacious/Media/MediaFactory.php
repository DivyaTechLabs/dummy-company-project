<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Media;

defined('_JEXEC') or die;

use RuntimeException;
use Sellacious\Event\EventHelper;
use Sellacious\Media\Management\MediaScope;

/**
 * Factory class to handle all scopes
 *
 * @since   2.4.1
 */
class MediaFactory
{
	/**
	 * List of all registered media scopes
	 *
	 * @var     MediaScope[]
	 *
	 * @since   2.4.1
	 */
	protected static $scopes = [];

	/**
	 * Load the media scopes
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	protected static function load()
	{
		static $loaded;

		if (!$loaded)
		{
			$loaded = true;

			EventHelper::trigger('onLoadMediaScopes', array('context' => 'com_distyman_media'));
		}
	}

	/**
	 * Register media scopes
	 *
	 * @param   MediaScope  $scope  The media scope
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public static function addScope(MediaScope $scope)
	{
		static::load();

		$key = $scope->component . '.' . $scope->context . '.' . $scope->field;

		static::$scopes[$key] = $scope;
	}

	/**
	 * Method to get the registered scopes
	 *
	 * @return  MediaScope[]
	 *
	 * @since   2.4.1
	 */
	public static function getScopes()
	{
		static::load();

		return static::$scopes;
	}

	/**
	 * Method to get a registered scope
	 *
	 * @param   string  $component  The component name
	 * @param   string  $context    The context name
	 * @param   string  $field      The $field name
	 *
	 * @return  MediaScope
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.1
	 */
	public static function getScope($component, $context, $field)
	{
		static::load();

		$key = $component . '.' . $context . '.' . $field;

		if (!isset(static::$scopes[$key]))
		{
			throw new RuntimeException('Unable to find scope : ' . $key);
		}

		return static::$scopes[$key];
	}
}
