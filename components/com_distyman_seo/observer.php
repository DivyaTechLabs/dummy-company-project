<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Event\AbstractEvent;
use Joomla\Event\Dispatcher;
use Joomla\Event\Priority;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\Observer\AbstractObserver;
use Sellacious\Pagination\Pagination;

defined('_JEXEC') or die;

/**
 * Sellacious Checkout questions Observer
 *
 * @since  2.4.2
 */
class ComDistymanSeoObserverSite extends AbstractObserver
{
	/**
	 * The current document instance
	 *
	 * @var  ?JDocument
	 *
	 * @since  2.5.5
	 */
	protected ?JDocument $document;

	/**
	 * AbstractObserver constructor.
	 *
	 * @param   Dispatcher  $dispatcher
	 *
	 * @since   2.4.3
	 *
	 * @throws  Exception
	 */
	public function __construct(Dispatcher $dispatcher)
	{
		$language = JFactory::getLanguage();
		$current  = $language->getTag();

		$language->load('com_distyman_seo', __DIR__, 'en-GB');
		$language->load('com_distyman_seo', JPATH_SITE, 'en-GB');
		$language->load('com_distyman_seo', __DIR__, $current);
		$language->load('com_distyman_seo', JPATH_SITE, $current);

		JLoader::registerNamespace('Sellacious\SEO', JPATH_SELLACIOUS . '/components/com_distyman_seo/libraries/src', false, false, 'psr4');

		JLoader::register('SeoMarkupHelper', __DIR__ . '/helpers/SeoMarkupHelper.php');

		$this->document = JFactory::getDocument();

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
			'onAfterInitialise'   => Priority::NORMAL,
			'onBeforeRender'      => Priority::NORMAL,
			'onBeforeCompileHead' => Priority::NORMAL,
			'onBeforeDisplayView' => Priority::NORMAL,
			'onRenderPagination'  => Priority::NORMAL,
		];
	}

	/**
	 * Add the SEO meta-tags to the html document based on current URL and configurations
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public function onBeforeRender()
	{
		if ($this->document->getType() !== 'html')
		{
			return;
		}

		$this->includeTagManagerScript();
		$this->document->setGenerator(JText::_('COM_DISTYMAN_SEO_HEAD_META_GENERATOR'));

		$app = JFactory::getApplication();

		if ($app->input->getMethod() === 'GET' && $app->get('sef') && $app->get('sef_rewrite'))
		{
			$redirect = $this->removeScriptPath();

			if ($redirect)
			{
				$app->redirect($redirect, 301);

				return;
			}
		}

		if ($this->isNofollow())
		{
			$this->document->setMetaData('robots', 'noindex, nofollow');
		}
		else
		{
			$this->addCanonicalUrl();
		}
	}

	/**
	 * Include google tag manager script on all pages on front end when its enabled
	 *
	 * @return  void
	 *
	 * @since   2.5.3
	 */
	protected function includeTagManagerScript()
	{
		$config = ConfigHelper::getInstance('com_distyman_seo', 'tagmanager');

		$delay       = $config->get('active.script_delay', 2000);
		$accountId   = $config->get('active.account_id');
		$containerId = $config->get('active.container_id');
		$gtmCode     = $config->get("accounts.$accountId.containers.$containerId.gtmcode", '');

		if ($gtmCode)
		{
			/** @var  JDocumentHtml $document */
			$document = $this->document;

			/** @noinspection BadExpressionStatementJS */
			$document->addCustomTag("<script>
					setTimeout(function() {
						<!-- Google Tag Manager -->
						(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
						new Date().getTime(),event:'gtm.js'}); const f=d.getElementsByTagName(s)[0],
						j=d.createElement(s),dl=l!=='dataLayer'?'&l='+l:'';j.async=true;j.src=
											'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
						})(window,document,'script','dataLayer','$gtmCode');
						<!-- End Google Tag Manager -->
					}, $delay)
				</script>");
		}
	}

	/**
	 * Remove the '/index.php' part from the SEF url
	 *
	 * @return  ?string
	 *
	 * @since   2.5.5
	 */
	protected function removeScriptPath(): ?string
	{
		$uri  = JUri::getInstance();
		$path = $uri->getPath();

		if (strpos($path, '/index.php') !== false)
		{
			/**  @noinspection  PhpDeprecationInspection */
			$uri->setPath(str_replace('/index.php', '', $path));

			return $uri;
		}

		return null;
	}

	/**
	 * Check if the current page should be nofollow
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	protected function isNofollow(): bool
	{
		$app = JFactory::getApplication();

		if (!$app->get('sef') || !$app->get('sef_rewrite'))
		{
			return true;
		}

		if ($app->input->getMethod() !== 'GET')
		{
			return true;
		}

		$uri = JUri::getInstance();

		if (strpos($uri->getPath(), '/index.php') !== false)
		{
			return true;
		}

		if (strpos($uri->getPath(), '/component/') !== false)
		{
			return true;
		}

		$query = $uri->getQuery(true);

		if (count($query) > 1 || (count($query) === 1 && !isset($query['page'])))
		{
			return true;
		}

		if (ConfigHelper::getInstance('com_distyman_seo')->get('basic.website_environment', 'production') === 'staging')
		{
			return true;
		}

		$menu = $app->getMenu()->getActive();

		if ($menu && $menu->getParams()->get('robots') === 'noindex, nofollow')
		{
			return true;
		}

		return false;
	}

	/**
	 * Add a canonical link of first page in head
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	protected function addCanonicalUrl()
	{
		$uri  = JUri::getInstance();
		$url  = $uri->toString();
		$page = $uri->getVar('page');

		if ($page != (int) $page || (int) $page <= 1)
		{
			$url = $uri->current();
		}

		$canUrl = '<link href="' . strtolower($url) . '" rel="canonical" />';

		/** @var  JDocumentHtml $document */
		$document = $this->document;

		$document->addCustomTag($canUrl);
	}

	/**
	 * Add the SEO rel pagination links
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function onRenderPagination(AbstractEvent $event)
	{
		/** @var Pagination $pagination */
		$pagination = $event->getArgument('pagination');
		$prev       = $pagination->getPrevPageLink();
		$next       = $pagination->getNextPageLink();

		/** @var  JDocumentHtml $document */
		$document = $this->document;

		if ($prev)
		{
			$document->addCustomTag('<link href="' . strtolower($prev) . '" rel="prev" />');
		}

		if ($next)
		{
			$document->addCustomTag('<link href="' . strtolower($next) . '" rel="next" />');
		}
	}

	/**
	 * Set seo related meta configuration if set
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	public function onBeforeDisplayView(AbstractEvent $event)
	{
		$app     = JFactory::getApplication();
		$context = $event->getArgument('context');
		$view    = $event->getArgument('view');
		$config  = ConfigHelper::getInstance('com_distyman_seo');

		if ($context == 'com_sellacious.product' && $app->isClient('site') && $config->getBool('google_markup.product', true))
		{
			$product       = $view->get('item');
			$googleProduct = SeoMarkupHelper::getGoogleProductData($product);

			if (!empty($googleProduct))
			{
				$this->document->addScriptDeclaration(json_encode($googleProduct, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES), 'application/ld+json');
			}
		}
		elseif ($context == 'com_sellacious.store')
		{
			$state   = $view->get('state');
			$storeId = $state->get('store.id', 0);

			if ($storeId > 0 && SeoMarkupHelper::getStoreSetting($storeId, 'google_markup.store'))
			{
				$data = SeoMarkupHelper::getGoogleStoreData($storeId);

				if ($data)
				{
					$this->document->addScriptDeclaration(json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES), 'application/ld+json');
				}
			}
		}
	}

	/**
	 * Load all google markup schemas in header
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public function onBeforeCompileHead()
	{
		$app  = JFactory::getApplication();
		$menu = $app->getMenu();
		$lang = JFactory::getLanguage();

		/** @var  JDocumentHtml $document */
		$document = $this->document;

		if ($menu->getActive() === $menu->getDefault($lang->getTag()))
		{
			$websiteSchema      = SeoMarkupHelper::getWebsiteSchema();
			$organisationSchema = SeoMarkupHelper::getOrganizationSchema();

			if (!empty($websiteSchema))
			{
				$document->addCustomTag('<script type="application/ld+json">' . json_encode($websiteSchema, JSON_UNESCAPED_SLASHES) . '</script>');
			}

			if (!empty($organisationSchema))
			{
				$document->addCustomTag('<script type="application/ld+json">' . json_encode($organisationSchema, JSON_UNESCAPED_SLASHES) . '</script>');
			}
		}
	}

	/**
	 * Check if the accessed URL is expired, and redirect to updated URL if applicable
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	public function onAfterInitialise()
	{
		$app = JFactory::getApplication();

		if ($app->input->getMethod() !== 'GET' || !$app->get('sef'))
		{
			return;
		}

		$url    = JUri::getInstance()->toString(['path', 'query']);
		$url    = str_ireplace(JUri::root(true), '', $url);
		$record = $this->findUrlRecord($url);

		if (!$record)
		{
			$this->logUnknownUrl($url);
		}
		elseif ($record->expired)
		{
			$url = $this->findLatestUrl($record->context, $record->unique_key);

			if ($url)
			{
				$app = JFactory::getApplication();

				$app->redirect(JUri::root(true) . $url, 301);
			}
		}
	}

	/**
	 * Find the given URL in the Sitemap Index
	 *
	 * @return  ?stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	protected function findUrlRecord($url)
	{
		$db = JFactory::getDbo();

		$query = $db->getQuery(true)
			->select(['id', 'context', 'unique_key', 'expired', 'sef_url'])
			->from($db->qn('#__distyman_seo_urls'))
			->where($db->qn('sef_url') . ' = ' . $db->q($url));

		$query->order('expired');

		return $db->setQuery($query, 0, 1)->loadObject();
	}

	/**
	 * Find the latest URL for the given context in the Sitemap Index
	 *
	 * @return  ?string
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.5
	 */
	protected function findLatestUrl($context, $uniqueKey)
	{
		$db = JFactory::getDbo();

		$query = $db->getQuery(true)
			->select($db->qn('sef_url'))
			->from($db->qn('#__distyman_seo_urls'))
			->where($db->qn('context') . ' = ' . $db->q($context))
			->where($db->qn('unique_key') . ' = ' . $db->q($uniqueKey))
			->where($db->qn('expired') . ' = 0');

		return $db->setQuery($query)->loadResult();
	}

	/**
	 * Log the given URL as unknown URL, for future investigation
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	protected function logUnknownUrl(string $url)
	{
		try
		{
			$db  = JFactory::getDbo();

			$query = $db->getQuery(true)
				->select($db->qn('id'))
				->from($db->qn('#__distyman_seo_unknown_urls'))
				->where($db->qn('url') . ' = ' . $db->quote($url));

			$repeatId = $db->setQuery($query)->loadResult();

			$query = $db->getQuery(true);

			if ($repeatId)
			{
				$query->update($db->qn('#__distyman_seo_unknown_urls'))
					->set($db->qn('access_count') . ' = ' . $db->qn('access_count') . ' + 1')
					->set($db->qn('last_updated_at') . ' = CURRENT_TIMESTAMP')
					->where($db->qn('id') . ' = ' . $db->quote($repeatId));
			}
			else
			{
				$query->insert($db->qn('#__distyman_seo_unknown_urls'))
					->columns($db->qn('url'))
					->values($db->quote($url));
			}

			$db->setQuery($query)->execute();
		}
		catch (RuntimeException $e)
		{
			JLog::add('Failed to log unknown URL access:' . $url . ' Error: ' . $e->getMessage(), JLog::WARNING);
		}
	}
}
