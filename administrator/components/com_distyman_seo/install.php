<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access to this file
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\File\MediaFileHelper;

defined('_JEXEC') or die('Restricted access');

jimport('sellacious.loader');

/**
 * Create an empty class to meet the situation where sellacious backoffice is not installed yet.
 * In this case however, the backoffice part of the component will not be processed and
 * only the joomla frontend and backend files, and the database will be installed.
 */
if (!class_exists('SellaciousInstallerComponent'))
{
    class SellaciousInstallerComponent
    {
    }
}

/**
 * Script file of test component.
 *
 * The name of this class is dependent on the component being installed.
 * The class name should have the component's name, directly followed by
 * the text InstallerScript (ex:. com_testInstallerScript).
 *
 * This class will be called by Joomla!'s installer, if specified in your component's
 * manifest file, and is used for custom automation actions in its installation process.
 *
 * In order to use this automation script, you should reference it in your component's
 * manifest file as follows:
 * <scriptfile>script.php</scriptfile>
 *
 * @since   2.4.2
 */
class Com_distyman_seoInstallerScript extends SellaciousInstallerComponent
{
	/**
	 * Current version of extension before update
	 *
	 * @var  string
	 *
	 * @since   2.4.3
	 */
	protected $version;

	/**
	 * Method to run before process start
	 *
	 * @param   string      $type       Type of PostFlight action. Possible values are: install, update,
	 *                                  discover_install
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.3
	 */
	public function preflight($type, $installer)
	{
		if ($type == 'update')
		{
			/** @var  JTableExtension $extension */
			$extension = JTable::getInstance('Extension');

			$extension->load(array('element' => 'com_distyman_seo', 'type' => 'component'));

			if ($extension->get('extension_id'))
			{
				$this->version = $this->getCurrentVersion($extension);
			}
		}
	}

	/**
	 * Runs right after any installation action is preformed on the component.
	 *
	 * @param   string      $type       Type of PostFlight action. Possible values are: install, update,
	 *                                  discover_install
	 * @param   JInstaller  $installer  Parent object calling object.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	public function postflight($type, $installer)
	{
		if ($type == 'install' || ($type == 'update' && $this->version && version_compare($this->version, '2.4.3', '<')))
		{
			$this->migrateSeoConfig();
		}

		if ($type == 'install' || ($type == 'update' && $this->version && version_compare($this->version, '2.4.5', '<')))
		{
			$this->migrateConfigGroups();
			$this->setDefaultConfig();
			$this->migrateGoogleMarkupConfig();
		}

		if ($type == 'install' || ($type == 'update' && $this->version && version_compare($this->version, '2.5.3', '<')))
		{
			$this->migrateGoogleSearchConsoleKeys();
		}

		// Fix #__distyman_seo_urls prefix as can't with sql script directly
		if ($type == 'update' && $this->version && version_compare($this->version, '2.5.2', '<'))
		{
			$dbo    = JFactory::getDbo();
			$tables = $dbo->getTableList();

			if (in_array('xote6_distyman_seo_urls', $tables))
			{
				$dbo->renameTable('xote6_distyman_seo_urls', '#__distyman_seo_urls');
			}
		}
	}

	/**
	 * Method to extension version
	 *
	 * @param   JTableExtension  $extension  The sellacious component extension record
	 *
	 * @return  string
	 *
	 * @since   2.4.3
	 */
	protected function getCurrentVersion($extension)
	{
		$mCache = $extension->get('manifest_cache');
		$mCache = new Registry($mCache);

		return $mCache->get('version');
	}

	/**
	 * Migrate SEO related configs
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	protected function migrateSeoConfig()
	{
		$fields = [
			'google_analytics',
			'ga_code',
			'ga_script',
			'facebook_pixel',
			'fb_pixel_code',
			'fb_pixel_script',
			'order_success_script',
			'order_failure_script',
			'misc_script',
			'nofollow_product_links',
			'nofollow_products_metatag',
			'disallow_products_links',
			'nofollow_categories_metatag',
			'product_page_title_stock_suffix',
			'product_page_title_suffix',
			'mfr_page_title_suffix',
		];

		$values = [];
		$config = ConfigHelper::getInstance('com_sellacious');

		foreach ($fields as $field)
		{
			$values[$field] = $config->get($field);
		}

		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');

		$seoConfig->bind($values);

		$seoConfig->store();
	}

	/**
	 * Migrate SEO Analytics related configs
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	protected function migrateConfigGroups()
	{
		$analyticFields = [
			'google_analytics',
			'ga_code',
			'ga_script',
			'facebook_pixel',
			'fb_pixel_code',
			'fb_pixel_script',
			'order_success_script',
			'order_failure_script',
			'misc_script',
		];

		$config = ConfigHelper::getInstance('com_distyman_seo');
		$values = [
			'nofollow'     => [
				'disallow_products_links' => $config->get('disallow_products_links'),
				'nofollow_category_links' => $config->get('nofollow_category_links'),
			],
			'categories'   => ['basic' => ['category_page_title_suffix' => $config->get('category_page_title_suffix')]],
			'manufacturer' => ['basic' => ['mfr_page_title_suffix' => $config->get('mfr_page_title_suffix')]],
			'product'      => ['basic' => [
				'product_page_title_stock_suffix' => $config->get('product_page_title_stock_suffix'),
				'product_page_title_suffix'       => $config->get('product_page_title_suffix')
			]]
		];

		foreach ($analyticFields as $field)
		{
			$values['analytics'][$field] = $config->get($field);
		}

		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');

		$seoConfig->bind($values);

		$seoConfig->store();
	}

	/**
	 * Method to set the default seo config to database
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	protected function setDefaultConfig()
	{
		$defaultConfig = JPATH_SELLACIOUS . '/components/com_distyman_seo/models/forms/config/default.json';

		if (JFile::exists($defaultConfig))
		{
			$defaultValues = file_get_contents($defaultConfig);
			$defaultValues = json_decode($defaultValues, true);

			$pages = [
				'category',
				'categories',
				'manufacturer',
				'manufacturers',
				'product',
				'variant',
				'statics',
				'homepage',
				'product_search'
			];

			foreach ($pages as $page)
			{
				$pageConfigs[$page]['sitemaps'] = $defaultValues[$page]['sitemaps'];
			}

			$config = ConfigHelper::getInstance('com_distyman_seo');

			$config->bind($pageConfigs);

			$config->store();
		}
	}

	/**
	 * Migrate Google Markup configs
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	protected function migrateGoogleMarkupConfig()
	{
		$fields = ['product', 'products', 'store', 'website', 'organization'];

		$config    = ConfigHelper::getInstance('com_sellacious');
		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');

		foreach ($fields as $field)
		{
			$seoConfig->set($field, $config->get('add_' . $field . '_google_markup'));
		}

		$seoConfig->store();

		$table = JTable::getInstance('Extension');
		$table->load(['type' => 'plugin', 'folder' => 'system', 'element' => 'sellaciousgooglemarkup']);
		$table->set('enabled', 0);
		$table->store();
	}

	/**
	 * Migrate Google Search Console Keys
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	protected function migrateGoogleSearchConsoleKeys()
	{
		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');
		$path      = JPath::clean(JPATH_SITE . '/keys/google/search-console');

		if (JFolder::exists($path))
		{
			$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);

			foreach ($files as $file)
			{
				JFile::move($file->getPathname(), JPath::clean(JPATH_SITE . '/keys/google/' . $file->getFileName()));
			}

			JFolder::delete(JPATH_SITE . '/keys/google/search-console');
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->update('#__sellacious_media')
			->set('path = REPLACE(path, ' . $db->q('keys/google/search-console') . ', ' . $db->q('keys/google') . ')')
			->where('table_name = ' . $db->q('com_distyman_seo/config'))
			->where('context = ' . $db->q('api_keys'));

		$db->setQuery($query)->execute();

		$seoConfig->set('google', $seoConfig->get('google_search_console'));
		$seoConfig->set('google_search_console', null);
		$seoConfig->store();
	}
}
