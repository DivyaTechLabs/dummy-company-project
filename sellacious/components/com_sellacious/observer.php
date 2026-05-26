<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Event\AbstractEvent;
use Joomla\Event\Event;
use Joomla\Event\Priority;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Logs\CacheLogsCleaner;
use Sellacious\Cache\Logs\LegacyCacheLogsCleaner;
use Sellacious\Component\ComSellacious\Route\Router;
use Sellacious\Config\ConfigHelper;
use Sellacious\Document\LegalDocument;
use Sellacious\Document\UserAgreement;
use Sellacious\Event\Observer\AbstractObserver;
use Sellacious\ListView\ListTableFactory;
use Sellacious\Media\MediaIndexerList;
use Sellacious\Media\Management\EProductMediaScope;
use Sellacious\Media\Management\MediaScope;
use Sellacious\Media\Management\ProductSellersMediaScope;
use Sellacious\Media\Management\UserMediaScope;
use Sellacious\Media\Management\VariantMediaScope;
use Sellacious\Media\MediaFactory;
use Sellacious\Media\MediaIndexer;
use Sellacious\Media\Parser\CategoryPatternParser;
use Sellacious\Media\Parser\ProductPatternParser;
use Sellacious\Search\IndexHelper;
use Sellacious\SEO\Google\TagManager\Triggers\OnClickTrigger;
use Sellacious\SEO\Google\TagManager\Triggers\OnPageViewTrigger;
use Sellacious\SEO\Google\TagManager\TriggersCollection;
use Sellacious\Template\ManufacturerExportNotificationTemplate;

/**
 * Sellacious Component Observer
 *
 * @since   2.4.0
 */
class ComSellaciousObserver extends AbstractObserver
{
	/**
	 * Method to return events to be observed by this observer
	 *
	 * @return  array  An array of events with method name as key and priority as value
	 *
	 * @since   2.4.0
	 */
	protected function getEventsMap()
	{
		$events = array(
			'onPrepareForm'              => Priority::NORMAL,
			'onFetchNotificationContext' => Priority::NORMAL,
			'onAfterCacheRebuild'        => Priority::NORMAL,
			'onAfterInitialise'          => Priority::NORMAL,
			'onParseAttribute'           => Priority::NORMAL,
			'onLoadLogsCleanerRegistry'  => Priority::NORMAL,
			'onLoadMediaScopes'          => Priority::NORMAL,
			'onBeforeExecute'            => Priority::NORMAL,
			'onBeforeDisplayView'        => Priority::NORMAL,
			'onMediaIndexerLoaded'       => Priority::NORMAL,
			'onLoadGTMTriggers'          => Priority::NORMAL,
			'onAfterRoute'               => Priority::NORMAL
		);

		return $events;
	}

	/**
	 * Fetch email template contexts
	 *
	 * @param  AbstractEvent  $event
	 *
	 * @since  2.6.2
	 */
	public function onFetchNotificationContext(AbstractEvent $event)
	{
		$context  = $event->getArgument('context');
		$contexts = $event->getArgument('contexts');

		if ($context == 'com_sellacious.notification')
		{
			$prefix = 'COM_SELLACIOUS_MANUFACTURER_ALIAS_EXPORT_CONTEXT';

			$contexts['manufacturer_alias_export.seller'] = JText::_($prefix . '_SELLER');
			$contexts['manufacturer_alias_export.admin']  = JText::_($prefix . '_ADMIN');

			$event->setArgument('contexts', $contexts);
		}
	}

	/**
	 * Calls on form preparation
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function onPrepareForm(AbstractEvent $event)
	{
		$app  = $this->getApplication();
		$form = $event->getArgument('form');
		$data = $event->getArgument('data');

		if (!$form instanceof JForm)
		{
			return;
		}

		$name = $form->getName();

		if ($name == 'com_sellacious.emailtemplate' && $app->isClient('sellacious'))
		{
			$event = new Event('onFetchNotificationContext');
			$event->setArgument('context', 'com_sellacious.notification');
			$event->setArgument('contexts', array());

			$this->onFetchNotificationContext($event);

			$contexts = $event->getArgument('contexts');
			$array    = is_object($data) ? ArrayHelper::fromObject($data) : (array) $data;
			$context  = $array['context'];

			if (array_key_exists($context, $contexts) && ($context === 'manufacturer_alias_export.seller' || $context === 'manufacturer_alias_export.admin'))
			{
				$form->setFieldAttribute('short_codes', 'template_class', ManufacturerExportNotificationTemplate::class);
			}
		}
	}

	/**
	 * Method to register and load all necessary library classes
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onAfterInitialise(AbstractEvent $event)
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src');
		JLoader::registerNamespace('Sellacious\Component\ComSellacious', JPATH_SITE . '/components/com_sellacious/src', false, false, 'psr4');

		ListTableFactory::register('orders_config', 'Sellacious\ListView\OrdersListTable');
		ListTableFactory::register('order_items_config', 'Sellacious\ListView\OrderItemsListTable');
		ListTableFactory::register('field_params', 'Sellacious\ListView\FieldParamsListTable');

		$router = new Router;

		$router->register();

		$this->termsReminder();
	}

	/**
	 * Method to register the router
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onBeforeExecute(AbstractEvent $event)
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src');
		JLoader::registerNamespace('Sellacious\Component\ComSellacious', JPATH_SITE . '/components/com_sellacious/src', false, false, 'psr4');

		$router = new Router;

		$router->register();
	}

	/**
	 * Method to perform any task after full cache rebuild
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onAfterCacheRebuild(AbstractEvent $event)
	{
		if ($event->getArgument('context') === 'com_sellacious.cache.products')
		{
			$pks = $event->getArgument('pks');

			try
			{
				if ($pks === null)
				{
					$tmp = JFactory::getConfig()->get('tmp_path');

					try
					{
						file_put_contents($tmp . '/.index-lock', getmypid());

						$timer = CacheHelper::getTimer();

						if ($timer)
						{
							IndexHelper::setTimer($timer);
						}

						CacheHelper::isLive(false);

						IndexHelper::createIndex();

						CacheHelper::isLive(true);

						@unlink($tmp . '/.index-lock');
					}
					catch (Exception $e)
					{
						CacheHelper::isLive(true);

						@unlink($tmp . '/.index-lock');

						throw $e;
					}
				}
				else
				{
					IndexHelper::refreshIndex('products', $pks);
				}
			}
			catch (Exception $e)
			{
				JLog::add('Error in search reindexing after cache rebuild: ' . $e->getMessage(), JLog::ERROR);
			}
		}
	}

	/**
	 * Breakdown attribute name into name, type, prefix, suffix for importer
	 *
	 * @param   AbstractEvent  $event The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onParseAttribute(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context == 'com_importer.products')
		{
			$attribute = $event->getArgument('attribute');

			/*
			Regex used to match the pattern `$__Price:number__mm` where:
			$      = prefix (Leading Value)
			mm     = suffix (Trailing Value)
			number = field type
			Price  = field title
			*/
			$regex = '/(?:([^_:]+)__)?([^_:]*)(?::|)([^_:]*)(?:__([^_:]+))?/';
			preg_match($regex, $attribute, $matches);

			$prefix = isset($matches[1]) ? trim($matches[1]) : '';
			$name   = isset($matches[2]) ? trim($matches[2]) : '';
			$type   = isset($matches[3]) ? trim($matches[3]) : '';
			$suffix = isset($matches[4]) ? trim($matches[4]) : '';

			$field         = new stdClass;
			$field->name   = $name;
			$field->type   = strtolower($type);
			$field->params = array('value_prefix' => $prefix, 'value_suffix' => $suffix);

			$event->setArgument('parsed_attribute', $field);
		}
	}

	/**
	 * Method to register the logs cleaner
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onLoadLogsCleanerRegistry(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_sellacious')
		{
			$registry = $event->getArgument('registry');

			$registry->register('com_sellacious.cache', CacheLogsCleaner::class);
			$registry->register('com_sellacious.legacy_cache', LegacyCacheLogsCleaner::class);
		}
	}

	/**
	 * Method to register the media scopes
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function onLoadMediaScopes(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_distyman_media')
		{
			$config                = ConfigHelper::getInstance('com_sellacious');
			$imageExtensions       = explode(',', $config->get('allowed_image_extensions'));
			$attachmentsExtensions = explode(',', $config->get('allowed_attachment_extensions'));

			$productImagesScope      = new MediaScope('com_sellacious', 'products', 'images', '#__sellacious_products', true);
			$productAttachmentsScope = new MediaScope('com_sellacious', 'products', 'attachments', '#__sellacious_products', true);
			$categoryImagesScope     = new MediaScope('com_sellacious', 'categories', 'images', '#__sellacious_categories', true);
			$categoryBannersScope    = new MediaScope('com_sellacious', 'categories', 'banners', '#__sellacious_categories', true);

			$path = $config->get('media_products_images_path', '');

			if ($path != '')
			{
				$parser = new ProductPatternParser([$path]);

				$parser->setAllowedExtensions($imageExtensions);

				$productImagesScope->setPatternParser($parser);
			}

			$path = $config->getArray('media_products_attachments_path', []);

			if (count($path))
			{
				$parser = new ProductPatternParser(ArrayHelper::getColumn($path, 'value'));

				$parser->setAllowedExtensions($attachmentsExtensions);

				$productAttachmentsScope->setPatternParser($parser);
			}

			$path = $config->get('media_categories_images_path', '');

			if ($path != '')
			{
				$parser = new CategoryPatternParser([$path]);

				$parser->setAllowedExtensions($imageExtensions);

				$categoryImagesScope->setPatternParser($parser);
			}

			$path = $config->get('media_categories_banners_path', '');

			if ($path != '')
			{
				$parser = new CategoryPatternParser([$path]);

				$parser->setAllowedExtensions($imageExtensions);

				$categoryBannersScope->setPatternParser($parser);
			}

			MediaFactory::addScope($productImagesScope);
			MediaFactory::addScope($productAttachmentsScope);
			MediaFactory::addScope($categoryImagesScope);
			MediaFactory::addScope($categoryBannersScope);

			MediaFactory::addScope(new MediaScope('com_sellacious', 'categories', 'icon', '#__sellacious_categories', true));
			MediaFactory::addScope(new UserMediaScope('com_sellacious', 'clients', 'org_certificate', '#__sellacious_clients', true));
			MediaFactory::addScope(new EProductMediaScope('com_sellacious', 'eproduct_media', 'media', '#__sellacious_eproduct_media', true));
			MediaFactory::addScope(new EProductMediaScope('com_sellacious', 'eproduct_media', 'sample', '#__sellacious_eproduct_media', true));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'license', 'logo', '#__sellacious_licenses', true));
			MediaFactory::addScope(new UserMediaScope('com_sellacious', 'manufacturers', 'logo', '#__sellacious_manufacturers', true));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'paymentmethod', 'logo', '#__sellacious_paymentmethods', true));
			MediaFactory::addScope(new ProductSellersMediaScope('com_sellacious', 'product_sellers', 'attachments', '#__sellacious_product_sellers', true));

			MediaFactory::addScope(new MediaScope('com_sellacious', 'products', 'primary_image', '#__sellacious_products', true));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'products', 'datasheet', '#__sellacious_products', true));
			MediaFactory::addScope(new UserMediaScope('com_sellacious', 'sellers', 'logo', '#__sellacious_sellers', true));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'splcategories', 'badge', '#__sellacious_splcategories', true));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'splcategories', 'images', '#__sellacious_splcategories', true));
			MediaFactory::addScope(new VariantMediaScope('com_sellacious', 'variants', 'images', '#__sellacious_variants', true));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'user', 'avatar', '#__users', true));

			// Currently $hasRecordId is set to the hardcoded value for contexts that do not belong to a record because a hardocoded id is present in media registry and files
			MediaFactory::addScope(new MediaScope('com_sellacious', 'config', 'backoffice_logo', '#__sellacious_config', 1));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'config', 'eproduct_image_watermark', '#__sellacious_config', 1));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'config', 'purchase_exchange_icon', '#__sellacious_config', 2));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'config', 'purchase_return_icon', '#__sellacious_config', 2));
			MediaFactory::addScope(new MediaScope('com_sellacious', 'config', 'shop_logo', '#__sellacious_config', 1));

		}
	}

	/**
	 * Before page gets rendered
	 *
	 * @param   AbstractEvent  $event The event
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.5
	 */
	public function onBeforeDisplayView(AbstractEvent $event)
	{
		if ($event->getArgument('context') === 'com_sellacious.products' && $this->getApplication()->isClient('site'))
		{
			JHtml::_('script', 'com_sellacious/fe.breadcrumbs.js', array('relative' => true, 'version' => S_VERSION_CORE));
		}
	}

	/**
	 * Register media indexers of sellacious
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	public function onMediaIndexerLoaded(AbstractEvent $event)
	{
		$context = $event->getArgument('context');
		$config  = ConfigHelper::getInstance('com_sellacious');

		if ($context === 'sellacious.media.index')
		{
			/** @var MediaIndexerList $registry */
			$registry = $event->getArgument('indexer');

			$path = $config->get('media_products_images_path', '');

			if ($path != '')
			{
				$indexer = new MediaIndexer([$path]);

				$registry->register('product_images', $indexer);
			}

			$paths = ArrayHelper::getColumn($config->getArray('media_products_attachments_path'), 'value');

			if (count($paths))
			{
				$indexer = new MediaIndexer($paths);

				$registry->register('product_attachments', $indexer);
			}

			$path = $config->get('media_categories_images_path', '');

			if ($path != '')
			{
				$indexer = new MediaIndexer([$path]);

				$registry->register('category_images', $indexer);
			}

			$path = $config->get('media_categories_banners_path', '');

			if ($path != '')
			{
				$indexer = new MediaIndexer([$path]);

				$registry->register('category_banners', $indexer);
			}
		}
	}

	/**
	 * Register supported triggers for which data will be sent to GTM
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.3
	 */
	public function onLoadGTMTriggers(AbstractEvent $event)
	{
		$context = $event->getArgument('context');

		if ($context === 'com_distyman_seo.triggers')
		{
			/** @var TriggersCollection $collection */
			$collection = $event->getArgument('collection');

			$collection->registerTrigger('download-product-attachment', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_DOWNLOAD_PRODUCT_ATTACHMENT'), 'gtag-product-attachments'));
			$collection->registerTrigger('product-add-cart-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_ADD_TO_CART_BUTTON'), 'gtag-addcart'));
			$collection->registerTrigger('product-buy-now-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_BUY_NOW_BUTTON'), 'gtag-buynow'));
			$collection->registerTrigger('call-pricing-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CALL_PRICING_BUTTON'), 'gtag-price-call'));
			$collection->registerTrigger('email-pricing-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_EMAIL_PRICING_BUTTON'), 'gtag-price-email'));
			$collection->registerTrigger('all-categories-page-view', new OnPageViewTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_ALL_CATEGORIES_PAGE'), JRoute::link('site', 'index.php?option=com_sellacious&view=categories', JRoute::TLS_IGNORE, true)));
			$collection->registerTrigger('all-manufacturers-page-view', new OnPageViewTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_ALL_MFRS_PAGE'), JRoute::link('site', 'index.php?option=com_sellacious&view=manufacturers', JRoute::TLS_IGNORE, true)));
			$collection->registerTrigger('search-page-view', new OnPageViewTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_SEARCH_PAGE'), JRoute::link('site', 'index.php?option=com_sellacious&view=products&layout=search', JRoute::TLS_IGNORE, true)));
			$collection->registerTrigger('login-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_LOGIN_BUTTON'), 'gtag-login'));
			$collection->registerTrigger('save-address-checkout-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CHECKOUT_SAVE_ADDRESS_BUTTON'), 'gtag-checkout-save-address'));
			$collection->registerTrigger('address-next-checkout-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CHECKOUT_ADDRESS_NEXT_BUTTON'), 'gtag-checkout-address-next'));
			$collection->registerTrigger('shipping-next-checkout-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CHECKOUT_SHIPPING_NEXT_BUTTON'), 'gtag-checkout-shipping-next'));
			$collection->registerTrigger('questions-next-checkout-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CHECKOUT_QUESTIONS_NEXT_BUTTON'), 'gtag-checkout-questions-next'));
			$collection->registerTrigger('proceed-payment-checkout-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CHECKOUT_PROCEED_PAYMENT_BUTTON'), 'gtag-checkout-proceed-payment'));
			$collection->registerTrigger('paynow-checkout-button-click', new OnClickTrigger(\JText::sprintf('COM_SELLACIOUS_GTM_TRIGGER_CHECKOUT_PAY_NOW_BUTTON'), 'gtag-checkout-pay'));
		}
	}

	/**
	 * Handle product redirect after route parsing
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function onAfterRoute(AbstractEvent $event)
	{
		$app    = $this->getApplication();
		$option = $app->input->get('option');
		$view   = $app->input->get('view');
		$code   = $app->input->get('p');

		if (!$app->isClient('site') || $option !== 'com_sellacious' || $view !== 'product' || !$code)
		{
			return;
		}

		$config              = ConfigHelper::getInstance('com_sellacious');
		$enforceMainRedirect = $config->get('enforce_main_product_redirect', 0);

		if (!$enforceMainRedirect)
		{
			return;
		}

		$helper = SellaciousHelper::getInstance();
		$found  = $helper->product->parseCode($code, $productId, $variantId, $sellerUid);

		if (!$found || !$productId)
		{
			return;
		}

		if ($sellerUid > 0)
		{
			$mainProductCode = $helper->product->getCode($productId, $variantId, 0);
			$mainProductUrl  = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $mainProductCode);

			$app->redirect($mainProductUrl);
		}
	}

	/**
	 * Remind a seller to agree on terms and conditions
	 *
	 * @throws  Exception
	 *
	 * @since  2.6.2
	 */
	protected function termsReminder(): void
	{
		$allowed = AccessHelper::getAllowed('com_sellacious');

		// If the user can edit any user, they don't need to agree to any terms
		if ($allowed->get('user.edit'))
		{
			return;
		}

		$app    = $this->getApplication();
		$option = $app->input->get('option');
		$view   = $app->input->get('view');

		// Remind everywhere on Sellacious backend, except on agreement view
		if ($option === 'com_sellacious' && $view === 'useragreement')
		{
			return;
		}

		$helper         = SellaciousHelper::getInstance();
		$userId         = JFactory::getUser()->id;
		$sellerCategory = $helper->seller->getCategory($userId);

		// Remind terms agreement for sellers only
		if (!$sellerCategory)
		{
			return;
		}

		// If there are no terms, there can be no agreement
		$terms = new LegalDocument('terms', $sellerCategory);

		if (!$terms->getId())
		{
			return;
		}

		$agreement = new UserAgreement(JFactory::getUser()->id);

		if (!$agreement->hasAgreed())
		{
			$url  = JRoute::_('index.php?option=com_sellacious&view=useragreement', false);
			$link = JHtml::link($url, JText::_('COM_SELLACIOUS_USERAGREEMENT_TERMS'));

			$app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_USERAGREEMENT_ERROR_NOT_AGREED_YET', $link), 'warning');
		}
	}
}
