<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Component\ComContent\SEO\Indexing\Pages\Article\ArticleUrlIndexer;
use Joomla\Component\ComContent\SEO\Indexing\Pages\ArticleCategory\ArticleCategoryUrlIndexer;
use Joomla\Component\ComContent\SEO\Indexing\Pages\ArticleCategoryList\ArticleCategoryListUrlIndexer;
use Joomla\Component\ComContent\SEO\Indexing\Pages\FeaturedArticles\FeaturedArticlesUrlIndexer;
use Joomla\Component\ComSpPageBuilder\SEO\Indexing\Pages\SpPage\SpPageUrlIndexer;
use Joomla\Event\AbstractEvent;
use Joomla\Event\Dispatcher;
use Joomla\Event\Event;
use Joomla\Event\Priority;
use Joomla\Registry\Registry;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Seller\SellerUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Sellers\SellersUrlIndexer;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Products\ProductsUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Categories\CategoriesUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Manufacturer\ManufacturerUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Manufacturers\ManufacturersUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Product\ProductUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\Variant\VariantUrlIndexer;
use Sellacious\Component\ComSellacious\SEO\Indexing\Pages\ProductSearch\ProductSearchUrlIndexer;
use Sellacious\Event\Observer\AbstractObserver;
use Sellacious\SEO\Google\GoogleSearchConsole;
use Sellacious\SEO\Indexing\UrlIndexHelper;
use Sellacious\SEO\Sitemap\Format\SitemapFormatXml;
use Sellacious\SEO\SeoFactory;
use Sellacious\SEO\Sitemap\SitemapBuilder;

defined('_JEXEC') or die;

/**
 * Sellacious Checkout questions Observer
 *
 * @since  2.4.2
 */
class ComDistymanSeoObserver extends AbstractObserver
{
	/**
	 * SellaciousHelper instance
	 *
	 * @var    SellaciousHelper
	 *
	 * @since  2.4.5
	 */
	protected $helper;

	/**
	 * AbstractObserver constructor.
	 *
	 * @param   Dispatcher  $dispatcher
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	public function __construct(Dispatcher $dispatcher)
	{
		$language = JFactory::getLanguage();
		$current  = $language->getTag();

		$language->load('com_distyman_seo', __DIR__, 'en-GB');
		$language->load('com_distyman_seo', JPATH_SELLACIOUS, 'en-GB');
		$language->load('com_distyman_seo', __DIR__, $current);
		$language->load('com_distyman_seo', JPATH_SELLACIOUS, $current);

		JLoader::registerNamespace('Sellacious\SEO', __DIR__ . '/libraries/src', false, false, 'psr4');

		JLoader::registerNamespace('Joomla\SEO\Indexing\Pages', __DIR__ . '/libraries/vendor/joomla', false, false, 'psr4');
		JLoader::registerNamespace('Joomla\Component\ComContent\SEO\Indexing\Pages', __DIR__ . '/libraries/vendor/joomla', false, false, 'psr4');
		JLoader::registerNamespace('Joomla\Component\ComSpPageBuilder\SEO\Indexing\Pages', __DIR__ . '/libraries/vendor/joomla', false, false, 'psr4');
		JLoader::registerNamespace('Sellacious\Component\ComSellacious\SEO\Indexing\Pages', __DIR__ . '/libraries/vendor/sellacious', false, false, 'psr4');

		JForm::addFieldPath(__DIR__ . '/models/fields');

		parent::__construct($dispatcher);
	}

	/**
	 * Method to return events to be observed by this observer
	 *
	 * @return  array  An array of events with method name as the key and priority as value
	 *
	 * @since   2.4.2
	 */
	protected function getEventsMap()
	{
		return [
			'onLoadMenu'               => Priority::NORMAL,
			'onContentAfterSave'       => Priority::LOW,
			'onContentAfterDelete'     => Priority::LOW,
			'onContentChangeState'     => Priority::LOW,
			'onLoadHandlers'           => Priority::NORMAL,
			'onContentBeforeSave'      => Priority::NORMAL,
			'onPrepareForm'            => Priority::NORMAL,
			'onAfterSitemapsGenerated' => Priority::NORMAL,
		];
	}

	/**
	 * Handler for the menu setup event
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.3
	 */
	public function onLoadMenu(AbstractEvent $event)
	{
		/** @var  Event $event */
		$menu = simplexml_load_string(file_get_contents(__DIR__ . '/menu.xml'));

		if ($menu instanceof SimpleXMLElement)
		{
			$menus   = $event->getArgument('menus', []);
			$menus[] = $menu;

			$event->setArgument('menus', $menus);
		}
	}

	/**
	 * Method is called right after an item is saved
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function onContentAfterSave(AbstractEvent $event)
	{
		try
		{
			$context = $event->getArgument('context');
			$table   = $event->getArgument('table');

			if ($context === 'com_menus.item')
			{
				$this->clearMenuCache();

				$app  = JFactory::getApplication();
				$menu = $app->getMenu('site');

				$menu->load();
			}

			$indexers = SeoFactory::getIndexers();

			foreach ($indexers as $name => $ignored)
			{
				SeoFactory::getIndexer($name)->onUpdate('save', $context, isset($table->id) ? [$table->id] : []);
			}

			$urlIndexHelper = UrlIndexHelper::getInstance();

			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$urlIndexHelper->executeCli(JFactory::getUser()->id, true);
			}
			else
			{
				$urlIndexHelper->build(false, true);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after an item is deleted
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws   Exception
	 *
	 * @since    2.4.4
	 */
	public function onContentAfterDelete(AbstractEvent $event)
	{
		try
		{
			$context = $event->getArgument('context');
			$table   = $event->getArgument('table');

			if ($context === 'com_menus.item')
			{
				$this->clearMenuCache();
			}

			$indexers = SeoFactory::getIndexers();

			foreach ($indexers as $name => $ignored)
			{
				SeoFactory::getIndexer($name)->onUpdate('delete', $context, [$table->id]);
			}

			if ($context === 'com_menus.item')
			{
				$app  = JFactory::getApplication();
				$menu = $app->getMenu('site');

				$menu->load();
			}

			$urlIndexHelper = UrlIndexHelper::getInstance();

			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$urlIndexHelper->executeCli(JFactory::getUser()->id, true);
			}
			else
			{
				$urlIndexHelper->build(false, true);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}
	}

	/**
	 * Rebuild item if the state is changed
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onContentChangeState(AbstractEvent $event)
	{
		try
		{
			$context = $event->getArgument('context');
			$pks     = $event->getArgument('pks');
			$value   = $event->getArgument('value');

			if ($context === 'com_menus.item')
			{
				$this->clearMenuCache();

				if ($value === 1)
				{
					$app  = JFactory::getApplication();
					$menu = $app->getMenu('site');

					$menu->load();
				}
			}

			$indexers  = SeoFactory::getIndexers();
			$eventName = $value === 1 ? 'publish' : 'unpublish';

			foreach ($indexers as $name => $ignored)
			{
				SeoFactory::getIndexer($name)->onUpdate($eventName, $context, $pks);
			}

			// Reload menu after Indexers are processed on unpublish events, so that the Indexers can still get the old link data
			if ($context === 'com_menus.item' && $value !== 1)
			{
				$app  = JFactory::getApplication();
				$menu = $app->getMenu('site');

				$menu->load();
			}

			$urlIndexHelper = UrlIndexHelper::getInstance();

			if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
			{
				$urlIndexHelper->executeCli(JFactory::getUser()->id, true);
			}
			else
			{
				$urlIndexHelper->build(false, true);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}
	}

	/**
	 * Method to create the cache for menu component
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected function clearMenuCache()
	{
		$options = [
			'defaultgroup' => 'com_menus',
			'cachebase'    => JPATH_SELLACIOUS . '/cache',
			'result'       => true,
		];

		/** @var \JCache $cache */
		$cache = JCache::getInstance('callback', $options);
		$cache->clean();
	}

	/**
	 * Register the SEO handlers
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onLoadHandlers($event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_distyman_seo')
		{
			if (JComponentHelper::isEnabled('com_sppagebuilder'))
			{
				SeoFactory::addIndexer('com_sppagebuilder.page', SpPageUrlIndexer::class);
			}

			SeoFactory::addIndexer('com_content.article', ArticleUrlIndexer::class);
			SeoFactory::addIndexer('com_content.category', ArticleCategoryUrlIndexer::class);
			SeoFactory::addIndexer('com_content.categories', ArticleCategoryListUrlIndexer::class);
			SeoFactory::addIndexer('com_content.featured', FeaturedArticlesUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.products', ProductsUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.categories', CategoriesUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.manufacturer', ManufacturerUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.manufacturers', ManufacturersUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.seller', SellerUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.sellers', SellersUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.product', ProductUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.variant', VariantUrlIndexer::class);
			SeoFactory::addIndexer('com_sellacious.products.search', ProductSearchUrlIndexer::class);

			SeoFactory::addFormat('xml', SitemapFormatXml::class);
		}
	}

	/**
	 * Rebuild index on config change
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function onContentBeforeSave(AbstractEvent $event)
	{
		$context = $event->getArgument('context');
		$data    = $event->getArgument('table');

		if ($context === 'com_distyman_seo.config')
		{
			$config = new Config('com_distyman_seo');

			if ($data->get('product.basic.url_mfr_alias') !== $config->get('product.basic.url_mfr_alias'))
			{
				$urlIndexHelper = UrlIndexHelper::getInstance();

				$urlIndexHelper->addIndexer('com_sellacious.product');
				$urlIndexHelper->addIndexer('com_sellacious.variant');

				if (ConfigHelper::hasCli() && ConfigHelper::hasExec())
				{
					$urlIndexHelper->executeCli(JFactory::getUser()->id, true);
				}
				else
				{
					$urlIndexHelper->build(false, true);
				}
			}
		}
	}

	/**
	 * Adds additional fields to the sellacious field editing form
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	public function onPrepareForm(AbstractEvent $event)
	{
		$form     = $event->getArgument('form');
		$data     = $event->getArgument('data');
		$name     = $form->getName();
		$registry = new Registry($data);

		if ($name == 'com_sellacious.category' && strpos($registry->get('type'), 'product/') !== false)
		{
			$form->loadFile(__DIR__ . '/models/forms/product_category.xml', false);
		}
		elseif ($name == 'com_sellacious.user' && $registry->get('seller.category_id') > 0)
		{
			$form->loadFile(__DIR__ . '/models/forms/store.xml', false);
		}
		elseif ($name == 'com_distyman_seo.config')
		{
			$form->loadFile(__DIR__ . '/forms/config.xml', false);
			$form->loadFile(__DIR__ . '/models/forms/tagmanager.xml', false);
		}
	}

	/**
	 * On sitemaps build complete
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	public function onAfterSitemapsGenerated(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_distyman_seo')
		{
			$url  = rtrim(JUri::root(), '/');
			$path = rtrim(SitemapBuilder::getInstance()->getBaseUrl(), '/') . '/sitemap_index_1.xml';

			// We only need to submit index sitemap which will submit everything when we fully rebuild
			$res = GoogleSearchConsole::getInstance()->submitSitemap($url, $path);

			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select('*')
				->from('#__distyman_seo_sitemaps')
				->where('expired = 0');

			$sitemaps = $db->setQuery($query)->getIterator();

			$now   = JFactory::getDate();
			$query = $db->getQuery(true);

			$query->insert('#__distyman_seo_sitemap_submissions')
				->columns(['sitemap_id', 'path', 'status', 'submitted_status', 'submitted_at', 'last_synced_at']);

			foreach ($sitemaps as $sitemap)
			{
				$query->values(
					implode(', ', $db->q([
						$sitemap->id,
						'sitemaps/files/' . $sitemap->filename,
						GoogleSearchConsole::VALIDATE_PENDING,
						$res ? GoogleSearchConsole::SUBMIT_SUCCESS : GoogleSearchConsole::SUBMIT_FAILED,
						$now,
						$now,
					]))
				);
			}

			$db->setQuery($query)->execute();
		}
	}
}
