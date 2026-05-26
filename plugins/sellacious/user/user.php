<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Event\Event;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Template\FBPAccountRequestApprovedNotificationTemplate;
use Sellacious\Template\FBPAccountRequestNotificationTemplate;
use Sellacious\Template\FBPAccountRequestRejectedNotificationTemplate;
use Sellacious\Template\UserRegisterNotificationTemplate;

defined('_JEXEC') or die;

/**
 * Sellacious user plugin
 *
 * @since  1.5
 */
class PlgSellaciousUser extends JPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.1
	 */
	protected $autoloadLanguage = true;

	/**
	 * Register library for template classes
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onAfterInitialise()
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src', false, false, 'psr4');
	}

	/**
	 * Adds user registration template fields to the sellacious form for creating email templates
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   array  $data  The associated data for the form.
	 *
	 * @return  boolean
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (!$form instanceof JForm)
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		if ($form->getName() != 'com_sellacious.emailtemplate')
		{
			return true;
		}

		$contexts = array();

		$this->onFetchEmailContext('com_sellacious.emailtemplate', $contexts);

		if (!empty($contexts))
		{
			$array = is_object($data) ? ArrayHelper::fromObject($data) : (array) $data;

			if (array_key_exists($array['context'], $contexts))
			{
				list($ctx,) = explode('.', $array['context']);

				if ($ctx == 'fbp_account_request')
				{
					$form->setFieldAttribute('short_codes', 'template_class', FBPAccountRequestNotificationTemplate::class);
				}
				elseif ($ctx == 'fbp_account_request_approved')
				{
					$form->setFieldAttribute('short_codes', 'template_class', FBPAccountRequestApprovedNotificationTemplate::class);
				}
				elseif ($ctx == 'fbp_account_request_rejected')
				{
					$form->setFieldAttribute('short_codes', 'template_class', FBPAccountRequestRejectedNotificationTemplate::class);
				}
				elseif ($ctx == 'user_registration')
				{
					$form->setFieldAttribute('short_codes', 'template_class', UserRegisterNotificationTemplate::class);
				}

				$form->removeField('send_attachment');
			}
		}

		return true;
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
			$fbpContext = 'PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_FBP_ACCOUNT_REQUEST';

			$contexts['user_registration.self']             = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_USER_REGISTRATION_RECIPIENT_USER_USER');
			$contexts['user_registration.admin']            = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_USER_REGISTRATION_RECIPIENT_ADMIN_USER');
			$contexts['fbp_account_request.self']           = JText::_($fbpContext . '_RECIPIENT_USER_USER');
			$contexts['fbp_account_request.admin']          = JText::_($fbpContext . '_RECIPIENT_ADMIN_USER');
			$contexts['fbp_account_request_approved.self']  = JText::_($fbpContext . '_APPROVED_RECIPIENT_USER_USER');
			$contexts['fbp_account_request_approved.admin'] = JText::_($fbpContext . '_APPROVED_RECIPIENT_ADMIN_USER');
			$contexts['fbp_account_request_rejected.self']  = JText::_($fbpContext . '_REJECTED_RECIPIENT_USER_USER');
			$contexts['fbp_account_request_rejected.admin'] = JText::_($fbpContext . '_REJECTED_RECIPIENT_ADMIN_USER');
		}
	}

	/**
	 * Send emails on saving FBP Account Request.
	 *
	 * @param   string   $context  The calling context
	 * @param   JTable   $object   Holds the new message data
	 * @param   boolean  $isNew    If the content is just created
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function onContentAfterSave($context, $object, $isNew)
	{
		if ($context == 'com_sellacious.accountrequest')
		{
			$event = new Event('onContentAfterSave');
			$event->setArgument('accountrequest', (object) $object->getProperties(1));

			CommunicationHelper::eventNotification($event, FBPAccountRequestNotificationTemplate::class, array('self', 'admin'));
		}

		return true;
	}

	/**
	 * Method is called right after an item state is changed
	 *
	 * @param   string  $context  The calling context
	 * @param   int[]   $pks      Record ids which are affected
	 * @param   bool    $value    The new state value
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function onContentChangeState($context, $pks, $value)
	{
		if (count($pks) == 0)
		{
			return true;
		}

		try
		{
			if ($context == 'com_sellacious.accountrequest' && in_array($value, [0,1]))
			{
				$db        = JFactory::getDbo();
				$query     = $db->getQuery(true);
				$requestId = (int) $pks[0];

				$query->select('a.*, c.account_number')
					->from($db->qn('#__sellacious_account_requests', 'a'))
					->join('left', $db->qn('#__users', 'u') . ' ON u.id = a.processed_by')
					->join('left', $db->qn('#__sellacious_clients', 'c') . ' ON c.user_id = a.user_id')
					->where('a.id = ' . $requestId);

				if ($value == 1)
				{
					$class = FBPAccountRequestApprovedNotificationTemplate::class;

					$query->select('a.processed_date as approved_date, u.name as approved_by');
				}
				else
				{
					$class = FBPAccountRequestRejectedNotificationTemplate::class;

					$query->select('a.processed_date as rejected_date, u.name as rejected_by');
				}

				$db->setQuery($query);

				$request = $db->loadObject();

				$event = new Event('onContentChangeState');
				$event->setArgument('accountrequest', $request);

				CommunicationHelper::eventNotification($event, $class, array('self', 'admin'));
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * This method executes right before the application head is about to be rendered
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function onBeforeCompileHead()
	{
		$app = JFactory::getApplication();

		// Add Account request scripts
		if ($app->isClient('site'))
		{
			// TODO: There should be a check for whether account request functionality is enabled or not
			JHtml::_('behavior.formvalidator');
			JHtml::_('jquery.framework');
			JHtml::_('ctech.bootstrap');
			JHtml::_('ctech.lightBoxFramework');

			$links = [JUri::root() . 'index.php?open_modal=fbp_account_request'];

			JFactory::getDocument()->addScriptDeclaration('const fbpModalLinks = ' . json_encode($links, JSON_UNESCAPED_SLASHES) . ';');

			JHtml::_('stylesheet', 'com_sellacious/font-awesome.css', array('relative' => true, 'version' => S_VERSION_CORE));
			JHtml::_('stylesheet', 'com_sellacious/fe.view.accountrequest.css', array('relative' => true, 'version' => S_VERSION_CORE));

			JHtml::_('script', 'com_sellacious/util.render-messages.js', array('version' => S_VERSION_CORE, 'relative' => true));
			JHtml::_('script', 'com_sellacious/fe.view.accountrequest.js', array('relative' => true, 'version' => S_VERSION_CORE));

			// Load language scripts
			JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_NOTICE');
			JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_MESSAGE');
			JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_SUCCESS');
			JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_WARNING');
			JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_INFO');
			JText::script('COM_SELLACIOUS_ALERT_HEADING_TYPE_ERROR');
			JText::script('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_ERROR_NO_VISIBLE_FIELDS');
		}
	}
}
