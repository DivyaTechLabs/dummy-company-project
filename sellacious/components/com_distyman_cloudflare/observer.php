<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

use Distyman\CDN\Cloudflare\CloudflareHelper;
use Joomla\Event\AbstractEvent;
use Joomla\Event\Dispatcher;
use Joomla\Event\Priority;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\Observer\AbstractObserver;
use Sellacious\Form\FormLock\FormLock;

/**
 * Sellacious Component Observer
 *
 * @since   2.5.4
 */
class ComDistymanCloudflareObserver extends AbstractObserver
{
	/**
	 * Method to return events to be observed by this observer
	 *
	 * @return  array  An array of events with method name as key and priority as value
	 *
	 * @since   2.5.4
	 */
	protected function getEventsMap()
	{
		return [
			'onPrepareForm'       => Priority::NORMAL,
			'onPrepareFormData'   => Priority::NORMAL,
			'onContentBeforeSave' => Priority::NORMAL,
			'onContentAfterSave'  => Priority::NORMAL,
			'onBeforeDisplayView' => Priority::NORMAL,
		];
	}

	/**
	 * @param Dispatcher $dispatcher
	 *
	 * @since   2.5.4
	 */
	public function __construct(Dispatcher $dispatcher)
	{
		parent::__construct($dispatcher);

		JLoader::registerNamespace('Distyman', __DIR__ . '/libraries/src');

		JFactory::getLanguage()->load('com_distyman_cloudflare', JPATH_SELLACIOUS . '/components/com_distyman_cloudflare');
		JFactory::getLanguage()->load('com_distyman_cloudflare', JPATH_SELLACIOUS);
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
	 * @since   2.5.4
	 */
	public function onPrepareForm(AbstractEvent $event)
	{
		$app  = $this->getApplication();
		$form = $event->getArgument('form');
		$data = $event->getArgument('data');

		if (!$app->isClient('sellacious') || !$form instanceof JForm)
		{
			return;
		}

		$name     = $form->getName();
		$registry = new Registry($data);

		if ($name == 'com_sellacious.setting' && $registry->get('subcontext') == 'security')
		{
			JForm::addFormPath(__DIR__ . '/models/forms');
			JForm::addFieldPath(__DIR__ . '/models/fields');

			$form->loadFile(__DIR__ . '/models/forms/config.xml', false);

			$this->verifyToggleSettings($form);
		}
	}

	/**
	 * Verify toggle settings like proxy, development mode are correct as per cloudflare
	 *
	 * @param   JForm  $form  The Form being loaded
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	protected function verifyToggleSettings($form)
	{
		if (!CloudflareHelper::isConfigured())
		{
			$form->removeField('development_mode', 'cloudflare');
			$form->removeField('purge_cache', 'cloudflare');
			$form->removeField('purge_cache_by_url', 'cloudflare');
			$form->removeField('disable_proxy', 'cloudflare');
			$form->removeField('distyman_cloudflare_configs', 'cloudflare');
			$form->removeField('distyman_cloudflare_shared_configs', 'cloudflare');
		}
		else
		{
			$config     = ConfigHelper::getInstance('com_sellacious', 'security');
			$cloudflare = CloudflareHelper::getApi();

			if (!CloudflareHelper::canConnect())
			{
				$form->setValue('development_mode', 'cloudflare', '0');
				$form->setValue('disable_proxy', 'cloudflare', '0');
				$form->setFieldAttribute('development_mode', 'disabled', true, 'cloudflare');
				$form->setFieldAttribute('purge_cache', 'disabled', true, 'cloudflare');
				$form->setFieldAttribute('purge_cache_by_url', 'disabled', true, 'cloudflare');
				$form->setFieldAttribute('disable_proxy', 'disabled', true, 'cloudflare');

				$this->getApplication()->enqueueMessage(JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_INVALID_DOMAIN_WARNING', $cloudflare->getDomain()), 'warning');
			}
			else
			{
				$settings = $cloudflare->getDevelopmentModeStatus(true);

				if (isset($settings['time_remaining']) && $settings['time_remaining'] > 0)
				{
					$hours   = $settings['time_remaining'] / 3600;
					$minutes = ($settings['time_remaining'] % 3600) / 60;
					$time    = sprintf('%dh:%dm', $hours, $minutes);

					$form->setValue('development_mode', 'cloudflare', '1');
					$form->setFieldAttribute('development_mode', 'message', JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_DEVELOPMENT_MODE_NOTE', $time), 'cloudflare');
				}
				else
				{
					$form->setValue('development_mode', 'cloudflare', '0');
				}

				if (CloudflareHelper::isProxyDisabled(true))
				{
					$now   = JFactory::getDate();
					$locks = new FormLock('com_sellacious', 'settings', 'security.cloudflare');
					$locks = $locks->toArray();

					if ((!isset($locks['cloudflare.disable_proxy']) || !$locks['cloudflare.disable_proxy']) && $config->get('cloudflare.enable_proxy_at'))
					{
						$remaining = JFactory::getDate($config->get('cloudflare.enable_proxy_at'))->diff($now)->format('%Hh %Im');

						$form->setFieldAttribute('disable_proxy', 'message', JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_DISABLE_PROXY_NOTE', $remaining), 'cloudflare');
					}
				}
			}

			if ($config->get('cloudflare.last_purged_at'))
			{
				$form->setFieldAttribute('purge_cache', 'message', JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_PURGE_CACHE_NOTE', $config->get('cloudflare.last_purged_at')), 'cloudflare');
			}
		}
	}

	/**
	 * Calls on form data preparation
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function onPrepareFormData(AbstractEvent $event)
	{
		$app     = JFactory::getApplication();
		$context = $event->getArgument('context');
		$data    = $event->getArgument('data');

		if (!$app->isClient('sellacious') || !is_object($data))
		{
			return;
		}

		if ($context == 'com_sellacious.setting' && $data->subcontext === 'security')
		{
			if (!isset($data->cloudflare))
			{
				$data->cloudflare = new stdClass;
			}

			$data->cloudflare->disable_proxy = CloudflareHelper::isProxyDisabled();
		}
	}

	/**
	 * Calls before a form is saved
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function onContentBeforeSave(AbstractEvent $event)
	{
		$app     = $this->getApplication();
		$context = $event->getArgument('context');
		$post    = $app->input->get('jform', [], 'array');

		if ($app->isClient('sellacious') && $context == 'com_sellacious.setting' && $post['subcontext'] == 'security')
		{
			$data   = $event->getArgument('table');
			$config = $data['cloudflare'];

			if (!array_filter($config))
			{
				return;
			}

			$cloudflare = CloudflareHelper::getApi($config);
			$domain     = JUri::getInstance()->getHost();

			if (!$cloudflare->canConnect($domain))
			{
				throw new Exception(JText::sprintf('COM_DISTYMAN_CLOUDFLARE_CONIG_INVALID_CREDENTIALS_ERROR'));
			}
		}
	}

	/**
	 * Calls after a form is saved
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.4
	 */
	public function onContentAfterSave(AbstractEvent $event)
	{
		$app     = $this->getApplication();
		$context = $event->getArgument('context');
		$data    = $event->getArgument('table');
		$post    = $app->input->get('jform', [], 'array');

		if ($app->isClient('sellacious') && $context == 'com_sellacious.setting' && $post['subcontext'] == 'security')
		{
			$config   = ConfigHelper::getInstance('com_sellacious', 'security');
			$settings = (array) $config->get('cloudflare', []);

			if (CloudflareHelper::canConnect())
			{
				$cloudflare = CloudflareHelper::getApi();

				$cloudflare->setDevelopmentMode((bool) $settings['development_mode']);
				$cloudflare->setProxyStatus(!$settings['disable_proxy']);

				$enableAt = JFactory::getDate('now');

				$enableAt->add(new DateInterval('PT3H'));

				$settings['enable_proxy_at'] = $enableAt->getTimestamp();
			}

			$lock = $this->getApplication()->input->getString('form_lock');
			$lock = json_decode($lock, true);

			if (is_array($lock))
			{
				$formLock = new FormLock('com_sellacious', 'settings', 'security.cloudflare');

				$formLock->set($lock);
			}

			unset($settings['development_mode']);
			unset($settings['purge_cache_by_url']);

			$config->set('cloudflare', $settings);
			$config->store();
		}
	}

	/**
	 * Method to include form locks
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	public function onBeforeDisplayView(AbstractEvent $event)
	{
		$context = $event->getArgument('context');
		$view    = $event->getArgument('view');

		if ($context === 'com_sellacious.setting' && $this->getApplication()->isClient('sellacious') && $view->get('item')->subcontext === 'security')
		{
			$lock = new FormLock('com_sellacious', 'settings', 'security.cloudflare');

			$view->document->addScriptOptions('adminForm.form_lock', (object) $lock->toArray());
		}

		$view->addTemplatePath(JPATH_SELLACIOUS . '/components/com_distyman_cloudflare/templates/overrides');
	}
}
