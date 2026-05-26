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
class ProductDescriptionsTemplate extends AbstractTemplate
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
		return 'product_descriptions';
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
			$pMarketPlace  = $helper->product->getItem($this->product->get('id'));
			$s_currency    = $helper->currency->forSeller($this->product->get('seller_uid'), 'code_3');
			$categories    = $helper->category->loadObjectList(array('id' => $this->product->get('categories')));
			$datasheet     = $this->product->get('datasheet');
			$datasheet     = $datasheet ? (object) $datasheet : null;
			$datasheetLink = $datasheet ? $datasheet->path : '';
			$categoryNames = array();
			$categoryLinks = array();

			foreach ($categories as $category)
			{
				$categoryNames[] = $category->title;
				$categoryLinks[] = '<a href="' . JRoute::_('index.php?option=com_sellacious&view=products&category_id=' . (int) $category->id, false) . '">' . $category->title . '</a>';
			}

			$obj->product_name    = $this->product->get('title', '');
			$obj->product_sku     = $this->product->get('product_sku', '');
			$obj->marketplace_sku = $pMarketPlace->marketplace_sku;
			$obj->mfr_sku         = $this->product->get('manufacturer_sku', '');
			$obj->mfr_link        = $this->product->get('manufacturer') ? ('<a href="' . JRoute::_('index.php?option=com_sellacious&view=manufacturer&id=' . (int) $this->product->get('manufacturer_id'), false) . '">' . $this->product->get('manufacturer') . '</a>') : '';
			$obj->mfr_name        = $this->product->get('manufacturer') ? $this->product->get('manufacturer') : '';
			$obj->categories_link = implode(',', $categoryLinks);
			$obj->categories_name = implode(',', $categoryNames);
			$obj->stock           = $this->product->get('stock_capacity', 0);
			$obj->pricing         = $helper->currency->display($this->product->get('price.sales_price'), $s_currency, $c_currency, true);
			$obj->datasheet_link  = $datasheet ? ('<a href="' . $datasheetLink . '">' . ($datasheet->label == '' ? $datasheet->original_name: $datasheet->label) . '</a>') : '';
			$obj->org_name        = $config->get('shop_name');
			$obj->variant_sku     = $this->product->get('variant_sku', '');

			$specs = (array) $this->product->get('specifications');

			foreach ($specs as $field)
			{
				$field = (object) $field;

				$obj->{'f-' . $field->alias} = $helper->field->renderValue($field->value, $field->type, $field);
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
