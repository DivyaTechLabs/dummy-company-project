<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\ProductsFilter\AbstractFilter;
use Sellacious\ProductsFilter\Attributes;
use Sellacious\ProductsFilter\AttributesCore;
use Sellacious\ProductsFilter\AttributesGlobal;
use Sellacious\ProductsFilter\AttributesVariant;
use Sellacious\ProductsFilter\Category;
use Sellacious\ProductsFilter\FreeShipping;
use Sellacious\ProductsFilter\ItemCondition;
use Sellacious\ProductsFilter\Manufacturer;
use Sellacious\ProductsFilter\Price;
use Sellacious\ProductsFilter\Search;
use Sellacious\ProductsFilter\Seller;
use Sellacious\ProductsFilter\ShippableLocation;
use Sellacious\ProductsFilter\SpecialCategory;
use Sellacious\ProductsFilter\Stock;
use Sellacious\ProductsFilter\DeliveryPickupAvailability;

JLoader::registerNamespace('Sellacious\ProductsFilter', __DIR__ . '/filters', false, false, 'psr4');

/**
 * @package  Sellacious\ProductsFilter
 *
 * @since   2.4.0
 */
class ModSellaciousFilters
{
	/**
	 * This object's singleton instance
	 *
	 * @var  static[]
	 *
	 * @since   2.4.0
	 */
	protected static $instances = array();

	/**
	 * The list of filters assigned
	 *
	 * @var   AbstractFilter[]
	 *
	 * @since   2.4.0
	 */
	protected static $filters = array();

	/**
	 * Global application instance
	 *
	 * @var  JApplicationCms
	 *
	 * @since   2.4.0
	 */
	protected $app;

	/**
	 * The cache reader object instance
	 *
	 * @var   ProductsCacheReader
	 *
	 * @since   2.4.0
	 */
	protected $loader;

	/**
	 * The module object
	 *
	 * @var   stdClass
	 *
	 * @since   2.4.0
	 */
	protected $module;

	/**
	 * The module state
	 *
	 * @var   JObject
	 *
	 * @since   2.4.0
	 */
	protected static $state;

	/**
	 * Constructor
	 *
	 * @param   stdClass  $module
	 *
	 * @since   2.4.0
	 */
	private function __construct($module)
	{
		try
		{
			$this->app    = JFactory::getApplication();
			$this->module = $module;
		}
		catch (Exception $e)
		{
		}
	}

	/**
	 * Get the object's singleton instance
	 *
	 * @param   stdClass  $module
	 * @param   Registry  $params
	 *
	 * @return  static
	 *
	 * @since   2.4.0
	 */
	public static function getInstance($module, Registry $params = null)
	{
		if (!isset(static::$instances[$module->id]))
		{
			if ($params)
			{
				$module->params = $params;
			}
			elseif (isset($module->params) && is_string($module->params))
			{
				$module->params = new Registry($module->params);
			}
			else
			{
				$module->params = new Registry;
			}

			static::$instances[$module->id] = new static($module);
		}

		return static::$instances[$module->id];
	}

	/**
	 * Method to perform the rendering of the module
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function render()
	{
		include JModuleHelper::getLayoutPath($this->module->module);
	}

	/**
	 * Method to get the object data for frontend rendering
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getRenderData()
	{
		$filters = array();

		foreach ($this->getFilters() as $name => $filter)
		{
			$filters[$name] = $filter->getRenderData();
		}

		return $filters;
	}

	/**
	 * Method to load the vue templates for filter blocks
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function renderTemplates()
	{
		foreach (static::getFilters() as $name => $filter)
		{
			$filter->renderTemplates('mod-filter-section-');
		}
	}

	/**
	 * Check whether the module should be displayed on current page
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isValid()
	{
		$option = $this->app->input->get('option');
		$view   = $this->app->input->get('view');

		return $option === 'com_sellacious' && in_array($view, array('products', 'store', 'stores'), true);
	}

	/**
	 * Method to load all supported filters
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function loadFilters()
	{
		$enabled  = static::getCfg('sections.enabled');
		$disabled = static::getCfg('sections.disabled');
		$enabled  = array_filter(explode(':', $enabled), 'strlen');
		$disabled = array_filter(explode(':', $disabled), 'strlen');

		$filters = array(
			'search'                       => Search::class,
			'category'                     => Category::class,
			'attributes'                   => Attributes::class,
			'core_attributes'              => AttributesCore::class,
			'variant_attributes'           => AttributesVariant::class,
			'global_attributes'            => AttributesGlobal::class,
			'free_shipping'                => FreeShipping::class,
			'item_condition'               => ItemCondition::class,
			'price'                        => Price::class,
			'shippable_location'           => ShippableLocation::class,
			'special_category'             => SpecialCategory::class,
			'stock'                        => Stock::class,
			'delivery_pickup_availability' => DeliveryPickupAvailability::class
		);

		$app = JFactory::getApplication();

		if ($app->input->getCmd('view') !== 'store')
		{
			$filters['seller'] = Seller::class;
		}

		if (!$app->input->getInt('manufacturer_id'))
		{
			$filters['manufacturer'] = Manufacturer::class;
		}

		$helper     = SellaciousHelper::getInstance();
		$dispatcher = $helper->core->loadPlugins();

		$dispatcher->trigger('onLoadProductFilters', array('context' => 'com_sellacious.products', 'filters' => &$filters));

		// If enabled and disabled both list is empty use all, else
		if (!$enabled && !$disabled)
		{
			$enabled = array_keys($filters);
		}

		if (in_array('attributes', $enabled))
		{
			$enabled = array_diff($enabled, array('core_attributes', 'variant_attributes', 'global_attributes'));
		}

		foreach ($enabled as $name)
		{
			if (isset($filters[$name]) && class_exists($filters[$name]))
			{
				$className = $filters[$name];

				static::$filters[$name] = new $className;
			}
		}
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
	public static function getCfg($key, $default = null)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		return $config->get('sellacious_filters.'. $key, $default);
	}

	/**
	 * Get the list options for this filter section
	 *
	 * @param   string   $name     The filter name
	 * @param   JObject  $state    The filter values
	 * @param   bool     $showAll  Whether to show all options or use defined limit
	 * @param   array    $params   Any other parameters specific to filter class
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getOptions($name, JObject $state, $showAll = false, $params = null)
	{
		return ($filter = static::getFilter($name)) ? $filter->getOptions($state, $showAll, $params) : null;
	}

	/**
	 * Method to get the filter state object
	 *
	 * @param   JObject  $state  The module state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function setState(JObject $state)
	{
		static::$state = $state;
	}

	/**
	 * Method to get the filter state object
	 *
	 * @return  JObject
	 *
	 * @since   2.4.0
	 */
	public static function getState()
	{
		return static::$state;
	}

	/**
	 * Method to populate the filter state object
	 *
	 * @param   JObject  $state  The module state
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function populateState(JObject $state)
	{
		static::setState($state);

		foreach (static::getFilters() as $filter)
		{
			try
			{
				$filter->populateState($state);
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::ERROR);
			}
		}
	}

	/**
	 * Method to set query filter populate the filter state object
	 *
	 * @param   ProductsCacheReader  $loader  The cache reader object instance
	 * @param   JObject              $state   The model state, used only if not already bound
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function setQueryFilter(ProductsCacheReader $loader, JObject $state = null)
	{
		foreach (static::getFilters() as $filter)
		{
			try
			{
				if (!static::$state)
				{
					static::$state = $state ?: new JObject;
				}

				$filter->addFilter($loader, static::$state);
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::ERROR);
			}
		}
	}

	/**
	 * Get the list of all filter instances indexed by name
	 *
	 * @return  AbstractFilter[]
	 *
	 * @since   2.4.0
	 */
	public static function getFilters()
	{
		if (!static::$filters)
		{
			try
			{
				static::loadFilters();
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::ERROR);

				static::$filters = array();
			}
		}

		return static::$filters;
	}

	/**
	 * Get the filter instance by name if it exists
	 *
	 * @param   string  $name
	 *
	 * @return  AbstractFilter
	 *
	 * @since   2.4.0
	 */
	public function getFilter($name)
	{
		$filters = static::getFilters();

		return isset($filters[$name]) ? $filters[$name] : null;
	}

	/**
	 * Retrieve the parameters required to render the module
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getPageParams()
	{
		$option = $this->app->input->get('option');
		$view   = $this->app->input->get('view');
		$state  = static::$state->getProperties();

		unset($state['task'], $state['parameters.menu']);

		$registry = new Registry;
		$registry->loadArray($state, true);

		return array(
			'option'  => $option,
			'view'    => $view,
			'module'  => $this->module,
			'filters' => (object) $this->getRenderData(),
			'state'   => $registry->get('filter', new stdClass),
		);
	}
}
