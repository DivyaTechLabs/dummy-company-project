<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh (https://www.codeacious.tech)
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Template;

// No direct access.
defined('_JEXEC') or die;

use Exception;
use JLog;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JRoute;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;
use stdClass;

/**
 * Template class for parsing product cache item descriptions
 *
 * @package  Sellacious\Template
 *
 * @since    2.5.0
 */
class ProductCacheDescriptionsTemplate extends AbstractTemplate
{
	/**
	 * @var   Registry
	 *
	 * @since  2.5.0
	 */
	protected $product;

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.5.0
	 */
	public function getName()
	{
		return 'product_cache_descriptions';
	}

	/**
	 * @param   stdClass  $product  The cache product item
	 *
	 * @since   2.5.0
	 */
	public function __construct($product)
	{
		$this->product = new Registry($product);
	}

	/**
	 * Get the replacement values for the variables. This will be used to parse the template.
	 *
	 * @return  string[]
	 *
	 * @since   2.5.0
	 */
	public function getValues()
	{
		if (!$this->values)
		{
			$data         = $this->loadObject();
			$this->values = $data ? ArrayHelper::fromObject($data) : array();
		}

		return parent::getValues();
	}

	/**
	 * Load the replacement data for shortcodes
	 *
	 * @return  stdClass
	 *
	 * @since   2.5.0
	 */
	protected function loadObject()
	{
		$obj = new stdClass;

		try
		{
			$helper        = SellaciousHelper::getInstance();
			$config        = ConfigHelper::getInstance('com_sellacious');
			$c_currency    = $helper->currency->current('code_3');
			$s_currency    = $helper->currency->forSeller($this->product->get('seller_uid'), 'code_3');
			$categoryNames = array();
			$categoryLinks = array();

			foreach ($this->product->get('category') as $categoryId => $category)
			{
				$parts           = array_values((array)$category);
				$categoryName    = array_pop($parts);
				$categoryNames[] = $categoryName;
				$categoryLinks[] = '<a href="' . JRoute::_('index.php?option=com_sellacious&view=products&category_id=' . (int) $categoryId, false) . '">' . $categoryName . '</a>';
			}

			$obj->product_name    = $this->product->get('product_title', '');
			$obj->product_sku     = $this->product->get('local_sku', '');
			$obj->marketplace_sku = $this->product->get('marketplace_sku');
			$obj->mfr_sku         = $this->product->get('manufacturer_sku', '');
			$obj->mfr_link        = $this->product->get('manufacturer_id') ? ('<a href="' . JRoute::_('index.php?option=com_sellacious&view=manufacturer&id=' . (int) $this->product->get('manufacturer_id'), false) . '">' . $this->product->get('manufacturer_company') . '</a>') : '';
			$obj->mfr_name        = $this->product->get('manufacturer_id') ? $this->product->get('manufacturer_company') : '';
			$obj->categories_name = implode(',', $categoryNames);
			$obj->categories_link = implode(',', $categoryLinks);
			$obj->stock           = $this->product->get('stock_capacity', 0);
			$obj->pricing         = $helper->currency->display($this->product->get('sales_price'), $s_currency, $c_currency, true);
			$obj->datasheet_link   = $this->product->get('ds_pdf') ? '<a href="' . $this->product->get('ds_pdf') . '" title="' . $this->product->get('product_title') . ' Datasheet"><i class="fa fa-file-pdf"></i></a>' : '';
			$obj->org_name        = $config->get('shop_name');
			$obj->variant_sku     = $this->product->get('variant_sku', '');

			$fields = $helper->field->getFields('product', true);
			$specs  = (array) json_decode($this->product->get('specifications'), true);

			foreach ($fields as $field)
			{
				if (isset($specs['f' . $field->id]))
				{
					$obj->{'f-' . $field->alias} = $specs['f' . $field->id];
				}
			}

			$dispatcher = $helper->core->loadPlugins();
			$dispatcher->trigger('onLoadTemplateValues', array($this, 'com_sellacious.product.descriptions', $this->product, &$obj));
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), \JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Set default variables and sample
	 *
	 * @return  void
	 *
	 * @since   2.5.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('product_name', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_PRODUCT_NAME'), ''));
		$this->addVariable(new TemplateVariable('product_sku', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_PRODUCT_SKU'), ''));
		$this->addVariable(new TemplateVariable('marketplace_sku', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_MARKETPLACE_SKU'), ''));
		$this->addVariable(new TemplateVariable('mfr_sku', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_MFR_SKU'), ''));
		$this->addVariable(new TemplateVariable('mfr_link', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_MFR_LINK'), ''));
		$this->addVariable(new TemplateVariable('mfr_name', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_MFR_NAME'), ''));
		$this->addVariable(new TemplateVariable('categories_name', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_CATEGORIES_NAME'), ''));
		$this->addVariable(new TemplateVariable('categories_link', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_CATEGORIES_LINK'), ''));
		$this->addVariable(new TemplateVariable('stock', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_STOCK'), ''));
		$this->addVariable(new TemplateVariable('pricing', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_PRICING'), ''));
		$this->addVariable(new TemplateVariable('datasheet_link', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_DATASHEET_LINK'), ''));
		$this->addVariable(new TemplateVariable('org_name', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_ORG_NAME'), ''));
		$this->addVariable(new TemplateVariable('variant_sku', \JText::sprintf('COM_SELLACIOUS_PRODUCT_DESCRIPTIONS_SHORTCODE_VARIANT_SKU'), ''));

		// Add product attribute fields as shortcodes
		$helper = SellaciousHelper::getInstance();
		$fields = $helper->field->getFields('product', true);

		foreach ($fields as $field)
		{
			$this->addVariable(new TemplateVariable('f-' . $field->alias, $field->title, ''));
		}
	}
}
