<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\User\User;
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Product;
use Sellacious\Template\AbandonedCartNotificationTemplate;
use Sellacious\Template\MessageNotificationTemplate;
use Sellacious\Template\ProductRatingNotificationTemplate;
use Sellacious\Template\ProductRatingSuccessTemplate;
use Sellacious\Template\ProductSaveNotificationTemplate;
use Sellacious\Template\QuestionNotificationTemplate;
use Sellacious\Template\SellerRegisterNotificationTemplate;
use Sellacious\Template\TransactionNotificationTemplate;
use Sellacious\Template\UserVerifiedNotificationTemplate;
use Sellacious\Template\UserRegisterNotificationTemplate;
use Sellacious\User\UserHelper;

jimport('sellacious.loader');

/**
 * Class plgSellaciousMailqueue
 *
 * @since   1.4.5
 */
class plgSellaciousMailQueue extends SellaciousPlugin
{
	/**
	 * Log entries collected during execution.
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $log = array();

	/**
	 * Load the language file on instantiation
	 *
	 * @var    boolean
	 *
	 * @since   1.4.5
	 */
	protected $autoloadLanguage = true;

	/**
	 * store previous record before modifying it
	 *
	 * @var    array
	 *
	 * @since   1.6.0
	 */
	protected $previousRecord = array();

	/**
	 * Register library for template classes
	 *
	 * @since   2.4.0
	 */
	public function onAfterInitialise()
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src', false, false, 'psr4');
	}

	/**
	 * Register library for template classes
	 * This will be needed to be loaded when executed on cli
	 *
	 * @since   2.5.1
	 */
	public function onBeforeExecute()
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src', false, false, 'psr4');
	}

	/**
	 * After route
	 *
	 * @since   2.4.0
	 */
	public function onAfterRoute()
	{
		// Notification for Abandoned cart
		$config = ConfigHelper::getInstance('com_sellacious');

		$useCRON = $config->get('cron', 1);
		$cronKey = $config->get('cron_key');
		$key     = $this->app->input->getString('abandoned_cart_key');

		// Skip if Cron use is enabled and the cronKey doesn't match
		if (!$useCRON  || (trim($cronKey) != '' && $cronKey == $key))
		{
			$t = microtime(true);

			try
			{
				$this->handleAbandonedCartEmail();
			}
			catch (Exception $e)
			{
				$this->log($e->getMessage());

				JLog::add($e->getMessage(), JLog::CRITICAL);
			}

			if ($useCRON) {
				echo '<pre>';
				echo 'Time (sec): ' . (microtime(true) - $t);
				echo "\n";
				echo implode("\n", $this->log);
				echo '</pre>';

				jexit();
			}
		}

		// Notification for Product rating
		$prnUseCRON = $config->get('prn_cron', 1);
		$prnCronKey = $config->get('prn_cron_key');
		$prnKey     = $this->app->input->getString('product_rating_notification');

		// Skip if Cron use is enabled and the cronKey doesn't match
		if (!$prnUseCRON  || (trim($prnCronKey) != '' && $prnCronKey == $prnKey))
		{
			$t = microtime(true);

			try
			{
				$this->handleProductRatingEmail();
			}
			catch (Exception $e)
			{
				$this->log($e->getMessage());

				JLog::add($e->getMessage(), JLog::CRITICAL);
			}

			if ($prnUseCRON) {
				echo '<pre>';
				echo 'Time (sec): ' . (microtime(true) - $t);
				echo "\n";
				echo implode("\n", $this->log);
				echo '</pre>';

				jexit();
			}
		}
	}

	/**
	 * Adds order email template fields to the sellacious form for creating email templates
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   array  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @since   1.4.5
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (!$form instanceof JForm)
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		if ($form->getName() == 'com_sellacious.config')
		{
			$form->loadFile(__DIR__ . '/forms/abandoned_cart_config.xml', false);
			$form->loadFile(__DIR__ . '/forms/product_rating_notification_config.xml', false);
		}

		if ($form->getName() != 'com_sellacious.emailtemplate')
		{
			return true;
		}

		$contexts = array();

		$this->onFetchEmailContext('com_sellacious.emailtemplate', $contexts);

		if (!empty($contexts))
		{
			$array = is_object($data) ? Joomla\Utilities\ArrayHelper::fromObject($data) : (array) $data;

			if (array_key_exists($array['context'], $contexts))
			{
				if (strpos($array['context'], 'product_rating_success') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', ProductRatingSuccessTemplate::class);
				}
				elseif (strpos($array['context'], 'product_rating_notification') !== false)
				{
					$form->loadFile(__DIR__ . '/forms/product_rating_notification.xml', false);
					$form->setFieldAttribute('short_codes', 'template_class', ProductRatingNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'client') !== false)
				{
					$form->loadFile(__DIR__ . '/forms/client_authorised.xml', false);
				}
				elseif (strpos($array['context'], 'message') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', MessageNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'seller') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', SellerRegisterNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'transaction') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', TransactionNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'product') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', ProductSaveNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'question') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', QuestionNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'user_verified') !== false)
				{
					$form->setFieldAttribute('short_codes', 'template_class', UserVerifiedNotificationTemplate::class);
				}
				elseif (strpos($array['context'], 'abandoned_cart_notification') !== false)
				{
					$form->loadFile(__DIR__ . '/forms/abandoned_cart_notification.xml', false);
					$form->setFieldAttribute('short_codes', 'template_class', AbandonedCartNotificationTemplate::class);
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
			$contexts['client_authorised_add.admin']         = JText::_('PLG_SELLACIOUS_MAILQUEUE_CLIENT_AUTHORISED_ADD_ADMIN');
			$contexts['client_authorised_add.client']        = JText::_('PLG_SELLACIOUS_MAILQUEUE_CLIENT_AUTHORISED_ADD_CLIENT');
			$contexts['client_authorised_add.user']          = JText::_('PLG_SELLACIOUS_MAILQUEUE_CLIENT_AUTHORISED_ADD_USER');
			$contexts['client_authorised_update.admin']      = JText::_('PLG_SELLACIOUS_MAILQUEUE_CLIENT_AUTHORISED_UPDATE_ADMIN');
			$contexts['client_authorised_update.client']     = JText::_('PLG_SELLACIOUS_MAILQUEUE_CLIENT_AUTHORISED_UPDATE_CLIENT');
			$contexts['client_authorised_update.user']       = JText::_('PLG_SELLACIOUS_MAILQUEUE_CLIENT_AUTHORISED_UPDATE_USER');
			$contexts['message.recipient']                   = JText::_('PLG_SELLACIOUS_MAILQUEUE_MESSAGE_RECIPIENT');
			$contexts['question.admin']                      = JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_ADMIN');
			$contexts['question.seller']                     = JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_SELLER');
			$contexts['question.self']                       = JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_USER');
			$contexts['question.reply']                      = JText::_('PLG_SELLACIOUS_MAILQUEUE_QUESTION_REPLY');
			$contexts['seller_register.admin']               = JText::_('PLG_SELLACIOUS_MAILQUEUE_SELLER_REGISTER_ADMIN');
			$contexts['seller_register.user']                = JText::_('PLG_SELLACIOUS_MAILQUEUE_SELLER_REGISTER_SELLER');
			$contexts['transaction_initiate_addfund.admin']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_INITIATE_ADDFUND_ADMIN');
			$contexts['transaction_initiate_addfund.user']   = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_INITIATE_ADDFUND_USER');
			$contexts['transaction_initiate_withdraw.admin'] = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_INITIATE_WITHDRAW_ADMIN');
			$contexts['transaction_initiate_withdraw.user']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_INITIATE_WITHDRAW_USER');
			$contexts['transaction_approved_addfund.admin']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_APPROVED_ADDFUND_ADMIN');
			$contexts['transaction_approved_addfund.user']   = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_APPROVED_ADDFUND_USER');
			$contexts['transaction_approved_withdraw.admin'] = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_APPROVED_WITHDRAW_ADMIN');
			$contexts['transaction_approved_withdraw.user']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_APPROVED_WITHDRAW_USER');
			$contexts['transaction_declined_addfund.admin']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_DECLINED_ADDFUND_ADMIN');
			$contexts['transaction_declined_addfund.user']   = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_DECLINED_ADDFUND_USER');
			$contexts['transaction_declined_withdraw.admin'] = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_DECLINED_WITHDRAW_ADMIN');
			$contexts['transaction_declined_withdraw.user']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_TRANSACTION_DECLINED_WITHDRAW_USER');
			$contexts['product.admin']                       = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_ADMIN');
			$contexts['product_query.recipient']             = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_QUERY');
			$contexts['abandoned_cart_notification.self']    = JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_NOTIFICATION_USER');
			$contexts['abandoned_cart_notification.admin']   = JText::_('PLG_SELLACIOUS_MAILQUEUE_ABANDONED_CART_NOTIFICATION_ADMIN');
			$contexts['product_rating_success.admin']        = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_ADMIN');
			$contexts['product_rating_success.seller']       = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SELLER');
			$contexts['product_rating_success.self']         = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_SUCCESS_SELF');
			$contexts['product_rating_notification.admin']   = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_ADMIN');
			$contexts['product_rating_notification.seller']  = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SELLER');
			$contexts['product_rating_notification.self']    = JText::_('PLG_SELLACIOUS_MAILQUEUE_PRODUCT_RATING_NOTIFICATION_SELF');
			$contexts['user_verified.self']                  = JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_VERIFIED_NOTIFICATION_SELF');
			$contexts['user_verified.admin']                 = JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_VERIFIED_NOTIFICATION_ADMIN');
		}
	}

	/**
	 * Before save content method.
	 *
	 * @param   string    $context  The calling context
	 * @param   stdClass  $object   Holds the new message data
	 * @param   boolean   $isNew    If the content is just created
	 *
	 * @return  boolean
	 *
	 * @since   1.6.0
	 */
	public function onContentBeforeSave($context, $object, $isNew)
	{
		if (!class_exists('SellaciousHelper'))
		{
			return true;
		}

		switch ($context)
		{
			case 'com_sellacious.question':
				$prevRecord = $this->getQuestion($object->id);
				$prevRecord = is_object($prevRecord) ? ArrayHelper::fromObject($prevRecord) : (array) $prevRecord;

				if ($prevRecord['state'] == 1 && $prevRecord['answer'] != $object->answer)
				{
					$this->previousRecord = $prevRecord;
				}
				break;
		}

		return true;
	}

	/**
	 * This method sends a registration email on new users created.
	 *
	 * @param   string    $context  The calling context
	 * @param   stdClass  $object   Holds the new message data
	 * @param   boolean   $isNew    If the content is just created
	 *
	 * @return  boolean
	 *
	 * @since   1.4.5
	 */
	public function onContentAfterSave($context, $object, $isNew)
	{
		if (!class_exists('SellaciousHelper'))
		{
			return true;
		}

		switch ($context)
		{
			case 'com_sellacious.message':
				$this->handleMessageSave($object, $isNew);
				break;
			case 'com_sellacious.seller':
				$this->handleSellerSave($object, $isNew);
				break;
			case 'com_sellacious.transaction':
				$this->handleTransaction($object, $isNew);
				break;
			case 'com_sellacious.client.authorised':
				$this->handleClientAuthorisedUser($object, $isNew);
				break;
			case 'com_sellacious.product':
				$this->handleProductSave($object, $isNew);
				break;
			case 'com_sellacious.question':
				$this->handleQuestionSave($object, $isNew);
				break;
			case 'com_sellacious.user':
				$this->handleUserSave($object, $isNew);
				break;
			case 'com_sellacious.register':
				$this->handleUserRegister($object, $isNew);
				break;
			case 'com_sellacious.rating':
				$type = $object->type;

				if ($type == 'product')
				{
					$this->handleRatingSave($object, $isNew);
				}
				break;
		}

		return true;
	}

	/**
	 * Change the state in core_content if the state in a table is changed
	 *
	 * @param   string   $context  The context for the content passed to the plugin.
	 * @param   array    $pks      A list of primary key ids of the content that has changed state.
	 * @param   integer  $value    The value of the state that the content has been changed to.
	 *
	 * @return  bool
	 *
	 * @since   1.4.5
	 */
	public function onContentChangeState($context, $pks, $value)
	{
		if (!class_exists('SellaciousHelper'))
		{
			return true;
		}

		if ($context == 'com_sellacious.transaction')
		{
			$helper = SellaciousHelper::getInstance();

			foreach ($pks as $pk)
			{
				$object = $helper->transaction->getItem($pk);

				$this->handleTransaction($object, false);
			}
		}

		return true;
	}

	/**
	 * Handle the events for transaction related events
	 *
	 * @param   stdClass  $transaction
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.5
	 */
	protected function handleTransaction($transaction, $isNew)
	{
		$states = array(
			SellaciousHelperTransaction::STATE_PENDING       => 'initiate',
			SellaciousHelperTransaction::STATE_APPROVAL_HOLD => 'initiate',
			SellaciousHelperTransaction::STATE_APPROVED      => 'approved',
			SellaciousHelperTransaction::STATE_DECLINED      => 'declined',
			SellaciousHelperTransaction::STATE_CANCELLED     => 'declined',
		);
		$state  = ArrayHelper::getValue($states, $transaction->state);
		$type   = explode('.', $transaction->reason, 2);
		$type   = reset($type);

		if ($state && $transaction->context == 'user.id' && ($type == 'addfund' || $type == 'withdraw'))
		{
			$event = new Event('onHandleTransaction');
			$event->setArgument('transaction', $transaction);

			if ($transaction->reason == 'addfund.gateway')
			{
				$mode = $this->helper->paymentMethod->getFieldValue($transaction->payment_method_id, 'title', JText::_('PLG_SELLACIOUS_MAILQUEUE_UNKNOWN_PAYMENT_MODE'));
			}
			else
			{
				$mode = JText::_('COM_SELLACIOUS_TRANSACTION_DIRECT_' . strtoupper($transaction->crdr ? $transaction->crdr : 'TX'));
			}

			$event->setArgument('mode', $mode);
			$event->setArgument('test_mode', (bool) $transaction->test_mode);

			$class = 'Sellacious\Template\Transaction' . ucfirst($state) . ucfirst($type) . 'Template';
			CommunicationHelper::eventNotification($event, $class, array('user', 'admin'));
		}
	}

	/**
	 * Handler for seller registration
	 *
	 * @param   stdClass  $object
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.5
	 */
	protected function handleSellerSave($object, $isNew)
	{
		// Seller registration triggers only for frontend registration
		if ($this->app->isSite() && $isNew)
		{
			$event = new Event('onContentAfterSave');
			$event->setArgument('user', $object);

			CommunicationHelper::eventNotification($event, SellerRegisterNotificationTemplate::class, array('admin', 'user'));
		}
	}

	/**
	 * Handler for user registration
	 *
	 * @param   stdClass|JUser  $user
	 * @param   bool            $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function handleUserSave($user, $isNew)
	{
		// Seller or Client registration triggers only for backoffice registration
		if ($this->app->isClient('sellacious') && $user instanceof JUser && $isNew)
		{
			$event = new Event('onContentAfterSave');
			$event->setArgument('user', $user);

			$uParams           = JComponentHelper::getParams('com_users');
			$needsVerification = $uParams->get('useractivation') == 1 || $uParams->get('useractivation') == 2;

			if ($user->get('seller_category_id'))
			{
				CommunicationHelper::eventNotification($event, SellerRegisterNotificationTemplate::class, array('admin', 'user'));
			}
			elseif ($user->get('client_category_id') && ($needsVerification && $user->block))
			{
				CommunicationHelper::eventNotification($event, UserRegisterNotificationTemplate::class, array('self'));
			}
		}
	}

	/**
	 * Handler for user registration front-end
	 *
	 * @param   stdClass|JUser  $user
	 * @param   bool            $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function handleUserRegister($user, $isNew)
	{
		$jconfig          = ComponentHelper::getParams('com_users');
		$activation       = $jconfig->get('useractivation');
		$needsVerfication = $activation == 1 || $activation == 2;

		// user registration triggers only for frontend registration
		if ($this->app->isClient('site') && $isNew && $needsVerfication)
		{
			$event = new Event('onContentAfterSave');
			$event->setArgument('user', $user);

			CommunicationHelper::eventNotification($event, UserRegisterNotificationTemplate::class, array('self'));
		}
	}

	/**
	 * Handler for seller registration
	 *
	 * @param   stdClass  $object
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @since   1.4.5
	 */
	protected function handleClientAuthorisedUser($object, $isNew)
	{
		$ctx          = $isNew ? 'client_authorised_add' : 'client_authorised_update';
		$replacements = $this->getValues($ctx, $object);

		// Send to beneficiary
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => $ctx . '.user'));

		if ($table->get('state'))
		{
			$recipients = explode(',', $table->get('recipients'));

			if ($table->get('send_actual_recipient'))
			{
				$emails     = (array) $this->getEmailAddresses($object->user_id);
				$recipients = array_merge($emails, $recipients);
			}

			CommunicationHelper::addMailToQueue($table, $replacements, $recipients);
		}

		// Send to concerned client
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => $ctx . '.client'));

		if ($table->get('state'))
		{
			$recipients = explode(',', $table->get('recipients'));

			if ($table->get('send_actual_recipient'))
			{
				$emails     = (array) $this->getEmailAddresses($object->client_uid);
				$recipients = array_merge($emails, $recipients);
			}

			CommunicationHelper::addMailToQueue($table, $replacements, $recipients);
		}

		// Send to administrators
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => $ctx . '.admin'));

		if ($table->get('state'))
		{
			$recipients = explode(',', $table->get('recipients'));

			if ($table->get('send_actual_recipient'))
			{
				$adminEmails = (array) $this->getAdminEmailAddresses();
				$recipients  = array_merge($adminEmails, $recipients);
			}

			CommunicationHelper::addMailToQueue($table, $replacements, $recipients);
		}
	}

	/**
	 * Handler for message save
	 *
	 * @param   stdClass  $object
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 * @since   1.4.5
	 */
	protected function handleMessageSave($object, $isNew)
	{
		if ($isNew)
		{
			// Special handling for message of product query type
			if ($object->context === 'product.query')
			{
				$context = 'product_query.recipient';
				$table   = JTable::getInstance('EmailTemplate', 'SellaciousTable');

				$table->load(array('context' => $context));

				// B/C for < v1.6.0, just copy the template
				if (!$table->get('id'))
				{
					$table->load(array('context' => 'message.recipient'));
					$table->set('id', 0);
					$table->set('context', $context);

					$table->store();
				}

				if ($table->get('state'))
				{
					$emails = $this->getEmailAddresses((array) $object->recipient);

					// This can be a bulk email to thousands of users, so split them separately for accessibility
					$oRecipients = explode(',', $table->get('recipients'));

					foreach ($emails as $email)
					{
						if ($table->get('send_actual_recipient'))
						{
							$recipients = array_merge((array) $email, $oRecipients);
						}
						else
						{
							$recipients = $oRecipients;
						}

						CommunicationHelper::addMailToQueue($table, $this->getValues($context, $object), $recipients);
					}
				}
			}
			else
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('message', $object);

				CommunicationHelper::eventNotification($event, MessageNotificationTemplate::class, array('recipient'));
			}
		}
	}


	/**
	 * Handler for Product save
	 *
	 * @param   stdClass  $object
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	protected function handleProductSave($object, $isNew)
	{
		$config     = ConfigHelper::getInstance('com_sellacious');
		$isSendMail = $config->get('send_mail_product_creation', 1);

		if ($isNew && $isSendMail)
		{
			// Send to administrators
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => 'product.admin'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('product', $object);

				CommunicationHelper::eventNotification($event, ProductSaveNotificationTemplate::class, array('admin'));
			}
		}
	}

	/**
	 * Handler for question save
	 *
	 * @param   stdClass  $object
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	protected function handleQuestionSave($object, $isNew)
	{
		$object->previous_answer = '';

		if ($isNew)
		{
			// Send to administrators
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => 'question.admin'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('question', $object);

				CommunicationHelper::eventNotification($event, QuestionNotificationTemplate::class, array('admin'));
			}

			// Send to the customer
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => 'question.self'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('question', $object);

				CommunicationHelper::eventNotification($event, QuestionNotificationTemplate::class, array('self'));
			}

			// Send to the respective sellers
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => 'question.seller'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('question', $object);

				CommunicationHelper::eventNotification($event, QuestionNotificationTemplate::class, array('seller'));
			}
		}
		else
		{
			// Check Seller is modifying his reply
			if ($this->previousRecord && $this->previousRecord['id'] == $object->id
				&& $this->previousRecord['answer'] != $object->answer)
			{
				$object->previous_answer = $this->previousRecord['answer'];
			}

			// Send Reply to the customer
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => 'question.reply'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('question', $object);

				CommunicationHelper::eventNotification($event, QuestionNotificationTemplate::class, array('reply'));
			}
		}
	}

	/**
	 * Get the email addresses for the recipient users
	 *
	 * @param   int[]  $pks
	 *
	 * @return  string[]
	 *
	 * @since   1.4.5
	 */
	protected function getEmailAddresses($pks)
	{
		$db     = JFactory::getDbo();
		$query  = $db->getQuery(true);
		$emails = array();
		$pks    = (array) $pks;

		try
		{
			if (count($pks))
			{
				$query->select('email')->from('#__users')
					->where('id IN (' . implode(',', $pks) . ')');

				$emails = (array) $db->setQuery($query)->loadColumn();
			}
		}
		catch (RuntimeException $e)
		{
		}

		return $emails;
	}

	/**
	 * Get a list of administrator users who can receive administrative emails
	 *
	 * @return  string[]
	 *
	 * @since   1.4.5
	 */
	protected function getAdminEmailAddresses()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		try
		{
			$uids = UserHelper::getSuperUsers();

			$query->select('DISTINCT  u.email')
				->from($db->qn('#__users', 'u'))
				->where('u.block = 0')
				->where('u.id IN (' . implode(', ', $uids) . ')');

			$db->setQuery($query);
			$admins = $db->loadColumn();
		}
		catch (Exception $e)
		{
			$admins = array();
		}

		return $admins;
	}

	/**
	 * Get an array of replacement data for an email
	 *
	 * @param   string  $context
	 * @param   object  $object
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.5
	 */
	protected function getValues($context, $object)
	{
		$helper      = SellaciousHelper::getInstance();
		$emailParams = $helper->config->getEmailParams();

		switch ($context)
		{
			case 'product_query.recipient':
				$senderName = $object->sender ? JFactory::getUser($object->sender)->name : JText::_('PLG_SELLACIOUS_MAILQUEUE_SENDER_GUEST');
				$values     = array(
					'sitename'     => JFactory::getConfig()->get('sitename'),
					'site_url'     => rtrim(JUri::root(), '/'),
					'email_header' => $emailParams->get('header', ''),
					'email_footer' => $emailParams->get('footer', ''),
					'date'         => JHtml::_('date', $object->created, 'F d, Y h:i A T'),
					'sender_name'  => $senderName,
					'subject'      => $object->title,
					'body'         => $object->body,
				);
				break;

			case 'seller_register':
				$filters    = array(
					'list.select' => 'l.title',
					'list.from'   => '#__sellacious_addresses',
					'list.where'  => 'a.user_id = ' . (int) $object->id,
					'list.order'  => 'is_primary DESC',
					'list.join'   => array(
						array('inner', '#__sellacious_locations l ON l.id = a.country'),
					)
				);
				$country    = $helper->user->loadResult($filters);
				$mobile     = $helper->profile->loadResult(array('list.select' => 'a.mobile', 'user_id' => $object->id));
				$sellerInfo = $helper->seller->loadObject(array(
					'list.select' => 'a.title AS company, a.store_name AS store',
					'user_id'     => $object->id,
				));

				$user   = JFactory::getUser($object->id);
				$values = array(
					'sitename'     => JFactory::getConfig()->get('sitename'),
					'site_url'     => rtrim(JUri::root(), '/'),
					'email_header' => $emailParams->get('header', ''),
					'email_footer' => $emailParams->get('footer', ''),
					'date'         => JHtml::_('date', 'now', 'F d, Y h:i A T'),
					'name'         => $user->name,
					'username'     => $user->username,
					'email'        => $user->email,
					'phone'        => $mobile,
					'company'      => trim($sellerInfo->company) ?: JText::_('PLG_SELLACIOUS_MAILQUEUE_UNKNOWN_COMPANY'),
					'store'        => trim($sellerInfo->store) ?: JText::_('PLG_SELLACIOUS_MAILQUEUE_UNKNOWN_STORE'),
					'country'      => trim($country ?: $helper->location->ipToCountryName()) ?: JText::_('PLG_SELLACIOUS_MAILQUEUE_UNKNOWN_COUNTRY'),
				);
				break;

			case 'client_authorised_add':

			case 'client_authorised_update':
				$profileC   = $helper->profile->getItem(array('user_id' => $object->client_uid));
				$clientC    = $helper->client->getItem(array('user_id' => $object->client_uid));
				$userC      = $helper->user->getItem(array('id' => $object->client_uid));
				$userU      = $helper->user->getItem(array('id' => $object->user_id));
				$c_currency = $helper->currency->forUser($object->client_uid, 'code_3');

				$values = array(
					'sitename'         => JFactory::getConfig()->get('sitename'),
					'site_url'         => rtrim(JUri::root(), '/'),
					'email_header'     => $emailParams->get('header', ''),
					'email_footer'     => $emailParams->get('footer', ''),
					'date'             => JHtml::_('date', 'now', 'F d, Y h:i A T'),
					'client_name'      => $userC->name,
					'client_email'     => $userC->email,
					'client_phone'     => $profileC->mobile,
					'client_company'   => $clientC->business_name ?: JText::_('JNONE'),
					'user_name'        => $userU->name,
					'user_email'       => $userU->email,
					'credit_limit'     => $helper->currency->display($object->credit_limit, $c_currency, $c_currency, null, 2),
					'credit_limit_old' => $helper->currency->display($object->credit_limit_old, $c_currency, $c_currency, null, 2),
				);
				break;
			default:
				$values = array();
		}

		return $values;
	}

	/**
	 * Get the question record
	 *
	 * @param   int   $id   The Question Id
	 *
	 * @return  stdClass|bool
	 *
	 * @since   1.6.0
	 */
	protected function getQuestion($id)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select('q.*')
			->from('#__sellacious_product_questions AS q')
			->where('q.id = ' . (int) $id);

		try
		{
			$question = $db->setQuery($query)->loadObject();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::ALERT);

			return false;
		}

		return $question;
	}

	/**
	 * Method to handle Abandoned Cart Email
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.4.0
	 */
	protected function handleAbandonedCartEmail()
	{
		$context = 'abandoned_cart_notification';

		if (!$this->checkTodayEmail($context))
		{
			// Send to customers
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.self'));

			if ($table->get('state'))
			{
				$params = new Registry($table->get('params'));
				$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
				$days   = array_filter($days, 'is_numeric');

				sort($days);

				if (count($days) > 0)
				{
					$cartDetails = $this->getAbandonedCartDetail($days);

					$event = new Event('onAfterRoute');

					foreach ($cartDetails as $key => $cartDetail)
					{
						$event->setArgument('customerId', $key);
						$event->setArgument('cartItems', $cartDetail);

						JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');
						CommunicationHelper::eventNotification($event, AbandonedCartNotificationTemplate::class, array('self'));
					}
				}
			}

			// Send to admin
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.admin'));

			if ($table->get('state'))
			{
				$params = new Registry($table->get('params'));
				$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
				$days   = array_filter($days, 'is_numeric');

				sort($days);

				if (count($days) > 0)
				{
					$cartDetails = $this->getAbandonedCartDetail($days, 1);

					$event = new Event('onAfterRoute');
					$event->setArgument('customerId', '');
					$event->setArgument('cartItems', $cartDetails);

					JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');
					CommunicationHelper::eventNotification($event, AbandonedCartNotificationTemplate::class, array('admin'));
				}
			}
		}
	}

	/**
	 * Method to get Abandoned Cart Items
	 *
	 * @param   array    $days
	 * @param   boolean  $forAdmin
	 *
	 * @return  array
	 *
	 * @since  2.4.0
	 */
	protected function getAbandonedCartDetail($days, $forAdmin = false)
	{
		$db          = JFactory::getDbo();
		$query       = $db->getQuery(true);
		$cartDetails = array();

		$query->select('a.user_id, a.uid, a.quantity, a.created, c.name AS userName, c.email')
			->from($db->qn('#__sellacious_cart', 'a'))
			->join('LEFT', $db->qn('#__users', 'c') . ' ON (' . $db->qn('c.id') . ' = ' . $db->qn('a.user_id') . ')')
			->where('a.user_id > 0')
			->where('a.state = 1')
			->order('a.user_id');

		foreach ($days as $day)
		{
			$then  = JFactory::getDate()->modify("-{$day} days");
			$start = $then->format('Y-m-d 00:00:00');
			$end   = $then->format('Y-m-d 23:59:59');

			try
			{
				$sql = clone $query;
				$sql->select($db->q($day) . ' AS days')
						->where(sprintf('a.created BETWEEN %s AND %s', $db->q($start), $db->q($end)));
				$db->setQuery($sql);

				$results = $db->loadObjectList();

				if ($results)
				{
					foreach ($results as $result)
					{
						$cartDetail           = new stdClass();
						$cartDetail->user_id  = $result->user_id;
						$cartDetail->item_uid = $result->uid;
						$cartDetail->quantity = $result->quantity;
						$cartDetail->days     = $result->days;
						$cartDetail->created  = $result->created;

						if ($forAdmin)
						{
							$cartDetails[] = $cartDetail;
						}
						else
						{
							$cartDetails[$result->user_id][] = $cartDetail;
						}
					}
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		return $cartDetails;
	}

	/**
	 * Handler for rating save
	 *
	 * @param   stdClass  $object
	 * @param   bool      $isNew
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function handleRatingSave($object, $isNew)
	{
		try
		{
			$context      = 'product_rating_success';
			$rating = $this->getProductRating($object);

			// Send to customers
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.self'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('rating', $rating);

				CommunicationHelper::eventNotification($event, ProductRatingSuccessTemplate::class, array('self'));
			}

			// Send to seller
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.seller'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('rating', $rating);

				CommunicationHelper::eventNotification($event, ProductRatingSuccessTemplate::class, array('seller'));
			}

			// Send to admin
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.admin'));

			if ($table->get('state'))
			{
				$event = new Event('onContentAfterSave');
				$event->setArgument('rating', $rating);

				CommunicationHelper::eventNotification($event, ProductRatingSuccessTemplate::class, array('admin'));
			}
		}
		catch (Exception $e)
		{
			// Ignore
		}
	}

	/**
	 * Method to get Abandoned Cart Items
	 *
	 * @param   object  $object
	 *
	 * @since  2.4.0
	 */
	protected function getProductRating($object)
	{
		$rating = new stdClass();

		try
		{
			$productId = $object->product_id;
			$variantId = $object->variant_id;

			$rating->seller_uid = $object->seller_uid;

			$seller  = $this->helper->seller->getItem(array('user_id' => $rating->seller_uid));
			$product = new Product($productId, $variantId, $rating->seller_uid);

			if ($object->author_id > 0) {
				$author = JFactory::getUser($object->author_id);

				$rating->author_id   = $object->author_id;
				$rating->authorName  = $author->get('name');
				$rating->authorEmail = $author->get('email');
			} else {
				$rating->author_id   = 0;
				$rating->authorName  = $object->author_name;
				$rating->authorEmail = $object->author_email;
			}

			// Seller Rating
			$sellerRating = $this->helper->rating->loadResult(array(
					'list.select' => 'a.rating',
					'list.where' => array(
						'a.type = ' . $this->db->q('seller'),
						'a.seller_uid = ' . (int)$rating->seller_uid,
						'a.product_id = ' . (int)$productId,
						'a.variant_id = ' . (int)$variantId,
						'a.author_email = ' . $this->db->q($rating->authorEmail),
						'a.state = 1',
					),
			));

			// Packaging rating
			$packageRating = $this->helper->rating->loadResult(array(
					'list.select' => 'a.rating',
					'list.where' => array(
						'a.type = ' . $this->db->q('packaging'),
						'a.seller_uid = ' . (int)$rating->seller_uid,
						'a.product_id = ' . (int)$productId,
						'a.variant_id = ' . (int)$variantId,
						'a.author_email = ' . $this->db->q($rating->authorEmail),
						'a.state = 1',
					),
			));

			// shipment rating
			$shipmentRating = $this->helper->rating->loadResult(array(
					'list.select' => 'a.rating',
					'list.where' => array(
						'a.type = ' . $this->db->q('shipment'),
						'a.seller_uid = ' . (int)$rating->seller_uid,
						'a.product_id = ' . (int)$productId,
						'a.variant_id = ' . (int)$variantId,
						'a.author_email = ' . $this->db->q($rating->authorEmail),
						'a.state = 1',
					),
			));

			$rating->title              = $object->title;
			$rating->comment            = nl2br($object->comment);
			$rating->created            = $object->created;
			$rating->seller_title       = $seller->store_name ?: $seller->title;
			$rating->product_title      = $product->get('title');
			$rating->productUrl         = JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=product&p=' . $product->getCode());
			$rating->productReviewsUrl  = JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=reviews&product_id=' . $productId);
			$rating->sellerReviewsUrl   = JRoute::_(JUri::root() . 'index.php?option=com_sellacious&view=reviews&seller_uid=' . $rating->seller_uid);
			$rating->productRatingHtml  = $this->getRatingStars($object->rating);
			$rating->sellerRatingHtml   = $this->getRatingStars($sellerRating ?: 0);
			$rating->packageRatingHtml  = $this->getRatingStars($packageRating ?: 0);
			$rating->shipmentRatingHtml = $this->getRatingStars($shipmentRating ?: 0);
			$rating->buyerBadge         = ($object->buyer == 1) ? '<span style="border: 2px solid #fff;height: 18px;width: 125px;background: #e9901f;font-size: 10px;letter-spacing: 1px;color: #fff;text-align: center;text-transform: uppercase;font-weight: bold;line-height: 1.75;margin: 0 auto;padding: 5px;">' . JText::_('COM_SELLACIOUS_PRODUCT_CERTIFIED_BUYER') . '</span>' : '';
		}
		catch (Exception $e)
		{
			// Ignore
		}

		return $rating;
	}

	/**
	 * Method to get Rating Stars Html for Review Emails
	 *
	 * @param   int   $value  The value of the rating
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getRatingStars($value = 5)
	{
		$ratingHtml = '<div>';

		if ($value == 0)
		{
			for ($i = 0; $i < 5; $i++)
			{
				$ratingHtml .= '<img style="width:16px;" src="' .  JUri::root() . 'media/sellacious/images/star-empty.png">';
			}
		}
		else
		{
			$filled   = floor($value);
			$unfilled = is_float($value) ? (5 - $filled + 1) : (5 - $filled);

			for ($i = 0; $i < $filled; $i++)
			{
				$ratingHtml .= '<img style="width:16px;" src="' .  JUri::root() . 'media/sellacious/images/star-full.png">';
			}

			if (is_float($value))
			{
				$ratingHtml .= '<img style="width:16px;" src="' .  JUri::root() . 'media/sellacious/images/star-half.png">';
			}

			for ($j = 0; $j < $unfilled; $j++)
			{
				$ratingHtml .= '<img style="width:16px;" src="' .  JUri::root() . 'media/sellacious/images/star-empty.png">';
			}
		}

		$ratingHtml .= '</div>';

		return $ratingHtml;
	}

	/**
	 * Method to handle Prodyct Rating Notification
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since  2.4.0
	 */
	protected function handleProductRatingEmail()
	{
		$context = 'product_rating_notification';

		if (!$this->checkTodayEmail($context))
		{
			// Send to customers
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.self'));

			if ($table->get('state'))
			{
				$params = new Registry($table->get('params'));
				$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
				$days   = array_filter($days, 'is_numeric');

				sort($days);

				if (count($days) > 0)
				{
					$orders = $this->getOrderDetail($days);

					if (!empty($orders))
					{
						foreach ($orders as $key => $order)
						{
							$orderItems                 = new stdClass();
							$orderItems->customer_uid   = $key;
							$orderItems->customer_name  = $order['customer_name'];
							$orderItems->customer_email = $order['customer_email'];

							unset($order['customer_name']);
							unset($order['customer_email']);
							$orderItems->items          = $order;

							$event = new Event('onAfterRoute');
							$event->setArgument('orderItems', $orderItems);

							JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');
							CommunicationHelper::eventNotification($event, ProductRatingNotificationTemplate::class, array('self'));
						}
					}
				}
			}

			// Send to seller
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.seller'));

			if ($table->get('state'))
			{
				$params = new Registry($table->get('params'));
				$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
				$days   = array_filter($days, 'is_numeric');

				sort($days);

				if (count($days) > 0)
				{
					$orders = $this->getOrderDetail($days, 2);

					if (!empty($orders))
					{
						foreach ($orders as $key => $order)
						{
							$orderItems = new stdClass();
							$orderItems->seller_uid = $key;
							$orderItems->items = $order;

							$event = new Event('onAfterRoute');
							$event->setArgument('orderItems', $orderItems);

							JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');
							CommunicationHelper::eventNotification($event, ProductRatingNotificationTemplate::class, array('seller'));
						}
					}
				}
			}

			// Send to admin
			$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
			$table->load(array('context' => $context . '.admin'));

			if ($table->get('state'))
			{
				$params = new Registry($table->get('params'));
				$days   = ArrayHelper::toInteger(preg_split('/[^\d]+/', $params->get('days')));
				$days   = array_filter($days, 'is_numeric');

				sort($days);

				if (count($days) > 0)
				{
					$orders = $this->getOrderDetail($days, 3);

					if (!empty($orders))
					{
						$orderItems = new stdClass();
						$orderItems->items = $orders;

						$event = new Event('onAfterRoute');
						$event->setArgument('orderItems', $orderItems);

						JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');
						CommunicationHelper::eventNotification($event, ProductRatingNotificationTemplate::class, array('admin'));
					}
				}
			}
		}
	}

	/**
	 * @param   array  $days
	 * @param   int    $userType
	 *
	 * @return array|null
	 *
	 * @since 2.4.0
	 */
	protected function getOrderDetail($days, $userType = 1)
	{
		$db     = JFactory::getDbo();
		$query  = $db->getQuery(true);
		$config = ConfigHelper::getInstance('com_sellacious');

		$non_buyer = $config->get('allow_non_buyer_ratings');
		$statuses  = $config->get('allowed_status');
		$statuses  = empty($statuses) ? [11] : $statuses; // set default delivered
		$orders    = array();

		$query->select('i.item_uid, i.product_id, i.seller_uid, o.customer_uid, o.customer_name, o.customer_email')
			->from($db->qn('#__sellacious_order_items', 'i'))
			->where('i.reviewed = 0')
			->join('INNER', $db->qn('#__sellacious_orders', 'o') . ' ON o.id = i.order_id');

		foreach ($days as $day)
		{
			$then  = JFactory::getDate()->modify("-{$day} days");
			$start = $then->format('Y-m-d 00:00:00');
			$end   = $then->format('Y-m-d 23:59:59');

			try
			{
				$sql = clone $query;
				$sql->select($db->q($day) . ' AS days')
						->where(sprintf('o.created BETWEEN %s AND %s', $db->q($start), $db->q($end)));
				$db->setQuery($sql);
				$results = $db->loadObjectList();

				if ($results)
				{
					foreach ($results as $result)
					{
						if (!$non_buyer)
						{
							// Allowed status for review
							if (!empty($statuses) && !$this->helper->rating->getOrderStatuses($result->customer_uid, $result->product_id, $statuses))
							{
								return null;
							}
						}

						if ($userType == 1)
						{
							$orders[$result->customer_uid]['customer_name']  = $result->customer_name;
							$orders[$result->customer_uid]['customer_email'] = $result->customer_email;

							$orders[$result->customer_uid][$result->item_uid]['product_id']     = $result->product_id;
							$orders[$result->customer_uid][$result->item_uid]['seller_uid']     = $result->seller_uid;
							$orders[$result->customer_uid][$result->item_uid]['item_uid']       = $result->item_uid;
						}
						elseif ($userType == 2)
						{
							$orders[$result->seller_uid][$result->item_uid]['product_id'] = $result->product_id;
							$orders[$result->seller_uid][$result->item_uid]['seller_uid'] = $result->seller_uid;
							$orders[$result->seller_uid][$result->item_uid]['item_uid']   = $result->item_uid;

							$orders[$result->seller_uid][$result->item_uid]['customer_details'][$result->customer_uid]  = $result->customer_name . '(' . $result->customer_email . ')';
						}
						elseif ($userType == 3)
						{
							$orders[$result->item_uid]['product_id'] = $result->product_id;
							$orders[$result->item_uid]['seller_uid'] = $result->seller_uid;
							$orders[$result->item_uid]['item_uid'] = $result->item_uid;

							$orders[$result->item_uid]['customer_details'][$result->customer_uid] = $result->customer_name . '(' . $result->customer_email . ')';
						}
					}
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		return $orders;
	}

	/**
	 * Method to check if today's email processed or not.
	 *
	 * @param   string  $context
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	protected function checkTodayEmail($context)
	{
		// If we've already processed today, skip.
		$table = JTable::getInstance('MailQueue', 'SellaciousTable');
		$db    = JFactory::getDbo();
		$now   = JFactory::getDate();
		$query = $db->getQuery(true);

		$query->select('COUNT(1)')->from($db->qn($table->getTableName(), 'a'))
			->where('a.context LIKE ' . $db->q($context . '.%', false))
			->where('a.created > ' . $db->q($now->format('Y-m-d 00:00:00')));

		try
		{
			$cnt = $db->setQuery($query)->loadResult();

			if ($cnt)
			{
				return true;
			}
		}
		catch (Exception $e)
		{
			return true;
		}

		return false;
	}

	/**
	 * Log the messages if logging enabled
	 *
	 * @param   string  $message  The message line to be logged
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function log($message)
	{
		$this->log[] = $message;
	}

	/**
	 * Utility method to act on a user after it has been saved.
	 * This method sends emails for verification when required and when user is created
	 *
	 * @param   array    $user     Holds the new user data.
	 * @param   boolean  $isnew    True if a new user is stored.
	 * @param   boolean  $success  True if user was successfully stored in the database.
	 * @param   string   $msg      Message.
	 *
	 * @return  void
	 *
	 * @since   2.5.1
	 */
	public function onUserAfterSave($user, $isnew, $success, $msg)
	{
		$uParams           = JComponentHelper::getParams('com_users');
		$requireActivation = (int) $uParams->get('useractivation', 2);

		if ($success && !$user['silent'])
		{
			$jUser    = User::getInstance($user['id']);
			$activate = $jUser->getParam('activate', 0);
			$approved = !$requireActivation || ($requireActivation > 0 && !$user['activation'] && !$user['block'] && !$activate);

			if (!$isnew && $user['activation'])
			{
				$event = new Event('onUserAfterSave');
				$event->setArgument('user', JFactory::getUser($user['id']));

				CommunicationHelper::eventNotification($event, UserRegisterNotificationTemplate::class, array('admin'));
			}
			elseif ($approved)
			{
				$event = new Event('onUserAfterSave');
				$event->setArgument('user', JFactory::getUser($user['id']));

				CommunicationHelper::eventNotification($event, UserVerifiedNotificationTemplate::class, array('admin', 'self'));
			}
		}
	}
}
