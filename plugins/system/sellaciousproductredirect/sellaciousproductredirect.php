<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Product;

defined('_JEXEC') or die('Restricted access');

// Include dependencies
jimport('sellacious.loader');

/**
 * Product Redirect Plugin
 *
 * @since  1.7.3
 */
class plgSystemSellaciousProductRedirect extends SellaciousPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  1.7.3
	 */
	protected $autoloadLanguage = true;

	/**
	 * Whether this class has a configuration to inject into sellacious configurations
	 *
	 * @var    bool
	 *
	 * @since  1.7.3
	 */
	protected $hasConfig = true;

	/**
	 * Runs on form preparation
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   array  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @since   1.7.3
	 */
	public function onContentPrepareForm($form, $data)
	{
		parent::onContentPrepareForm($form, $data);

		if ($form instanceof JForm)
		{
			$name     = $form->getName();
			$registry = new Registry($data);
			$config   = ConfigHelper::getInstance('com_sellacious');

			$readOnly     = $config->get('inaccessible_product_fields', 0) == 1;
			$multiVariant = $config->get('multi_variant', 0);

			$variantEdit  = $this->helper->access->check('variant.create')
				|| $this->helper->access->check('variant.edit')
				|| $this->helper->access->check('variant.edit.own');

			$isNew = $registry->get('id', 0) == 0;

			if ($name == 'com_sellacious.product' && $variantEdit && $multiVariant)
			{
				JHtml::_('jquery.framework');
				JHtml::_('script', 'plg_system_sellaciousproductredirect/product.js', array('version' => S_VERSION_CORE, 'relative' => true));

				$form->loadFile(__DIR__ . '/forms/product.xml', false);

				$product_type = $registry->get('basic.type', 'physical');
				$editFields   = $config->get('product_fields');
				$editFields   = new Registry($editFields);
				$editCols     = $editFields->extract($product_type) ?: new Registry;

				if (!$editCols->get('custom_product_url'))
				{
					$form->removeField('custom_url_type', 'basic.params');
					$form->removeField('custom_product_url', 'basic.params');
					$form->removeField('custom_url_advanced', 'basic.params');
					$form->removeField('custom_product_menu', 'basic.params');
					$form->removeField('custom_url_append_query', 'basic.params');
				}
				elseif ($readOnly)
				{
					$form->setFieldAttribute('custom_url_type', 'readonly', true, 'basic.params');
					$form->setFieldAttribute('custom_product_url', 'readonly', true, 'basic.params');
					$form->setFieldAttribute('custom_url_advanced', 'readonly', true, 'basic.params');
					$form->setFieldAttribute('custom_product_menu', 'readonly', true, 'basic.params');
					$form->setFieldAttribute('custom_url_append_query', 'readonly', true, 'basic.params');
				}
			}
			elseif ($name == 'com_sellacious.variant')
			{
				JHtml::_('jquery.framework');
				JHtml::_('script', 'plg_system_sellaciousproductredirect/variant.js', array('version' => S_VERSION_CORE, 'relative' => true));

				$form->loadFile(__DIR__ . '/forms/variant.xml', false);

				$product_id   = $registry->get('product_id', 0);
				$product      = $this->helper->product->getItem($product_id);
				$product_type = $product->type;
				$editFields   = $config->get('product_fields');
				$editFields   = new Registry($editFields);
				$editCols     = $editFields->extract($product_type) ?: new Registry;

				if (!$editCols->get('custom_product_url'))
				{
					$form->removeField('custom_url_type', 'params');
					$form->removeField('custom_product_url', 'params');
					$form->removeField('custom_url_advanced', 'params');
					$form->removeField('custom_product_menu', 'params');
					$form->removeField('custom_url_append_query', 'params');
				}
				elseif (!$isNew && $readOnly)
				{
					$form->setFieldAttribute('custom_url_type', 'readonly', true, 'params');
					$form->setFieldAttribute('custom_product_url', 'readonly', true, 'params');
					$form->setFieldAttribute('custom_url_advanced', 'readonly', true, 'params');
					$form->setFieldAttribute('custom_product_menu', 'readonly', true, 'params');
					$form->setFieldAttribute('custom_url_append_query', 'readonly', true, 'params');
				}
			}
			elseif ($name == 'com_sellacious.config')
			{
				/** @var JFormFieldCheckMatrix $profileFields */
				$profileFields = $form->getField('product_fields', 'com_sellacious');

				// Add custom url in product fields matrix
				$profileFields->addRow(
					'custom_product_url',
					'PLG_SYSTEM_SELLACIOUSPRODUCTREDIRECT_CONFIG_PRODUCT_FIELDS_OPTION_CUSTOM_PRODUCT_URL'
				);
			}
		}

		return true;
	}

	/**
	 * This method redirects product page to a custom url
	 *
	 * @return  void
	 *
	 * @throws  \Exception
	 *
	 * @since   1.7.3
	 */
	public function onAfterRoute()
	{
		$option = $this->app->input->get('option');
		$view   = $this->app->input->get('view');
		$code   = $this->app->input->get('p');
		$found  = $this->helper->product->parseCode($code, $productId, $variantId, $sellerUid);

		if ($this->app->isClient('site') && $option == 'com_sellacious' && $view == 'product' && $found)
		{
			$product = new Product($productId, $variantId, $sellerUid);

			$params           = new Registry($product->get('params'));
			$variant_params   = new Registry($product->get('variant_params'));
			$custom_url_type  = $params->get('custom_url_type', 0);
			$variant_url_type = $variant_params->get('custom_url_type', '');

			if ($variant_url_type != '')
			{
				$custom_url_type         = $variant_url_type;
				$custom_product_url      = $variant_params->get('custom_product_url', '');
				$custom_product_menu     = $variant_params->get('custom_product_menu', '');
				$custom_url_append_query = $variant_params->get('custom_url_append_query', '');
			}
			else
			{
				$custom_product_url      = $params->get('custom_product_url', '');
				$custom_product_menu     = $params->get('custom_product_menu', '');
				$custom_url_append_query = $params->get('custom_url_append_query', '');
			}

			if ($custom_url_type == 2 && $custom_product_menu > 0)
			{
				$menu               = $this->app->getMenu('site');
				$item               = $menu->getItem($custom_product_menu);
				$link               = new JURI($item->link);
				$custom_product_url = $link->toString();

				if (!empty($custom_product_url))
				{
					$base               = JUri::getInstance()->toString(array('scheme', 'host', 'port'));
					$custom_product_url = $base . JRoute::link('site', $custom_product_url, false);
				}
			}

			if ($custom_url_type > 0 && !empty($custom_product_url))
			{
				$link = new JURI($custom_product_url);

				if (!empty($custom_url_append_query))
				{
					$link->setVar($custom_url_append_query, $code);
				}

				$this->app->redirect($link->toString());
			}
		}
	}
}
