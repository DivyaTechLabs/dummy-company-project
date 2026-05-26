<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\ProductsFilter;

use Exception;
use JApplicationCms;
use JDocumentHtml;
use JFactory;
use JModuleHelper;
use JObject;
use Joomla\String\Normalise;
use ModSellaciousFilters;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Event\EventHelper;
use SellaciousHelper;

defined('_JEXEC') or die;

/**
 * Filter Class
 *
 * @package  Sellacious\ProductsFilter
 *
 * @since    2.4.0
 */
abstract class AbstractFilter
{
	/**
	 * List of registered vue templates
	 *
	 * @var  array
	 *
	 * @since   2.4.0
	 */
	protected static $templates = array();

	/**
	 * Name for this filter class
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $name;

	/**
	 * Global application instance
	 *
	 * @var  JApplicationCms
	 *
	 * @since   2.4.0
	 */
	protected $app;

	/**
	 * Sellacious helper instance
	 *
	 * @var  SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * AbstractFilter Constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		$this->app    = JFactory::getApplication();
		$this->helper = SellaciousHelper::getInstance();
	}

	/**
	 * Get the name for this form
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		if (!$this->name)
		{
			preg_match('/[^\\\]+$/', static::class, $matches);

			$this->name = strtolower(Normalise::toUnderscoreSeparated(Normalise::fromCamelCase($matches[0])));
		}

		return $this->name;
	}

	/**
	 * Method to get the filter configuration setting
	 *
	 * @param   string  $key      Registry path format identifier (e.g. 'user.category.default')
	 * @param   mixed   $default  Optional default value, returned if the internal value is null.
	 *
	 * @return  mixed  Value of entry or null
	 *
	 * @since   2.4.0
	 */
	public function getCfg($key, $default = null)
	{
		return ModSellaciousFilters::getCfg($key, $default);
	}

	/**
	 * Method to get the object data for frontend rendering
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function getRenderData()
	{
		// Override if needed

		return null;
	}

	/**
	 * Method to render the frontend filter vue templates
	 *
	 * @param   string  $prefix
	 * @param   string  $name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function renderTemplates($prefix, $name = null)
	{
		$name = $name ?: $this->getName();
		$path = JModuleHelper::getLayoutPath('mod_sellacious_filters', 'default_' . $name . '.vue');

		$this->loadTemplate($prefix . $name, $path);
	}

	/**
	 * Method to render the frontend filter vue template
	 *
	 * @param   string  $templateId
	 * @param   string  $path
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadTemplate($templateId, $path)
	{
		if (!isset(static::$templates[$templateId]))
		{
			static::$templates[$templateId] = $path;

			ob_start();
			include $path;
			$contents = ob_get_clean();

			/** @var  JDocumentHtml $doc */
			$doc = JFactory::getDocument();
			$tag = sprintf('<script type="text/x-template" id="%s">%s</script>', $templateId, $contents);

			$doc->addCustomTag($tag);
		}
	}

	/**
	 * Method to compute and assign the values to be cached for the filter to work
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function buildCacheData()
	{
		// Override if needed
	}

	/**
	 * Method to populate the state with the filter values submitted
	 *
	 * @param   JObject  $state  The module state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function populateState(JObject $state)
	{
		// Override if needed
	}

	/**
	 * Method to apply the filter to search query using the state with values submitted
	 *
	 * @param   ProductsCacheReader  $loader  The cache reader object instance
	 * @param   JObject              $state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addFilter(ProductsCacheReader $loader, JObject $state)
	{
		// Override if needed
	}

	/**
	 * Get the list options for this filter section
	 *
	 * @param   JObject  $state
	 * @param   bool     $showAll
	 * @param   array    $params
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getOptions(JObject $state, $showAll = false, array $params = null)
	{
		// Override if needed

		return null;
	}

	/**
	 * Method to prepare the list query for cache loader
	 *
	 * @param   ProductsCacheReader  $loader
	 * @param   JObject              $state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function prepareLoader(ProductsCacheReader $loader, JObject $state)
	{
		$this->processQuery($loader, $state);

		$arguments = array(
			'context' => 'com_sellacious.products',
			'loader'  => &$loader,
			'state'   => &$state,
			'scope'   => 'filter.' . $this->getName(),
		);

		EventHelper::trigger('onFetchCacheItems', $arguments);
	}

	/**
	 * Method to process the list query with filters and sorting
	 *
	 * @param   ProductsCacheReader  $loader
	 * @param   JObject              $state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function processQuery(ProductsCacheReader $loader, JObject $state)
	{
		$tag = JFactory::getLanguage()->getTag();

		$loader->filterValue('language', array($tag, '*', ''));

		$catId = $state->get('filter.category_id', 1);

		if ($catId > 1)
		{
			try
			{
				$tmp = new ProductsCacheReader;

				$tmp->setFrom('products_' . $catId);
				$tmp->getItem();

				$loader->setFrom('products_' . $catId);
			}
			catch (Exception $e)
			{
				$loader->fallacy();
			}
		}

		$storeId = $state->get('filter.shop_uid');

		if ($storeId > 0)
		{
			$loader->filterValue('seller_uid', (int) $storeId);
		}

		$loader->addFilter(new FilterElement('>', 'is_visible', 0));

		// If variants are configured to be shown as option to product but still to remain hidden
		$config       = ConfigHelper::getInstance('com_sellacious');
		$multiVariant = $config->get('multi_variant', 0);

		if ($multiVariant == 3)
		{
			$loader->addFilter(new FilterElement('=', 'variant_id', 0));
		}
	}
}
