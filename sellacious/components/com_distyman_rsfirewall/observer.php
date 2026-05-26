<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

use Distyman\RSFirewall\Blocking\Lockdown;
use Distyman\RSFirewall\Blocking\UserBlocking;
use Distyman\RSFirewall\BackOffice;
use Distyman\RSFirewall\Helper\RSFHelper;
use Distyman\RSFirewall\RSFForm;
use Joomla\Event\AbstractEvent;
use Joomla\Event\Priority;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\Observer\AbstractObserver;

/**
 * Sellacious Component Observer
 *
 * @since   2.4.0
 */
class ComDistymanRsfirewallObserver extends AbstractObserver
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
		return array(
			'onAfterInitialise'   => Priority::NORMAL,
			'onAfterRoute'        => Priority::NORMAL,
			'onPrepareForm'       => Priority::NORMAL,
			'onPrepareFormData'   => Priority::NORMAL,
			'onContentBeforeSave' => Priority::NORMAL,
			'onContentAfterSave'  => Priority::NORMAL,
		);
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
		JLoader::registerNamespace('Distyman', __DIR__ . '/libraries/src');

		RSFHelper::loadLanguages();
		RSFHelper::loadDependencies();
	}

	/**
	 * Handle Sellacious backend login access
	 *
	 * @param   AbstractEvent  $event  The event object
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onAfterRoute(AbstractEvent $event)
	{
		// Deny Sellacious backend access, if applicable
		if ($this->getApplication()->isClient('sellacious'))
		{
			UserBlocking::execute();
		}

		// Sellacious backend login : Prompt for additional password if set
		BackOffice::promptLogin();

		// Disable Sellacious Super admin creation, if configured
		Lockdown::disableUserCreation();

		// Protect certain users from update
		Lockdown::monitorUsers();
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
	 * @since   2.4.0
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

			RSFForm::prepareForm($form);
		}
		elseif ($name == 'mod_login.login')
		{
			// Show ReCaptcha (v2) on sellacious backend login, if applicable
			$config = ConfigHelper::getInstance('com_sellacious', 'security');

			if ($config->get('com_rsfirewall.enable_sellacious_captcha', false))
			{
				JForm::addFormPath(__DIR__ . '/models/forms');

				$form->loadFile('mod_login/captcha');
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
	 * @since   2.4.0
	 */
	public function onPrepareFormData(AbstractEvent $event)
	{
		$app     = $this->getApplication();
		$context = $event->getArgument('context');
		$data    = $event->getArgument('data');

		if ($app->isClient('sellacious') && $context == 'com_sellacious.setting' && is_object($data) && $data->subcontext == 'security')
		{
			RSFForm::prepareData($data);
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
	 * @since   2.4.0
	 */
	public function onContentBeforeSave(AbstractEvent $event)
	{
		$app     = $this->getApplication();
		$context = $event->getArgument('context');
		$data    = $event->getArgument('table');

		// Processing data before saving security config
		if ($app->isClient('sellacious') && $context == 'com_sellacious.setting' && is_array($data) && $data['subcontext'] == 'security')
		{
			$config = ConfigHelper::getInstance('com_sellacious', 'security');

			// Don't save Administrator password on Sellacious config
			unset($data['com_rsfirewall']['backend_password']);
			unset($data['com_rsfirewall']['backend_password2']);

			if (strlen($data['sellacious_password']['password']))
			{
				$data['sellacious_password']['password'] = md5($data['sellacious_password']['password']);
			}
			else
			{
				// Do not save the blank password, retain the old data
				$data['sellacious_password']['password'] = $config->get('sellacious_password.password');
			}

			unset($data['sellacious_password']['password2']);

			$event->setArgument('table', $data);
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
	 * @since   2.4.0
	 */
	public function onContentAfterSave(AbstractEvent $event)
	{
		$app     = $this->getApplication();
		$context = $event->getArgument('context');
		$data    = $event->getArgument('table');
		$post    = $app->input->get('jform', array(), 'array');

		if ($app->isClient('sellacious') && $context == 'com_sellacious.setting' && $post['subcontext'] == 'security')
		{
			$registry = new Registry($data);
			$rsfData  = $post['com_rsfirewall'];

			// Restore administrator password for saving in RSFirewall Configurations
			$registry->set('com_rsfirewall.backend_password', $rsfData['backend_password']);
			$registry->set('com_rsfirewall.backend_password2', $rsfData['backend_password2']);

			RSFForm::save($registry);
		}
	}
}
