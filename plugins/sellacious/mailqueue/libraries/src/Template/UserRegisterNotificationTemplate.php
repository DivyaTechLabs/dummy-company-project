<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sebabrata Kundu <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// No access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JHtml;
use JLog;
use Joomla\Event\AbstractEvent;
use JRoute;
use JText;
use JUri;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

class UserRegisterNotificationTemplate extends AbstractNotificationTemplate
{
	/**
	 * User object
	 *
	 * @var    \JUser
	 *
	 * @since  2.4.0
	 */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->user = $event->getArgument('user');
	}

	/**
	 * Get a list of recipients of given type based on the event,
	 * For guest users we can only promise of having email and/or phone
	 *
	 * @param   string  $type  The recipient type
	 *
	 * @return  array  An array containing user id for registered users / an object [name, email, phone] for guests
	 *
	 * @since   2.4.0
	 */
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'self' && $this->user)
		{
			return array($this->user->id);
		}

		return array();
	}

	/**
	 * Load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$obj = null;

		try
		{
			if ($this->user)
			{
				$helper = SellaciousHelper::getInstance();
				$user   = JFactory::getUser($this->user->id);
				$client = $helper->client->getItem(['user_id' => $this->user->id]);

				if ($user->get('activation'))
				{
					// As joomla router is causing issue on cli for generating sef urls
					$link = \JUri::root() . ('index.php?option=com_users&task=registration.activate&token=' . $user->get('activation'));
				}
				else
				{
					$link = JRoute::link('site', 'index.php?option=com_users&view=login', true, JRoute::TLS_IGNORE, true);
				}

				$values = array(
					'activation_link'   => $link,
					'full_name'         => $user->get('name'),
					'email_address'     => $user->get('email'),
					'phone_number'      => $this->user->profile['mobile'],
					'username'          => $user->get('username'),
					'password'          => $this->user->password_clear,
					'account_number'    => $client->account_number,
					'registration_date' => JHtml::_('date', $user->get('registerDate'), 'F d, Y h:i A T'),
				);

				$obj = (object) $values;
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'user_registration';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new TemplateVariable('registration_date', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_REGISTRATION_DATE'), ''));
		$this->addVariable(new TemplateVariable('full_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_FULL_NAME'), ''));
		$this->addVariable(new TemplateVariable('username', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_USERNAME'), ''));
		$this->addVariable(new TemplateVariable('password', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_PASSWORD'), ''));
		$this->addVariable(new TemplateVariable('email_address', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('phone_number', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_PHONE'), ''));
		$this->addVariable(new TemplateVariable('activation_link', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_ACTIVATION_LINK'), ''));
		$this->addVariable(new TemplateVariable('account_number', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_REGISTER_SHORTCODE_ACCOUNT_NUMBER'), ''));
	}
}
