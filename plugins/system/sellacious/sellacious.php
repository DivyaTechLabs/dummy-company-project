<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\CMS\Authentication\Authentication;
use Joomla\CMS\Authentication\AuthenticationResponse;
use Joomla\Event\Event;
use Joomla\Utilities\ArrayHelper;
use Joomla\Registry\Registry;
use Sellacious\Cart;
use Sellacious\Cart\Item\Internal;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Form\CheckoutQuestionsFormHelper;
use Sellacious\Security\Captcha\RecaptchaInvisible;
use Sellacious\Template\UserActivationPendingNotificationTemplate;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\Transaction\TransactionHelper;
use Sellacious\User\UserHelper;
use Joomla\CMS\User\UserHelper as JoomlaUserHelper;

JLoader::import('sellacious.loader');

/**
 * Sellacious user plugin
 *
 * @since  1.5
 */
class PlgSystemSellacious extends SellaciousPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    bool
	 *
	 * @since  3.1
	 */
	protected $autoloadLanguage = true;

	/**
	 * Whether this class has a configuration to inject into sellacious configurations
	 *
	 * @var    bool
	 *
	 * @since  2.4.0
	 */
	protected $hasConfig = true;

	/**
	 * Constructor.
	 *
	 * @param   object  $subject  The object to observe
	 * @param   array   $config   An optional associative array of configuration settings.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	public function __construct(&$subject, $config = array())
	{
		parent::__construct($subject, $config);

		// TODO: To be updated for Joomla 4
		JError::setErrorHandling(E_ERROR, 'callback', array('PlgSystemSellacious', 'handleError'));
	}

	/**
	 * Method to load sellacious dependencies on startup
	 *
	 * @return  void
	 *
	 * @since   1.5
	 *
	 * @throws  Exception
	 */
	public function onAfterInitialise()
	{
		JLoader::import('sellacious.loader');

		if (!class_exists('SellaciousHelper'))
		{
			return;
		}

		try
		{
			// Type of plugin is immaterial to sellacious, to Joomla as well anyway!
			$helper = SellaciousHelper::getInstance();

			$helper->core->loadPlugins();

			$this->registerClientApp();
			$this->checkPendingActivation();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::ERROR);
		}

		$this->override();

		$this->unlockTransactions();
		$this->restoreTestOrderStocks();

		$token   = $this->app->input->getString('_');
		$support = $this->app->input->getCmd('_c', '');
		$uid     = $this->app->input->getInt('_u');
		$parts   = explode(':', $token);

		if ($support === 'support')
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			if ($config->get('support_mode.enable'))
			{
				$passwd = $config->get('support_mode.passwd', '');
				$uid    = $uid ?: $config->get('support_mode.userid');

				if ($passwd === $token)
				{
					$sess = JFactory::getSession();
					$user = $uid ? JFactory::getUser($uid) : new JUser;

					$sess->set('user', $user);

					$this->app->redirect('index.php');
				}
				else
				{
					$this->app->enqueueMessage('Invalid password.', 'error');
				}
			}
		}
		elseif (count($parts) === 4)
		{
			list($ts, $uid, $salt, $hashed) = $parts;

			if (is_numeric($uid) && is_numeric($ts) && $uid > 0 && (time() - $ts) < 180)
			{
				$sess  = JFactory::getSession();
				$user  = JFactory::getUser($uid);
				$hash  = sha1($user->password . $salt . $ts);
				$match = strcmp($hash, $hashed) === 0;

				$sess->set('user', $match ? $user : new JUser);

				$this->app->redirect('index.php');
			}
		}
	}

	/**
	 * Render Captcha v3 for each page on the site, before the application is rendered
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onBeforeRender()
	{
		$captcha = new RecaptchaInvisible;
		$captcha->render();
	}

	/**
	 * Adds user registration template fields to the sellacious form for creating email templates
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   mixed  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @since   1.6
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (!$form instanceof JForm)
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		parent::onContentPrepareForm($form, $data);

		if ($form->getName() == 'com_modules.module')
		{
			$arr    = (array) $data;
			$module = ArrayHelper::getValue($arr, 'module');
			$cid    = ArrayHelper::getValue($arr, 'client_id');
			$client = JApplicationHelper::getClientInfo($cid);

			if ($module)
			{
				$this->loadModuleLanguage($module, $client->path);
				$this->loadModuleLanguage($module . '.sys', $client->path);
			}

			return true;
		}

		if ($form->getName() != 'com_sellacious.emailtemplate')
		{
			return true;
		}

		$contexts = array();

		$this->onFetchEmailContext('com_sellacious.emailtemplate', $contexts);

		if ($contexts)
		{
			$array = is_object($data) ? ArrayHelper::fromObject($data) : (array) $data;

			if (array_key_exists($array['context'], $contexts))
			{
				if (strpos($array['context'], 'password_reset') !== false)
				{
					$form->loadFile(__DIR__ . '/forms/password_reset.xml', false);
				}
				else
				{
					$form->loadFile(__DIR__ . '/forms/user_activation.xml', false);

					if (strpos($array['context'], 'user_activation') !== false)
					{
						$form->setFieldAttribute('short_codes', 'template_class', UserActivationPendingNotificationTemplate::class);
					}
				}

				$form->removeField('send_attachment');
			}
		}

		return true;
	}

	/**
	 * Called after save.
	 *
	 * @param   string    $context  The calling context
	 * @param   stdClass  $object   Holds the new message data
	 * @param   boolean   $isNew    If the content is just created
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function onContentAfterSave($context, $object, $isNew)
	{
		$helper = SellaciousHelper::getInstance();

		if ($context == 'com_sellacious.config')
		{
			$helper->category->setupNoFollowProductUrls();
			$helper->category->setupDisallowUrls();
		}
		elseif ($context == 'com_sellacious.category' && strpos($object->type, 'product/') !== false && $object->id)
		{
			$helper->category->setupNoFollowProductUrls($object->id);
			$helper->category->setupDisallowUrls($object->id);
		}

		return true;
	}

	/**
	 * Method is called when any extension configuration is being saved
	 *
	 * @param   string   $context  The extension
	 * @param   JTable   $table    DataBase Table object
	 * @param   boolean  $isNew    If the extension is new or not
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function onExtensionAfterSave($context, $table, $isNew)
	{
		if ($context == 'com_config.component' && $table->get('name') == 'com_users' && !$isNew)
		{
			// Sync "Allow registration" setting with sellacious
			$userConfig  = new Registry($table->get('params'));
			$securityCfg = ConfigHelper::getConfigForm('security');
			$allowReg    = $userConfig->get('allowUserRegistration', 1);
			$params      = $securityCfg->getData();

			$params->set('users.allow_user_registration', $allowReg);

			$securityCfg->save($params->toArray());
		}
	}

	/**
	 * Fetch the available context of email template
	 *
	 * @param   string    $context   The calling context
	 * @param   string[]  $contexts  The list of email context the should be populated
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	public function onFetchEmailContext($context, array &$contexts = array())
	{
		if ($context == 'com_sellacious.emailtemplate')
		{
			$contexts['user_activation.admin'] = JText::_('COM_SELLACIOUS_EMAILTEMPLATE_USER_ACTIVATION_RECIPIENT_ADMIN');
			$contexts['user_activation.self']  = JText::_('COM_SELLACIOUS_EMAILTEMPLATE_USER_ACTIVATION_RECIPIENT_USER');
			$contexts['password_reset.self']   = JText::_('COM_SELLACIOUS_EMAILTEMPLATE_USER_PASSWORD_RESET_RECIPIENT_USER');
		}
	}

	/**
	 * Deny login if it's not allowed or limited for few users
	 *
	 * @param   AuthenticationResponse  $response  Authorisation response
	 * @param   array                   $options   Login options
	 *
	 * @return  AuthenticationResponse
	 *
	 * @since   2.4.0
	 */
	public function onUserAuthorisation($response, $options)
	{
		// Only for frontend
		if (!$this->app->isClient('site'))
		{
			return $response;
		}

		$securityCfg = ConfigHelper::getInstance('com_sellacious', 'security');
		$allowLogin  = $securityCfg->get('users.allow_user_login', 1);

		if (!$allowLogin)
		{
			$userId       = (int) JoomlaUserHelper::getUserId($response->username);
			$isSuperAdmin = JFactory::getUser($userId)->authorise('core.admin');
			$allowedUsers = $securityCfg->get('users.users_allowed_login', '');
			$allowedUsers = array_filter(explode(',', $allowedUsers));

			// Super users will always be allowed to login
			if (!$isSuperAdmin && !in_array($userId, $allowedUsers))
			{
				$response->status = Authentication::STATUS_DENIED;
			}
		}

		return $response;
	}

	/**
	 * This method sends a reminder email for non-activated users.
	 *
	 * @return  void
	 *
	 * @since   1.3.3
	 */
	public function onAfterRoute()
	{
		if ($this->app->isClient('site'))
		{
			/*
			* Whenever below layout is used, we will always use "Protostar" template forcefully.
			* This is done to avoid situations where the template doesn't have jdoc statement for displaying messages.
			* This will override "Template Preview" security config for this layout.
			*/
			if ($this->app->input->get('tmpl') == 'component')
			{
				$this->app->setTemplate('protostar');
			}

			// Redirect user to home page if template preview is disabled
			$templateStyle = $this->app->input->getInt('templateStyle');
			$template      = $this->app->input->getString('template');

			if ($templateStyle || $template)
			{
				$securityCfg     = ConfigHelper::getInstance('com_sellacious', 'security');
				$templatePreview = $securityCfg->get('templates.template_preview', 0);

				if (!$templatePreview)
				{
					$this->app->redirect(JRoute::_('index.php'));
				}
			}
		}

		// Joomla 3.8 does not offer a onBeforeRenderModule event, so we are forced to do it here.
		if (JFactory::getDocument()->getType() === 'html')
		{
			$query = $this->db->getQuery(true);
			$query->select('DISTINCT module')
				  ->from('#__modules')
				  ->where('published = 1')
				  ->where('client_id = ' . (int) $this->app->getClientId());

			try
			{
				$modules = $this->db->setQuery($query)->loadColumn();

				foreach ($modules as $module)
				{
					$this->loadModuleLanguage($module);
				}
			}
			catch (Exception $e)
			{
			}
		}

		// Load component language in override order
		if ($option = $this->app->input->get('option'))
		{
			$lang = JFactory::getLanguage();

			$lang->load($option, JPATH_BASE . '/components/' . $option, null, true);
			$lang->load($option, JPATH_BASE, null, true);
		}

		$this->checkActivationLink();
		$this->checkRegistrationAccess();
		$this->redirectResetPassword();
	}

	/**
	 * Method to handle an error condition from JError.
	 *
	 * @param   JException  $error  The JException object to be handled.
	 *
	 * @return  void
	 *
	 * @since   2.4.3
	 */
	public static function handleError($error)
	{
		$app = JFactory::getApplication();

		if (!$app->isClient('site') || $error->getCode() !== 404)
		{
			JErrorPage::render($error);

			return;
		}

		$config   = ConfigHelper::getInstance('com_sellacious');
		$redirect = $config->get('redirect');

		if (!$redirect)
		{
			JErrorPage::render($error);

			return;
		}

		$app->redirect($redirect, 301);
	}

	/**
	 * Method to check if invalid activation link is used
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function checkActivationLink()
	{
		$app       = JFactory::getApplication();
		$task      = $app->input->getCmd('task');
		$component = $app->input->getCmd('option');

		if ($component == "com_users" && $task == 'registration.activate')
		{
			$token  = $app->input->getAlnum('token');
			$userId = $this->getUserIdFromToken($token);

			if (!$userId)
			{
				$app->enqueueMessage(JText::_('COM_SELLACIOUS_USER_ACTIVATION_TOKEN_NOT_FOUND'), 'notice');
				$this->app->redirect('index.php?option=com_users&view=login');
			}
		}
	}

	/**
	 * Check if registration is allowed on the site
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function checkRegistrationAccess()
	{
		$task   = $this->app->input->getCmd('task');
		$option = $this->app->input->getCmd('option');
		$view   = $this->app->input->getCmd('view');

		if ($option == 'com_users' && ($view == 'registration' || $task == 'registration.register'))
		{
			$securityCfg = ConfigHelper::getInstance('com_sellacious', 'security');

			if (!$securityCfg->get('users.allow_user_registration', 1))
			{
				$home = JRoute::_($this->app->getMenu()->getDefault()->link, false);
				$url  = $securityCfg->get('users.registration_url', $home) ?: $home;

				$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_USER_REGISTRATION_DISABLED'), 'warning');
				$this->app->redirect($url);
			}
		}
	}

	/**
	 * Redirect Joomla's Reset password page to corresponding Sellacious page
	 *
	 * @return  void
	 *
	 * @since   2.6.2
	 */
	protected function redirectResetPassword()
	{
		$option = $this->app->input->getCmd('option');
		$view   = $this->app->input->getCmd('view');
		$layout = $this->app->input->getCmd('layout');

		if ($option === 'com_users' && $view === 'reset')
		{
			$url = JRoute::_('index.php?option=com_sellacious&view=reset' . ($layout ? '&layout=' . $layout : ''), false);

			$this->app->redirect($url, 301);
		}
	}

	/**
	 * Method to get the user ID from the given token
	 *
	 * @param   string  $token
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	protected function getUserIdFromToken($token)
	{
		$db = JFactory::getDbo();

		$query = $db->getQuery(true);
		$query->select($db->qn('id'))
			->from($db->qn('#__users'))
			->where($db->qn('activation') . ' = ' . $db->q($token))
			->where($db->qn('block') . ' = ' . 1)
			->where($db->qn('lastvisitDate') . ' = ' . $db->q($db->getNullDate()));

		$db->setQuery($query);

		return (int) $db->loadResult();
	}

	/**
	 * This method executes right before the application head is about to be rendered
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function onBeforeCompileHead()
	{
		// External item buttons need JS handler, and they can be in any page, not just sellacious
		if (JFactory::getDocument()->getType() === 'html')
		{
			try
			{
				$this->addHtmlHead();
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}
	}

	/**
	 * Method to fake the Active menu id right before the modules are to be loaded
	 *
	 * @param   stdClass[]  $modules  The modules list
	 *
	 * @return  void
	 *
	 * @since   1.6.1
	 */
	public function onPrepareModuleList(&$modules)
	{
		$option = $this->app->input->getCmd('option');
		$view   = $this->app->input->getCmd('view');

		if ($option == 'com_sellacious' && $view == 'product')
		{
			$item      = null;
			$lang      = $this->app->input->getString('lang');
			$component = JComponentHelper::getComponent($option);

			$urls = array(
				'index.php?option=' . $option . '&view=product',
				'index.php?option=' . $option . '&view=sellacious',
				'index.php?option=' . $option . '',
			);

			foreach ($urls as $url)
			{
				$keys = array('component_id' => $component->id, 'link' => $url, 'language' => array($lang, '*'));
				$item = $this->app->getMenu()->getItems(array_keys($keys), array_values($keys), true);

				if (is_object($item))
				{
					break;
				}
			}

			if (!is_object($item))
			{
				$item = $this->app->getMenu()->getDefault();
			}

			if (is_object($item))
			{
				// We have menu for this view, lets use it
				$this->Itemid = $this->app->input->getInt('Itemid');

				$this->app->input->set('Itemid', $item->id);
			}
		}
	}

	/**
	 * Method to fake the Active menu id right before the modules are to be loaded
	 *
	 * @param   stdClass[]  $modules  The modules list
	 *
	 * @return  void
	 *
	 * @since   1.6.1
	 */
	public function onAfterModuleList(&$modules)
	{
		if (isset($this->Itemid))
		{
			$this->app->input->set('Itemid', $this->Itemid);

			unset($this->Itemid);
		}
	}

	/**
	 * Method called after an item is added/modified to cart
	 *
	 * @param   string    $context  The calling context
	 * @param   Internal  $oldItem  Old version of the cart item object
	 * @param   Internal  $item     The cart item object (latest)
	 * @param   Cart      $cart     The cart object
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onAfterAddCartItem($context, $oldItem, $item, $cart)
	{
		if ($context == 'com_sellacious.cart')
		{
			$formData = $this->app->input->post->get('jform', array(), 'array');

			// Save checkout form data for product (if there is any)
			if ($formData)
			{
				CheckoutQuestionsFormHelper::saveForm('product', $formData, $cart, $item);
			}
		}
	}

	/**
	 * Get a list of users that have not yet activated their account
	 *
	 * @param   int[]  $days  Number of days since registration
	 *
	 * @return  array
	 *
	 * @since   1.3.3
	 */
	protected function getInactiveUsers($days)
	{
		$users = array();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.name, a.username, a.email, a.block, a.registerDate, a.activation')
			->from($db->qn('#__users', 'a'))
			->where('a.block = 1')
			->where('a.activation != ' . $db->q(''));

		sort($days);

		foreach ($days as $day)
		{
			// If the job is missed for a whole day, no mails would be sent for that day on another day.
			$then  = JFactory::getDate()->modify(sprintf('-%d day', $day));
			$start = $then->format('Y-m-d 00:00:00');
			$end   = $then->format('Y-m-d 23:59:59');

			try
			{
				$sql = clone $query;
				$sql->select($db->q($day) . ' AS days')
					->where(sprintf('a.registerDate BETWEEN %s AND %s', $db->q($start), $db->q($end)));

				$db->setQuery($sql);

				if ($results = $db->loadObjectList())
				{
					foreach ($results as $result)
					{
						$users[$result->id] = $result;
					}
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		return array_values($users);
	}

	/**
	 * This method sends a reminder email for non-activated users.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	protected function checkPendingActivation()
	{
		// If we've already processed today, skip.
		$table = JTable::getInstance('MailQueue', 'SellaciousTable');
		$db    = JFactory::getDbo();
		$now   = JFactory::getDate();
		$query = $db->getQuery(true);

		$query->select('COUNT(1)')->from($db->qn($table->getTableName(), 'a'))
			->where('a.context LIKE ' . $db->q('user_activation.%', false))
			->where('a.created > ' . $db->q($now->format('Y-m-d 00:00:00')));

		try
		{
			$cnt = $db->setQuery($query)->loadResult();

			if ($cnt)
			{
				return;
			}
		}
		catch (Exception $e)
		{
			return;
		}

		// Send to the user
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => 'user_activation.self'));

		$params = new Registry($table->get('params'));
		$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
		$days   = array_filter($days);
		$users  = $this->getInactiveUsers($days);

		foreach ($users as $user)
		{
			$event = new Event('onAfterInitialise');
			$event->setArgument('user', $user);

			CommunicationHelper::eventNotification($event, UserActivationPendingNotificationTemplate::class, array('self'));
		}

		// Send to administrators
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => 'user_activation.admin'));

		$params = new Registry($table->get('params'));
		$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
		$days   = array_filter($days);

		$users = $this->getInactiveUsers($days);

		if (count($users))
		{
			$event = new Event('onAfterInitialise');
			CommunicationHelper::eventNotification($event, UserActivationPendingNotificationTemplate::class, array('admin'));
		}
	}

	/**
	 * This method tells Joomla about the sellacious client application.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	protected function registerClientApp()
	{
		$obj = new stdClass;

		$obj->id   = 2;
		$obj->name = 'sellacious';
		$obj->path = JPATH_SELLACIOUS;

		JApplicationHelper::addClientInfo($obj);
	}

	/**
	 * Load the language files for given module
	 *
	 * @param   string  $module  The extension name for which to load language
	 * @param   string  $path    The client base path
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	protected function loadModuleLanguage($module, $path = JPATH_BASE)
	{
		$lang = JFactory::getLanguage();

		$lang->load($module, $path . '/modules/' . $module, $lang->getDefault(), true, false);
		$lang->load($module, $path, $lang->getDefault(), true, false);
		$lang->load($module, $path . '/modules/' . $module, null, true, false);
		$lang->load($module, $path, null, true, false);
	}

	protected function override()
	{
		// Override JMail class
		if (file_exists(JPATH_LIBRARIES . '/sellacious/joomla/mail/JMail.php'))
		{
			JLoader::register('JMail', JPATH_LIBRARIES . '/sellacious/joomla/mail/JMail.php');
		}
	}

	/**
	 * Add common scripts to html document head
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function addHtmlHead()
	{
		// Add user information in js options
		$doc  = JFactory::getDocument();
		$user = JFactory::getUser();
		$obj  = new stdClass;

		$obj->id    = $user->id;
		$obj->name  = $user->name;
		$obj->guest = $user->guest;
		$obj->email = $user->email;

		$doc->addScriptOptions('sellacious.user', $obj);

		// Add frontend specific scripts
		if ($this->app->isClient('site') && class_exists('SellaciousHelper'))
		{
			JHtml::_('script', 'com_sellacious/util.cart.external-item.js', array('version' => S_VERSION_CORE, 'relative' => true));

			try
			{
				$config = ConfigHelper::getInstance('com_sellacious');

				if ($this->app->input->get('tmpl') !== 'component' && $config->get('product_compare'))
				{
					JHtml::_('script', 'com_sellacious/util.compare.js', array('version' => S_VERSION_CORE, 'relative' => true));
					JHtml::_('stylesheet', 'com_sellacious/util.compare-bar.css', array('version' => S_VERSION_CORE, 'relative' => true));
				}

				if ($config->get('cart_modal'))
				{
					JHtml::_('script', 'com_sellacious/util.cart.aio.js', array('version' => S_VERSION_CORE, 'relative' => true));
					JText::script('COM_SELLACIOUS_CART_CONFIRM_CLEAR_CART_ACTION_MESSAGE');

					$body = JHtml::_('ctechBootstrap.modal', 'modal-cart', '', '', '', array('size' => 'large', 'header' => false, 'v-centered' => true));
					$body = json_encode($body);

					// We should rather append a global html fragment only instead of detecting from js
					$doc->addScriptDeclaration(<<<JS
						jQuery(z => {
							if (z('#modal-cart').length === 0) {
								let html={$body};
								z('body').append(html);

								const cartModal = z('#modal-cart');
								const oo = new SellaciousViewCartAIO;
								oo.token = Joomla.getOptions('csrf.token');
								oo.initCart('#modal-cart .ctech-modal-body', true);
								cartModal.find('.ctech-modal-body').html('<div id="cart-items"></div>');
								cartModal.data('CartModal', oo);
							}
						});
JS
					);
				}

				$this->addScripts();
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		if (!$this->app->isClient('administrator') && class_exists('Sellacious\TestMode\TestModeHelper'))
		{
			if (TestModeHelper::isAllowed())
			{
				JText::script('COM_SELLACIOUS_TEST_MODE_SET_FAILED');
				JText::script('COM_SELLACIOUS_TEST_MODE_SAVE_SUCCESS_TITLE');
				JText::script('COM_SELLACIOUS_TEST_MODE_SAVE_FAILED_TITLE');

				JHtml::_('jquery.framework');
				JHtml::_('script', 'com_sellacious/util.test_mode.js', array('version' => S_VERSION_CORE, 'relative' => true));
			}
		}
	}

	/**
	 * Setup Google Analytics Code, Facebook Pixel Code and other external scripts in the head
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.1
	 */
	protected function addScripts()
	{
		/** @var  JDocumentHtml  $doc */
		$doc    = JFactory::getDocument();
		$config = ConfigHelper::getInstance('com_distyman_seo');

		$ga       = $config->get('analytics.google_analytics', 1);
		$gaCode   = $config->get('analytics.ga_code');
		$gaScript = $config->get('analytics.ga_script');

		if ($ga && $gaCode)
		{
			$gaScript = "<!-- Google Analytics Code -->
			<script async src='https://www.googletagmanager.com/gtag/js?id={$gaCode}'></script>
			<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', '{$gaCode}');
			</script>
			<!-- End Google Analytics Code -->
			";
		}

		if ($gaScript)
		{
			$doc->addCustomTag($gaScript);
		}

		$fbPixelCode   = $config->get('analytics.fb_pixel_code');
		$fbPixel       = $config->get('analytics.facebook_pixel', 1);
		$fbPixelScript = $config->get('analytics.fb_pixel_script');

		if ($fbPixel && $fbPixelCode)
		{
			$fbPixelScript = "
			<!-- Facebook Pixel Code -->
			<script>
			  !function(f,b,e,v,n,t,s)
			  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
			  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
			  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
			  n.queue=[];t=b.createElement(e);t.async=!0;
			  t.src=v;s=b.getElementsByTagName(e)[0];
			  s.parentNode.insertBefore(t,s)}(window, document,'script',
			  'https://connect.facebook.net/en_US/fbevents.js');
			  fbq('init', '{$fbPixelCode}');
			  fbq('track', 'PageView');
			</script>
			<noscript>
			  <img height='1' width='1' style='display:none;' alt='' src='https://www.facebook.com/tr?id=your-pixel-id-goes-here&ev=PageView&noscript=1'/>
			</noscript>
			<!-- End Facebook Pixel Code -->
			";
		}

		if ($fbPixelScript)
		{
			$doc->addCustomTag($fbPixelScript);
		}

		if ($misc = $config->get('analytics.misc_script'))
		{
			$doc->addCustomTag($misc);
		}
	}

	/**
	 * Method to restore stock for test orders which have enabled stock handling
	 *
	 * @since   2.4.0
	 */
	protected function restoreTestOrderStocks()
	{
		$useCRON = $this->params->get('test_order_restore_stock_cron', 'cron') == 'cron';
		$cronKey = $this->params->get('test_order_restore_stock_cron_key', '');
		$key     = $this->app->input->getString('restore_stock_test_order_key');

		// Either using cron then key should match or do it on every page load
		$canRun = $useCRON ? (trim($cronKey) != '' && $cronKey == $key) : true;

		if (!$canRun)
		{
			return;
		}

		$db = JFactory::getDbo();

		// Get Test orders
		$testOrders = $this->helper->order->loadObjectList(array(
			'list.select' => 'a.id, GROUP_CONCAT(oi.item_uid) as item_uids',
			'list.join'   => array(array('inner', $db->qn('#__sellacious_order_items', 'oi') . ' ON oi.order_id = a.id')),
			'list.group'  => 'a.id',
			'test_mode'   => 1,
		));

		foreach ($testOrders as $order)
		{
			$itemUids = explode(',', $order->item_uids);
			$this->helper->order->restoreTestOrderStock($order->id, $itemUids);
		}
	}

	/**
	 * Method to release all expired locked transactions
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function unlockTransactions()
	{
		SellaciousHelper::getInstance();

		$useCRON = $this->params->get('unlock_txn_cron', 1);
		$cronKey = $this->params->get('unlock_txn_cron_key', '');
		$key     = $this->app->input->getString('txn_cron_key');

		// Either using cron then key should match or do it on every page load
		$canRun = $useCRON ? (trim($cronKey) != '' && $cronKey == $key) : true;

		if (!$canRun)
		{
			return;
		}

		$date     = JFactory::getDate();
		$db       = JFactory::getDbo();
		$nullDate = $db->getNullDate();

		$transactionIds = $this->helper->transaction->loadColumn(array(
			'list.select' => 'a.id',
			'list.where'  => array(
				'(a.locked_until != ' . $this->db->q($nullDate) . ' AND a.locked_until < ' . $this->db->q($date->toSql()) . ')',
				'a.state = ' . TransactionHelper::STATE_LOCKED
			)
		));

		foreach ($transactionIds as $txnId)
		{
			// Remove the lock and set the status back to approved
			$this->helper->transaction->updateLock($txnId);
		}
	}
}
