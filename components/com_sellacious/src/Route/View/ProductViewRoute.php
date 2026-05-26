<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Component\ComSellacious\Route\View;

use Exception;
use InvalidArgumentException;
use JFactory;
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Sellacious\Component\ComSellacious\Route\BaseViewRoute;
use Sellacious\Component\ComSellacious\Route\Traits\PreprocessRouteTrait;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;

defined('_JEXEC') or die;

/**
 * ProductViewRoute
 *
 * Route: /MFR-SLUG/CATEGORY-LEVEL-1-SLUG/MFR-SKU-SLUG/[VARIANT-SLUG]?S=[SELLER-SLUG]
 *
 * @since  2.4.1
 */
class ProductViewRoute extends BaseViewRoute
{
	use PreprocessRouteTrait;

	/**
	 * Helper instance
	 *
	 * @var   SellaciousHelper
	 *
	 * @since   2.4.1
	 */
	protected $helper;

	/**
	 * Whether multi-variant is enabled
	 *
	 * @var   bool
	 *
	 * @since   2.4.1
	 */
	protected $multiVariant;

	/**
	 * Whether multi-seller is enabled
	 *
	 * @var   bool
	 *
	 * @since   2.4.1
	 */
	protected $multiSeller;

	/**
	 * Constructor
	 *
	 * @param   string  $name
	 *
	 * @since   2.4.1
	 */
	public function __construct($name = 'product')
	{
		parent::__construct('com_sellacious', $name, [], 'p');

		try
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			$this->multiVariant = $config->getBool('multi_variant');
			$this->multiSeller  = $config->getBool('multi_seller');

			$this->helper = SellaciousHelper::getInstance();
		}
		catch (Exception $e)
		{
			// Pass
		}
	}

	/**
	 * Get the sef route segments for the given query URL
	 *
	 * @param   array  $query  The URL query parameters
	 *
	 * @return  array  The generated segments
	 *
	 * @since   2.4.1
	 */
	public function build(array &$query)
	{
		// It's important to quit here because Joomla may already
		// have found a matching menu item, and we do NOT have the record id value to use
		if (!isset($query[$this->key]))
		{
			return [];
		}

		// If the code is not parseable, leave it
		$parsed = $this->helper->product->parseCode($query[$this->key], $productId, $variantId, $sellerUid);

		if (!$parsed || !$productId)
		{
			return [];
		}

		try
		{
			$segments = [];
			$config   = ConfigHelper::getInstance('com_distyman_seo');

			if ($config->get('product.basic.url_mfr_alias', false))
			{
				$segments[] = $this->getManufacturerSegment($productId);
			}

			$segments[] = $this->getProductSegment($productId);

			if ($this->multiVariant && $variantId)
			{
				$segments[] = $this->getVariantSegment($variantId);
			}

			$config              = ConfigHelper::getInstance('com_sellacious');
			$buildMainProductUrl = $config->get('build_main_product_url', 0);

			if ($this->multiSeller)
			{
				if ($buildMainProductUrl)
				{
					unset($query['s']);
				}
				elseif ($sellerUid)
				{
					$query['s'] = $this->getSellerSegment($sellerUid);
				}
			}

			unset($query[$this->key]);

			return $segments;
		}
		catch (Exception $e)
		{
			return [];
		}
	}

	/**
	 * Parse the sef route segments for the given query URL
	 *
	 * @param   array  $segments  The SEF route segments
	 * @param   array  $vars      The already evaluated variables
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public function parse(array &$segments, array $vars = [])
	{
		if (count($segments) === 0)
		{
			return $vars;
		}

		$config = ConfigHelper::getInstance('com_distyman_seo');
		$mfrId  = 0;

		if ($config->get('product.basic.url_mfr_alias', false))
		{
			$mfrAlias = $segments[0];
			$mfrId    = $this->getManufacturerId($mfrAlias);

			array_shift($segments);
		}

		$alias = $segments[0];

		$productId = $this->getProductId($alias, $mfrId);
		$variantId = 0;
		$sellerUid = 0;

		array_shift($segments);

		if ($this->multiVariant && isset($segments[0]))
		{
			$variantId = $this->getVariantId($segments[0], $productId);

			array_shift($segments);
		}

		if ($this->multiSeller && isset($vars['s']))
		{
			$sellerUid = $this->getSellerUid($vars['s'], $productId);
			unset($vars['s']);
		}

		if (count($segments))
		{
			// We must disallow any excess slugs with the 'categories' view
			throw new RouteNotFoundException('Page not found');
		}

		$itemCode = $this->helper->product->getCode($productId, $variantId, $sellerUid);

		return ['p' => $itemCode];
	}

	/**
	 * Product segments for manufacturer slug and part-number
	 *
	 * @param   int  $productId
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getProductSegment($productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.alias')
			->from($db->qn('#__sellacious_products', 'a'))
			->where('a.id = ' . (int) $productId);

		$alias = (string) $db->setQuery($query)->loadResult();

		if (!$alias)
		{
			throw new InvalidArgumentException('Product not found, unable to build route.');
		}

		return $alias;
	}

	/**
	 * Variant segment
	 *
	 * @param   int  $variantId
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	protected function getVariantSegment($variantId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.alias')
			->from($db->qn('#__sellacious_variants', 'a'))
			->where('a.id = ' . (int) $variantId);

		$alias = $db->setQuery($query)->loadResult();

		if (!$alias)
		{
			throw new InvalidArgumentException('Variant not found, unable to build route.');
		}

		return $alias;
	}

	/**
	 * Seller segment
	 *
	 * @param   int  $sellerUid
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	protected function getSellerSegment($sellerUid)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.alias')
			->from($db->qn('#__sellacious_sellers', 'a'))
			->where('a.user_id = ' . (int) $sellerUid);

		$alias = $db->setQuery($query)->loadResult();

		if (!$alias)
		{
			throw new InvalidArgumentException('Seller not found, unable to build route.');
		}

		return $alias;
	}

	/**
	 * Get manufacturer segment for the product
	 *
	 * @param   int  $productId
	 *
	 * @return  string
	 *
	 * @since   2.4.5
	 */
	protected function getManufacturerSegment($productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.alias')
			->from($db->qn('#__sellacious_manufacturers', 'a'))
			->join('inner', '#__sellacious_products AS p on p.manufacturer_id = a.user_id')
			->where('p.id = ' . (int) $productId);

		return $db->setQuery($query)->loadResult();
	}

	/**
	 * Product id from segments
	 *
	 * @param   string  $alias
	 * @param   int     $mfrId
	 *
	 * @return  int
	 *
	 * @since   2.4.1
	 */
	protected function getProductId($alias, $mfrId = 0)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn('#__sellacious_products', 'a'))
			->where('a.alias = ' . $db->q($alias))
			->where('a.state = 1');

		if ($mfrId > 0)
		{
			$query->where('a.manufacturer_id = ' . $mfrId);
		}

		$id = (int) $db->setQuery($query)->loadResult();

		if (!$id)
		{
			throw new RouteNotFoundException('The selected product does not exist');
		}

		return $id;
	}

	/**
	 * Variant id from segment
	 *
	 * @param   string  $alias
	 * @param   int     $productId
	 *
	 * @return  int
	 *
	 * @since   2.4.1
	 */
	protected function getVariantId($alias, $productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn('#__sellacious_variants', 'a'))
			->where('a.alias = ' . $db->q($alias))
			->where('a.product_id = ' . (int) $productId)
			->where('a.state = 1');

		$id = (int) $db->setQuery($query)->loadResult();

		if (!$id)
		{
			throw new RouteNotFoundException('The selected product variant does not exist');
		}

		return $id;
	}

	/**
	 * Seller uid from segment
	 *
	 * @param   string  $alias
	 * @param   int     $productId
	 *
	 * @return  int
	 *
	 * @since   2.4.1
	 */
	protected function getSellerUid($alias, $productId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.user_id')
			->from($db->qn('#__sellacious_sellers', 'a'))
			->where('a.alias = ' . $db->q($alias))
			->where('a.state = 1');

		$query->join('inner', $db->qn('#__sellacious_product_sellers', 'psx') . ' ON a.user_id = psx.seller_uid')
			->where('psx.product_id = ' . (int) $productId)
			->where('psx.state = 1');

		$id = (int) $db->setQuery($query)->loadResult();

		if (!$id)
		{
			throw new InvalidArgumentException('The selected seller listing not found this product');
		}

		return $id;
	}

	/**
	 * Manufacturer id from segment
	 *
	 * @param   string  $alias
	 *
	 * @return  int
	 *
	 * @since   2.4.5
	 */
	protected function getManufacturerId($alias)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.user_id')
			->from($db->qn('#__sellacious_manufacturers', 'a'))
			->where('a.alias = ' . $db->q($alias))
			->where('a.state = 1');

		$id = (int) $db->setQuery($query)->loadResult();

		if (!$id)
		{
			throw new RouteNotFoundException('The selected manufacturer does not exist');
		}

		return $id;
	}
}
