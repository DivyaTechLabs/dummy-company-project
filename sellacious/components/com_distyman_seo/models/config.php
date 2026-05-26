<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\File\MediaFileHelper;
use Sellacious\Media\Upload\Uploader;
use Sellacious\SEO\MetaTag\PageMeta\CategoryPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\SellerPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\ManufacturerPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\ProductPageMeta;
use Sellacious\SEO\MetaTag\PageMeta\VariantPageMeta;
use Sellacious\SEO\MetaTag\PageMetaHelper;

/**
 * Sellacious model.
 *
 * @since   2.4.3
 */
class DistymanSeoModelConfig extends SellaciousModelAdmin
{
	/**
	 * @since   2.4.3
	 * @var  string
	 *
	 */
	protected $option = 'com_distyman_seo';

	/**
	 * Method to allow derived classes to preprocess the data.
	 *
	 * @param   string  $context  The context identifier.
	 * @param   mixed   $data     The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		parent::preprocessData($context, $data, $group);

		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

		if (is_array($data))
		{
			if ($this->app->getUserState('newWorkspace'))
			{
				$data['tagmanager']['workspace_id'] = $this->app->getUserState('newWorkspace');
				$this->app->setUserState('newWorkspace', 0);
			}

			if (isset($data['tagmanager']['account_id']) && ($config->get('active.account_id') != $data['tagmanager']['account_id']))
			{
				$data['tagmanager']['container_id'] = $config->get('active.container_id') == $data['tagmanager']['container_id'] ? null : $data['tagmanager']['container_id'];
			}

			if (isset($data['tagmanager']['container_id']) && ($config->get('active.container_id') != $data['tagmanager']['container_id']))
			{
				$data['tagmanager']['workspace_id'] = $config->get('active.workspace_id') == $data['tagmanager']['workspace_id'] ? null : $data['tagmanager']['workspace_id'];
			}

			$config->set('active', isset($data['tagmanager']) ? $data['tagmanager'] : []);
		}
		else
		{
			if ($this->app->getUserState('newWorkspace'))
			{
				$data->tagmanager->workspace_id = $this->app->getUserState('newWorkspace');
				$this->app->setUserState('newWorkspace', 0);
			}

			if (isset($data->tagmanager->account_id) && ($config->get('active.account_id') != $data->tagmanager->account_id))
			{
				$data->tagmanager->container_id = $config->get('active.container_id') == $data->tagmanager->container_id ? null : $data->tagmanager->container_id;
			}

			if (isset($data->tagmanager->container_id) && ($config->get('active.container_id') != $data->tagmanager->container_id))
			{
				$data->tagmanager->workspace_id = $config->get('active.workspace_id') == $data->tagmanager->workspace_id ? null : $data->tagmanager->workspace_id;
			}

			$config->set('active', (array) $data->tagmanager);
		}

		$config->store();
	}

	/**
	 * Method to save the form data in the configuration.php and databsse
	 *
	 * @param   array  $data  The form data
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	public function save($data)
	{
		$dispatcher = $this->helper->core->loadPlugins();

		$jconfig = ArrayHelper::getValue($data, 'jconfig');

		$this->helper->config->saveJConfig($jconfig);

		$config = ConfigHelper::getInstance('com_distyman_seo');

		$config->clear();

		$config->bind($data['seo']);

		$this->setDefaultConfig($config);

		$dispatcher->trigger('onContentBeforeSave', array('com_distyman_seo.config', $config, false));

		$config->store();

		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

		$config->set('active', $data['tagmanager']);

		$config->store();

		$dispatcher = $this->helper->core->loadPlugins();

		$dispatcher->trigger('onContentAfterSave', array('com_distyman_seo.config', (object) $data, false));

		try
		{
			$uploader = new Uploader(array('json'));

			$uploader->allowUnsafe(Uploader::UNSAFE_OPT_ALLOW_FORBIDDEN_EXT_IN_CONTENT);

			$uploader->select('jform.seo.google.api_keys');

			if (!JFolder::exists(JPATH_SITE . '/keys/google'))
			{
				JFolder::create(JPATH_SITE . '/keys/google', 0740);
			}

			$hash  = [];
			$files = MediaFileHelper::getFiles('com_distyman_seo/config', 1, 'api_keys');

			foreach ($files as $file)
			{
				$key = md5_file($file->getPath(true));

				$hash[$key] = true;
			}

			$uploaded = $uploader->getFiles('jform.seo.google.api_keys');

			foreach ($data['seo']['google']['api_keys'] ?? array() as $key => $apiKey)
			{
				if ($apiKey['remove'])
				{
					$this->helper->media->remove($apiKey['id']);
				}
				else
				{
					$file = isset($uploaded[$key . '.file']) ? $uploaded[$key . '.file'] : false;

					if ($file && isset($hash[md5_file($file->tmp_name)]))
					{
						throw new Exception(JText::sprintf('COM_DISTYMAN_SEO_CONFIG_FILE_UNIQUE_ERROR'));
					}
					else
					{
						$hash[md5_file($file->tmp_name)] = true;
					}
				}
			}

			$uploader->moveTo('keys/google', '*-@@');
			$uploader->saveTo('com_distyman_seo/config', 'api_keys', 1);
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'warning');
		}

		return true;
	}

	/**
	 * Method to get the saved data.
	 *
	 * @param   integer  $pk  The id of the primary key.
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.3
	 */
	public function getItem($pk = null)
	{
		$data = $this->app->getUserState('com_distyman_seo.edit.config.data');

		if (!$data)
		{
			$config = ConfigHelper::getInstance('com_distyman_seo');

			// Backward compatibility for meta tag fields
			$this->setupOldConfig($config);

			// Show default configuration for meta tag fields, in case they are empty
			$this->setDefaultConfig($config);

			$data      = new stdClass;
			$data->seo = $config->getParams()->toObject();

			// JConfig data
			$config        = new JConfig;
			$data->jconfig = (array) $config;

			$config           = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');
			$data->tagmanager = $config->get('active');
		}

		return $data;
	}

	/**
	 * Method to preprocess the form.
	 *
	 * @param   JForm   $form   A JForm object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception if there is an error in the form event.
	 *
	 * @since   2.4.5
	 *
	 * @see     JFormField
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		JForm::addFieldPath(JPATH_SELLACIOUS . '/components/com_sellacious/models/fields');

		$groups = ['homepage', 'statics', 'sellers', 'seller', 'manufacturers', 'manufacturer', 'categories', 'category', 'product', 'variant', 'product_search', 'google'];

		$sitemapXmlF     = simplexml_load_file(__DIR__ . '/forms/config/sitemap_config.xml');
		$sitemapElements = $sitemapXmlF->xpath('//field');

		$crawlerXmlF     = simplexml_load_file(__DIR__ . '/forms/config/crawler_config.xml');
		$crawlerElements = $crawlerXmlF->xpath('//field');

		foreach ($groups as $fieldGroup)
		{
			$form->loadFile('config/' . $fieldGroup);

			$form->setFields($sitemapElements, 'seo.' . $fieldGroup . '.sitemaps', false, $fieldGroup);
			$form->setFields($crawlerElements, 'seo.' . $fieldGroup . '.crawler', false, $fieldGroup);
		}

		$singleItems = ['categories', 'manufacturers', 'sellers', 'homepage', 'product_search'];

		foreach ($singleItems as $fieldGroup)
		{
			$form->removeField('exclude_urls', 'seo.' . $fieldGroup . '.sitemaps');
		}

		$singlePages = ['categories', 'manufacturers', 'sellers', 'product', 'variant', 'statics', 'homepage', 'product_search'];

		foreach ($singlePages as $fieldGroup)
		{
			$fieldGroup = 'seo.' . $fieldGroup . '.sitemaps';

			$form->removeField('priority_page_2', $fieldGroup);
			$form->setFieldAttribute('priority', 'label', 'COM_DISTYMAN_SEO_CONFIG_FIELD_PRIORITY_LABEL', $fieldGroup);
			$form->setFieldAttribute('priority', 'description', 'COM_DISTYMAN_SEO_CONFIG_FIELD_PRIORITY_DESC', $fieldGroup);
		}

		$form->removeField('url_in_sitemap', 'seo.homepage');
		$form->removeField('media_in_sitemap', 'seo.product_search');

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Set default configurations for meta tags if nothing is saved
	 *
	 * @param   Config  $config  Object containing configuration values
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	protected function setDefaultConfig(Config $config)
	{
		/** @var ProductPageMeta $product */
		/** @var VariantPageMeta $variant */
		/** @var CategoryPageMeta $category */
		/** @var ManufacturerPageMeta $mfr */
		/** @var SellerPageMeta $seller */
		$product  = PageMetaHelper::getHandler('product');
		$variant  = PageMetaHelper::getHandler('variant');
		$category = PageMetaHelper::getHandler('category');
		$mfr      = PageMetaHelper::getHandler('manufacturer');
		$seller   = PageMetaHelper::getHandler('seller');

		if (!$config->get('product.basic.product_page_title'))
		{
			$config->set('product.basic.product_page_title', $product->getDefaultConfig());
		}

		if (!$config->get('product.basic.product_page_metakey'))
		{
			$config->set('product.basic.product_page_metakey', $product->getDefaultConfig('metakey'));
		}

		if (!$config->get('variant.basic.variant_page_title'))
		{
			$config->set('variant.basic.variant_page_title', $variant->getDefaultConfig());
		}

		if (!$config->get('variant.basic.variant_page_metakey'))
		{
			$config->set('variant.basic.variant_page_metakey', $variant->getDefaultConfig('metakey'));
		}

		if (!$config->get('manufacturer.basic.mfr_page_title'))
		{
			$config->set('manufacturer.basic.mfr_page_title', $mfr->getDefaultConfig());
		}

		if (!$config->get('manufacturer.basic.mfr_page_metakey'))
		{
			$config->set('manufacturer.basic.mfr_page_metakey', $mfr->getDefaultConfig('metakey'));
		}

		if (!$config->get('seller.basic.seller_page_title'))
		{
			$config->set('seller.basic.seller_page_title', $seller->getDefaultConfig());
		}

		if (!$config->get('seller.basic.seller_page_metakey'))
		{
			$config->set('seller.basic.seller_page_metakey', $seller->getDefaultConfig('metakey'));
		}

		if (!$config->get('category.basic.category_page_title'))
		{
			$config->set('category.basic.category_page_title', $category->getDefaultConfig());
		}

		if (!$config->get('category.basic.category_page_metakey'))
		{
			$config->set('category.basic.category_page_metakey', $category->getDefaultConfig('metakey'));
		}
	}

	/**
	 * Backward compatibility for meta tag fields
	 *
	 * @param   Config  $config  Object containing configuration values
	 *
	 * @return  void
	 *
	 * @since   2.4.6
	 */
	protected function setupOldConfig(Config $config)
	{
		/** @var ProductPageMeta $product */
		/** @var VariantPageMeta $variant */
		/** @var CategoryPageMeta $category */
		/** @var ManufacturerPageMeta $mfr */
		$product  = PageMetaHelper::getHandler('product');
		$variant  = PageMetaHelper::getHandler('variant');
		$category = PageMetaHelper::getHandler('category');
		$mfr      = PageMetaHelper::getHandler('manufacturer');

		if ($productTitle = $product->getOldTitleConfig())
		{
			$config->set('product.basic.product_page_title', $productTitle);
		}

		if ($variantTitle = $variant->getOldTitleConfig())
		{
			$config->set('variant.basic.variant_page_title', $variantTitle);
		}

		if ($categoryTitle = $category->getOldTitleConfig())
		{
			$config->set('category.basic.category_page_title', $categoryTitle);
		}

		if ($oldMfrTitle = $mfr->getOldTitleConfig())
		{
			$config->set('manufacturer.basic.mfr_page_title', $oldMfrTitle);
		}
	}
}
