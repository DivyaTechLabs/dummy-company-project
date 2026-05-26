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

/**
 * Class to handle meta generation for a variant page
 *
 * @since    2.4.6
 */
class VariantPageMeta extends ProductPageMeta
{
	/**
	 * Full path of the XML file from which meta tag elements will be loaded
	 *
	 * @return  string
	 *
	 * @since   2.5.6
	 */
	public function getManifestPath(): string
	{
		return JPATH_SELLACIOUS . '/components/com_distyman_seo/models/manifests/meta_elements_variant.xml';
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

		$elements     = (array) $config->get('variant.basic.variant_page_title');
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig();

		return $this->generateMeta($metaElements);
	}

	/**
	 * Get generated meta keys for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	public function generateMetaKey()
	{
		$config       = ConfigHelper::getInstance('com_distyman_seo');
		$elements     = (array) $config->get('variant.basic.variant_page_metakey');
		$metaElements = $elements ? $this->parseElements($elements) : $this->getDefaultConfig('metakey');

		return $this->generateMeta($metaElements, ',');
	}

	/**
	 * Get generated meta description for the page
	 *
	 * @return  string
	 *
	 * @since   2.4.6
	 */
	public function generateMetaDesc()
	{
		$config   = ConfigHelper::getInstance('com_distyman_seo');
		$elements = (array) $config->get('variant.basic.variant_page_metadesc');

		return $this->generateMeta($this->parseElements($elements));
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
			$elements = $this->getElements(['variant_sku', 'manufacturer_name', 'shop_name']);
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

		$meta[] = $this->getElement('variant_title');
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
			$loader->filterValue('variant_id', $this->recordId);

			if ($this->sellerUid)
			{
				$loader->filterValue('seller_uid', $this->sellerUid);
			}

			$item     = $loader->getItem();
			$registry = new Registry;

			$registry->set('variant_title', $item->variant_title);
			$registry->set('variant_sku', $item->variant_sku);

			$this->processBasic($registry, $item);
			$this->processCategory($registry, $item);
		}

		return $registry;
	}
}
