<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\MetaTag;

defined('_JEXEC') or die;

use InvalidArgumentException;
use JText;
use Sellacious\Event\EventHelper;
use Sellacious\SEO\MetaTag\PageMeta\CategoryPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\SellerPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\ManufacturerPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\ProductPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\VariantPageMeta;

/**
 * Helper class for page meta
 *
 * @since    2.4.6
 */
class PageMetaHelper
{
	/**
	 * @var   AbstractPageMeta[]
	 *
	 * @since   2.4.6
	 */
	protected static $handlers;

	/**
	 * Load all the supported page meta handlers
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public static function load()
	{
		if (static::$handlers === null)
		{
			static::$handlers = array();

			static::register('product', ProductPageMeta::class);
			static::register('variant', VariantPageMeta::class);
			static::register('category', CategoryPageMeta::class);
			static::register('manufacturer', ManufacturerPageMeta::class);
			static::register('seller', SellerPageMeta::class);

			EventHelper::trigger('onLoadPageMetaHandlers', array('context' => 'com_distyman_seo.page.meta'));
		}
	}

	/**
	 * Register a new supported meta tag page
	 *
	 * @param   string  $page       Type of page
	 * @param   string  $className  Name of the class
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public static function register($page, $className)
	{
		if (class_exists($className))
		{
			static::$handlers[$page] = new $className;
		}
	}

	/**
	 * Un-register a registered meta tag page/type
	 *
	 * @param   string  $page  Type of page
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public static function unregister($page)
	{
		unset(static::$handlers[$page]);
	}

	/**
	 * Retrieve page meta handler
	 *
	 * @param   string   $page      Name of the page
	 * @param   integer  $recordId  Record id of the page
	 *
	 * @return  AbstractPageMeta
	 *
	 * @since   2.4.6
	 */
	public static function getHandler($page, $recordId = 0)
	{
		static::load();

		if (!isset(static::$handlers[$page]))
		{
			throw new InvalidArgumentException(JText::_('COM_DISTYMAN_SEO_METATAG_PAGE_HANDLER_NOT_FOUND'));
		}

		$class = static::$handlers[$page];

		$class->setRecordId($recordId);

		return $class;
	}
}
