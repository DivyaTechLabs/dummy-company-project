<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\SEO\MetaTag\PageMeta;

defined('_JEXEC') or die;

use Exception;
use Joomla\Registry\Registry;
use JText;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\SEO\MetaTag\AbstractPageMeta;
use SellaciousHelper;
use stdClass;

/**
 * Class to handle meta generation for a product page
 *
 * @since    2.4.6
 */
class ProductPageMeta extends AbstractPageMeta
{
	/**
	 * Seller user id for the product
	 *
	 * @var  integer
	 *
	 * @since   2.4.6
	 */
	protected $sellerUid = 0;

	/**
	 * Full path of the XML file from which meta tag elements will be loaded
	 *
	 * @return  string
	 *
	 * @since   2.5.6
	 */
	public function getManifestPath(): string
	{
		return JPATH_SELLACIOUS . '/components/com_distyman_seo/models/manifests/meta_elements_product.xml';
	}

	/**
	 * Get generated title for the page
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public function generateTitle()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo');

		// Backward compatibility for old config.
		if ($title = $this->getOldTitle())
		{
			return $title;
		}

		$elements     = (array) $config->get('product.basic.product_page_title');
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig();

		return $this->generateMeta($metaElements);
	}

	/**
	 * Get generated meta keys for the page
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public function generateMetaKey()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo');
		$record = $this->getRecord();

		// If already defined in the product, use it directly
		if ($metaKey = $record->get('metakey'))
		{
			return $metaKey;
		}

		$elements     = (array) $config->get('product.basic.product_page_metakey');
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig('metakey');

		return $this->generateMeta($metaElements, ',');
	}

	/**
	 * Get generated meta description for the page
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	public function generateMetaDesc()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo');
		$record = $this->getRecord();

		// If already defined in the product, use it directly
		if ($metaDesc = $record->get('metadesc'))
		{
			return $metaDesc;
		}

		$elements = (array) $config->get('product.basic.product_page_metadesc');

		return $this->generateMeta($this->parseElements($elements));
	}

	/**
	 * @param   int  $sellerUid  Seller user id
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	public function setSellerUid($sellerUid)
	{
		$this->sellerUid = (int) $sellerUid;
	}

	/**
	 * Get default meta tag configuration in case there's nothing saved
	 *
	 * @param   string  $metaTag  Name of the meta tag
	 *
	 * @return  PageMetaElement[]
	 *
	 * @since   2.4.6
	 */
	public function getDefaultConfig($metaTag = 'title')
	{
		static $meta = null;

		if (!isset($meta))
		{
			$elements = $this->getElements(['product_sku', 'manufacturer_name', 'shop_name']);
			$meta     = ['title' => $elements, 'metakey' => $elements];
		}

		return isset($meta[$metaTag]) ? $meta[$metaTag] : [];
	}

	/**
	 * If old config is still saved for title, then make sure it's available in new config
	 * TODO: Remove this method and its usages for later versions
	 *
	 * @return  PageMetaElement[]|null
	 *
	 * @since   2.4.6
	 */
	public function getOldTitleConfig()
	{
		$config      = ConfigHelper::getInstance('com_distyman_seo');
		$titleSuffix = $config->get('product.basic.product_page_title_suffix');
		$stockSuffix = $config->get('product.basic.product_page_title_stock_suffix');

		if (!$titleSuffix && !$stockSuffix)
		{
			return null;
		}

		$meta = [];

		$el  = new PageMetaElement(['value' => 'by', 'label' => '', 'title' => 'by', 'is_default' => 0, 'example' => 'by']);
		$el2 = new PageMetaElement(['value' => '-', 'label' => '', 'title' => '-', 'is_default' => 0, 'example' => '-']);
		$el3 = new PageMetaElement(
			[
				'value'      => JText::_('COM_SELLACIOUS_PRODUCT_STOCK_IN_CART'),
				'label'      => '',
				'title'      => 'COM_SELLACIOUS_PRODUCT_STOCK_IN_CART',
				'is_default' => 0,
				'example'    => JText::_('COM_SELLACIOUS_PRODUCT_STOCK_IN_CART')
			]
		);

		$meta[] = $this->getElement('product_title');
		$meta[] = $el;
		$meta[] = $this->getElement('manufacturer_name');
		$meta[] = $el2;
		$meta[] = $el3;
		$meta[] = $el2;
		$meta[] = $this->getElement('actual_stock');

		if ($stockSuffix)
		{
			$record = ['value' => $stockSuffix, 'label' => '', 'title' => $stockSuffix, 'is_default' => 0, 'example' => $stockSuffix];
			$el4    = new PageMetaElement($record);
			$meta[] = $el4;
		}

		if ($titleSuffix)
		{
			$record = ['value' => $titleSuffix, 'label' => '', 'title' => $titleSuffix, 'is_default' => 0, 'example' => $titleSuffix];
			$el5    = new PageMetaElement($record);
			$meta[] = $el2;
			$meta[] = $el5;
		}

		return $meta;
	}

	/**
	 * Prepare record which will be used to generate meta tags
	 *
	 * @return  Registry
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	protected function getRecord()
	{
		static $registry = null;

		if (!isset($registry))
		{
			$loader = new ProductsCacheReader;
			$loader->filterValue('product_id', $this->recordId);

			if ($this->sellerUid)
			{
				$loader->filterValue('seller_uid', $this->sellerUid);
			}

			$item     = $loader->getItem();
			$registry = new Registry;

			$this->processBasic($registry, $item);
			$this->processCategory($registry, $item);
		}

		return $registry;
	}

	/**
	 * Process basic product details
	 *
	 * @param   Registry  $registry  Record object to process
	 * @param   stdClass  $item      Product cache record
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	protected function processBasic($registry, $item)
	{
		$helper      = SellaciousHelper::getInstance();
		$config      = ConfigHelper::getInstance('com_sellacious');
		$randomStock = $helper->product->generateRandomStockIfZero($item);

		$registry->set('shop_name', $config->get('shop_name', ''));
		$registry->set('product_title', $item->product_title);
		$registry->set('product_sku', $item->local_sku);
		$registry->set('manufacturer_name', $item->manufacturer_name);
		$registry->set('short_desc', $item->product_introtext);
		$registry->set('metakey', $item->metakey);
		$registry->set('metadesc', $item->metadesc);
		$registry->set('actual_stock', $item->stock_capacity);
		$registry->set('virtual_stock', $randomStock);
		$registry->set('instock_status', ($item->stock_capacity > 0 || $randomStock > 0) ? JText::_('COM_SELLACIOUS_PRODUCT_IN_STOCK') : '');
		$registry->set('outofstock_status', $item->stock_capacity < 1 ? JText::_('COM_SELLACIOUS_PRODUCT_OUT_OF_STOCK') : '');
	}

	/**
	 * Process category elements for product
	 *
	 * @param   Registry  $registry  Record object to process
	 * @param   stdClass  $item      Product cache record
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	protected function processCategory($registry, $item)
	{
		$categories = array_values(json_decode($item->category, true));

		if (count($categories) > 0)
		{
			// Only 1st category
			$category = array_values($categories[0]);

			$registry->set('category', end($category));

			if (count($category) > 1)
			{
				$registry->set('parent_category', prev($category));
				$registry->set('root_category', $category[0]);
			}

			$registry->set('category_path', implode('|', $categories[0]));
		}
	}

	/**
	 * Method to get title using old configuration for backward compatibility
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.6
	 */
	protected function getOldTitle()
	{
		$config      = ConfigHelper::getInstance('com_distyman_seo');
		$titleSuffix = $config->get('product.basic.product_page_title_suffix');
		$stockSuffix = $config->get('product.basic.product_page_title_stock_suffix');
		$record      = $this->getRecord();
		$title       = '';

		if (($titleSuffix || $stockSuffix) && $record->get('product_title'))
		{
			$title .= $record->get('product_title');

			if ($variantTitle = $record->get('variant_title'))
			{
				$title .= ' - ' . $variantTitle;
			}

			if ($manufacturer = $record->get('manufacturer_name'))
			{
				$title .= ' by ' . $manufacturer;
			}

			$title .= ' - ' . JText::sprintf('COM_SELLACIOUS_PRODUCT_STOCK_IN_CART');

			if ($stock = $record->get('actual_stock'))
			{
				$title .= ' - ' . $stock;

				if ($stockSuffix && trim($stockSuffix) != '')
				{
					$title .= ' ' . $stockSuffix;
				}
			}

			if ($titleSuffix)
			{
				$title .= ' - ' . $titleSuffix;
			}
		}

		return $title;
	}
}
