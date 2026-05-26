<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Barcode;

use Exception;
use InvalidArgumentException;
use JFactory;
use Joomla\Registry\Registry;
use JText;
use RuntimeException;
use Sellacious\Barcode\Barcode\AbstractBarcode;
use Sellacious\Barcode\Barcode\ArbitraryBarcode;
use Sellacious\Barcode\Barcode\EAN13Barcode;
use Sellacious\Barcode\Barcode\EAN8Barcode;
use Sellacious\Barcode\Barcode\ISBNBarcode;
use Sellacious\Barcode\Barcode\ISSNBarcode;
use Sellacious\Barcode\Barcode\ITF14Barcode;
use Sellacious\Barcode\Barcode\JAN13Barcode;
use Sellacious\Barcode\Barcode\UPCABarcode;
use Sellacious\Barcode\Barcode\UPCEBarcode;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use SellaciousHelper;

defined('_JEXEC') or die;

/**
 * Barcodes helper
 *
 * @since   2.4.0
 */
class BarcodeHelper
{
	/**
	 * @var    AbstractBarcode[]
	 *
	 * @since   2.4.0
	 */
	protected static $handlers;

	/**
	 * Load all the supported barcode types
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function load()
	{
		if (static::$handlers === null)
		{
			static::$handlers = array();

			static::register('barcode', ArbitraryBarcode::class);
			static::register('ean8', EAN8Barcode::class);
			static::register('ean13', EAN13Barcode::class);
			static::register('isbn', ISBNBarcode::class);
			static::register('issn', ISSNBarcode::class);
			static::register('itf14', ITF14Barcode::class);
			static::register('jan13', JAN13Barcode::class);
			static::register('upca', UPCABarcode::class);
			static::register('upce', UPCEBarcode::class);

			EventHelper::trigger('onLoadBarcodeTypes', array('com_sellacious.barcode'));
		}
	}

	/**
	 * Register a new supported barcode type
	 *
	 * @param   string  $type
	 * @param   string  $className
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function register($type, $className)
	{
		if (class_exists($className))
		{
			static::$handlers[$type] = new $className;
		}
	}

	/**
	 * Un-register a registered barcode type
	 *
	 * @param   string  $type
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function unregister($type)
	{
		unset(static::$handlers[$type]);
	}

	/**
	 * Get the names of all supported barcode types
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public static function getTypes()
	{
		static::load();

		$types = array();

		foreach (static::$handlers as $name => $handler)
		{
			$types[$name] = $handler->getLabel();
		}

		return $types;
	}

	/**
	 * Get the names of all supported barcode fields
	 *
	 * NOTE: This is a placeholder method to keep this compatible with current barcode implementation.
	 * This needs to be re-implemented in a better way.
	 *
	 * @param   string  $scope
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function getFields($scope = null)
	{
		static $cache = array();

		if (!isset($cache[$scope]))
		{
			static::load();

			$fields = array();

			if (isset(static::$handlers['barcode']))
			{
				if ($scope === null || $scope === 'product')
				{
					$fields['product_barcode'] = JText::_('COM_SELLACIOUS_PRODUCT_BARCODE_FIELD_PRODUCT_BARCODE');
				}

				if ($scope === null || $scope === 'seller')
				{
					$fields['seller_barcode'] = JText::_('COM_SELLACIOUS_PRODUCT_BARCODE_FIELD_SELLER_BARCODE');
				}
			}

			if ($scope === null || $scope === 'product')
			{
				foreach (static::$handlers as $name => $handler)
				{
					if ($name !== 'barcode')
					{
						$fields[$name] = $handler->getLabel();
					}
				}
			}

			$cache[$scope] = $fields;
		}

		return $cache[$scope];
	}

	/**
	 * Check if the given value is valid for the barcode type
	 *
	 * @param   string  $type
	 * @param   string  $value
	 * @param   bool    $strict
	 *
	 * @return  bool
	 *
	 * @throws  InvalidArgumentException
	 *
	 * @since   2.4.0
	 */
	public static function validate($type, $value, $strict = false)
	{
		static::load();

		if (!isset(static::$handlers[$type]))
		{
			throw new InvalidArgumentException(JText::sprintf('Barcode type "%s" is not supported', $type));
		}

		return static::$handlers[$type]->validate($value, $strict);
	}

	/**
	 * Method to retrieve globally enabled barcode fields
	 *
	 * @param   string  $scope
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function getGlobalFields($scope = null)
	{
		static $cache;

		if (!isset($cache[$scope]))
		{
			$config        = ConfigHelper::getInstance('com_sellacious');
			$selected      = $config->getArray('allowed_barcode_fields');
			$cache[$scope] = $selected ? array_intersect_key(static::getFields($scope), array_flip($selected)) : array();
		}

		return $cache[$scope];
	}

	/**
	 * Method to get allowed barcode fields for selected categories
	 *
	 * @param   int[]   $pks      Array of product category ids
	 * @param   string  $scope    Whether to include only product or seller barcodes
	 * @param   bool    $inherit  Whether to inherit from parent category
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	protected static function getCategoryFields($pks = null, $scope = null, $inherit = false)
	{
		if (is_array($pks) && count($pks) === 0)
		{
			return array();
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if (!$config->getBool('use_category_barcodes'))
		{
			return array();
		}

		$candidates = array_diff_key(static::getFields($scope), static::getGlobalFields($scope));

		if (count($candidates) === 0)
		{
			return array();
		}

		try
		{
			$helper = SellaciousHelper::getInstance();
		}
		catch (Exception $e)
		{
			return array();
		}

		$db     = JFactory::getDbo();
		$filter = array(
			'list.select' => 'a.id, a.params',
			'list.where'  => array(
				'a.type LIKE ' . $db->q($db->escape('product/', true) . '%', false),
				'a.params LIKE ' . $db->q('%' . $db->escape('allowed_barcode_fields', true) . '%', false),
			),
			'state'       => 1,
		);

		// If no category selected we'll use all product categories
		if ($pks)
		{
			$filter['id'] = $inherit ? $helper->category->getParents($pks, true) : $pks;
		}

		$iterator = $helper->category->getIterator($filter);
		$columns  = array();

		foreach ($iterator as $category)
		{
			$params = new Registry($category->params);
			$cols   = (array) $params->get('allowed_barcode_fields');

			foreach ($cols as $name)
			{
				if (isset($candidates[$name]))
				{
					$columns[$name] = $candidates[$name];

					unset($candidates[$name]);

					// Exhausted all fields, exit
					if (!$candidates)
					{
						break 2;
					}
				}
			}
		}

		return $columns;
	}

	/**
	 * Get the barcode fields used in either global or any product category
	 *
	 * @param   string  $scope       Whether to include only product, seller or both scope of barcodes
	 * @param   int[]   $categories  Array of product category ids, null to use all categories, empty array for no categories
	 * @param   bool    $inherit     Whether to inherit from parent category
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function getUsedFields($scope = null, $categories = null, $inherit = true)
	{
		$one = static::getGlobalFields($scope);
		$two = static::getCategoryFields($categories, $scope, $inherit);

		return array_merge($one, $two);
	}

	/**
	 * Get a list of barcode fields that are candidate for unique key
	 *
	 * @param   string  $scope
	 * @param   int[]   $categories
	 * @param   bool    $inherit
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function getUniqueFields($scope = null, array $categories = null, $inherit = true)
	{
		static $ub;
		static $cache = array();

		$key = '*';

		if (is_array($categories))
		{
			sort($categories, SORT_NUMERIC);

			$key = implode(':', $categories);
		}

		if (isset($cache[$key]))
		{
			return $cache[$key];
		}

		if ($ub === null)
		{
			$ub      = array();
			$config  = ConfigHelper::getInstance('com_sellacious');
			$uniques = $config->getArray('product_unique_fields');

			foreach ($uniques as $u)
			{
				// Todo: Improve this dot notation values to something better
				if (strpos($u, '.barcodes.') !== false)
				{
					list($_scope, $key) = explode('.barcodes.', $u);
					$_scope             = $_scope === 'basic' ? 'product' : $_scope;

					if ($scope === null || $_scope === $scope)
					{
						if ($key !== 'barcode')
						{
							$ub[$key] = true;
						}
						elseif ($scope)
						{
							$ub[$scope . '_barcode'] = true;
						}
						else
						{
							$ub['product_barcode'] = true;
							$ub['seller_barcode']  = true;
						}
					}
				}
			}
		}

		if ($ub)
		{
			$fields = BarcodeHelper::getUsedFields($scope, $categories, $inherit);

			$cache[$key] = array_intersect_key($fields, $ub);
		}
		else
		{
			$cache[$key] = array();
		}

		return $cache[$key];
	}

	/**
	 * Method to check for a duplicate barcode if already exists
	 *
	 * @param   string  $col        Name of the barcode field to search for
	 * @param   mixed   $value      Value of the barcode field
	 * @param   array   $except     The candidate record
	 * @param   int     $sellerUid  The seller user id
	 *
	 * @return  bool
	 *
	 * @throws  RuntimeException
	 *
	 * @since   2.4.0
	 */
	public static function hasDuplicate($col, $value, array $except = array(), $sellerUid = 0)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('id')->from($db->qn('#__sellacious_pvs_barcodes'))->where($db->qn($col) . ' = ' . $db->q($value));

		// Belongs to some 'product' or 'variant'
		$query->where('(product_id > 0 OR variant_id > 0)');

		// Belong to specific '*sx', including zero
		$query->where('seller_uid = ' . (int) $sellerUid);

		// Except given 'product'
		foreach ($except as $k => $v)
		{
			$query->where($db->qn($k) . ' != ' . $db->q($v));
		}

		return (bool) $db->setQuery($query)->loadResult();
	}
}
