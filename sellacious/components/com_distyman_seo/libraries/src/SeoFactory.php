<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO;

use InvalidArgumentException;
use JText;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\SEO\Indexing\Indexer\AbstractUrlIndexer;
use Sellacious\SEO\Sitemap\Format\SitemapFormatInterface;

/**
 * Class to handle sitemap handler classes
 *
 * @package  Sellacious
 *
 * @since    2.4.4
 */
class SeoFactory
{
	/**
	 * List of all registered url indexer classes
	 *
	 * @var   string[]
	 *
	 * @since   2.4.4
	 */
	protected static $indexers = [];

	/**
	 * List of all registered sitemap format classes
	 *
	 * @var   string[]
	 *
	 * @since   2.4.5
	 */
	protected static $formats = [];

	/**
	 * Register a url indexer
	 *
	 * @param   string  $name       The name of the sitemap
	 * @param   string  $className  The url indexer class FQN
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public static function addIndexer($name, $className)
	{
		static::load();

		if (!is_subclass_of($className, AbstractUrlIndexer::class))
		{
			throw new InvalidArgumentException(JText::sprintf('COM_DISTYMAN_SEO_URL_INDEXER_NOT_VALID_EXCEPTION', $name));
		}

		static::$indexers[$name] = $className;
	}

	/**
	 * Method to get a new instance of a **registered** indexer using its name
	 *
	 * @param   string  $name
	 *
	 * @return  AbstractUrlIndexer
	 *
	 * @throws  InvalidArgumentException
	 *
	 * @since   2.4.4
	 */
	public static function getIndexer($name)
	{
		static::load();

		if (!array_key_exists($name, static::$indexers))
		{
			throw new InvalidArgumentException(JText::sprintf('COM_DISTYMAN_SEO_URL_INDEXER_NOT_FOUND_EXCEPTION', $name));
		}

		$className = static::$indexers[$name];

		return new $className($name);
	}

	/**
	 * Method to get a list of all registered indexers
	 *
	 * @return  string[]
	 *
	 * @since   2.4.4
	 */
	public static function getIndexers()
	{
		static::load();

		return static::$indexers;
	}

	/**
	 * Register a sitemap format
	 *
	 * @param   string  $name       The name of the format
	 * @param   string  $className  The sitemap format class FQN
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public static function addFormat($name, $className)
	{
		static::load();

		if (!is_subclass_of($className, SitemapFormatInterface::class))
		{
			throw new InvalidArgumentException(JText::sprintf('COM_DISTYMAN_SEO_FORMAT_NOT_VALID_EXCEPTION', $name));
		}

		static::$formats[$name] = $className;
	}

	/**
	 * Method to get the sitemap format
	 *
	 * @param   string  $name
	 *
	 * @return  SitemapFormatInterface
	 *
	 * @throws  InvalidArgumentException
	 *
	 * @since   2.4.5
	 */
	public static function getFormat($name = null)
	{
		static::load();

		if (!$name)
		{
			$config = ConfigHelper::getInstance('com_distyman_seo');
			$name   = $config->get('sitemap_format', 'xml');
		}

		if (!array_key_exists($name, static::$formats))
		{
			throw new InvalidArgumentException(JText::sprintf('COM_DISTYMAN_SEO_FORMAT_NOT_FOUND_EXCEPTION', $name));
		}

		$className = static::$formats[$name];

		return new $className;
	}

	/**
	 * Load the url indexers
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected static function load()
	{
		static $loaded;

		if (!$loaded)
		{
			$loaded = true;

			EventHelper::trigger('onLoadHandlers', array('context' => 'com_distyman_seo'));
		}
	}
}
