<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

namespace Sellacious\Template;

// No access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JHtml;
use JLog;
use Joomla\Event\AbstractEvent;
use Joomla\Utilities\ArrayHelper;
use JRoute;
use JText;
use JUri;
use Sellacious\User\UserHelper;
use SellaciousHelper;
use stdClass;

class UserActivationPendingNotificationTemplate extends AbstractNotificationTemplate
{
	/**
	 * User object
	 *
	 * @var    \JUser
	 *
	 * @since  2.5.2
	 */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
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
	 * @since   2.5.2
	 */
	public function getRecipients($type)
	{
		if ($type == 'admin')
		{
			return UserHelper::getSuperUsers();
		}

		if ($type == 'self' && $this->user)
		{
			return [$this->user->id];
		}

		return [];
	}

	/**
	 * Load the list data
	 *
	 * @return  stdClass
	 *
	 * @since   2.5.2
	 */
	protected function loadObject()
	{
		$obj = null;

		try
		{
			if ($this->user)
			{
				$values = $this->getReplacement($this->user);
			}
			else
			{
				$values = [];
				$users  = $this->getInactiveUsers();

				$values['grid_begin'] = $this->getUsersGrid($users);
				$values['grid_end']   = '';
			}

			$obj = (object) $values;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $obj;
	}

	/**
	 * Get replacements of shortcodes based on user's values
	 *
	 * @param   \JUser  $user
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.2
	 */
	protected function getReplacement($user): array
	{
		$base = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$link = JRoute::_('index.php?option=com_users&task=registration.activate&token=' . $user->activation);

		$helper = SellaciousHelper::getInstance();
		$client = $helper->client->getItem(['user_id' => $user->id]);

		return [
			'activation_link'   => $base . $link,
			'full_name'         => $user->name,
			'email_address'     => $user->email,
			'account_number'    => $client->account_number,
			'registration_date' => JHtml::_('date', $user->registerDate, 'F d, Y h:i A T'),
			'days_passed'       => $user->days,
		];
	}

	/**
	 * Get a list of users that have not yet activated their account
	 *
	 * @return  array
	 *
	 * @since   2.5.2
	 */
	protected function getInactiveUsers()
	{
		$users = array();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.name, a.username, a.email, a.block, a.registerDate, a.activation')
			->from($db->qn('#__users', 'a'))
			->where('a.block = 1')
			->where('a.activation != ' . $db->q(''));

		$days = ArrayHelper::toInteger(preg_split('/[^\d]+/', $this->params->get('days')));
		$days = array_filter($days);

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
	 * Method to get items grid
	 *
	 * @param   array  $users  The users list
	 *
	 * @return  array
	 *
	 * @throws   Exception
	 *
	 * @since   2.5.2
	 */
	protected function getUsersGrid($users)
	{
		$replacements = [];

		foreach ($users as $user)
		{
			$helper      = SellaciousHelper::getInstance();
			$replacement = $this->getReplacement($user);

			$dispatcher = $helper->core->loadPlugins();
			$dispatcher->trigger('onLoadTemplateValues', array($this, 'com_sellacious.users_activation_pending', $user, &$replacement));

			$replacements[] = $replacement;
		}

		return $replacements;
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.5.2
	 */
	public function getName()
	{
		return 'user_activation';
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.5.2
	 */
	protected function loadVariables()
	{
		parent::loadVariables();

		$this->addVariable(new ItemsGridVariable('grid_begin', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_GRID_BEGIN'), ''));
		$this->addVariable(new TemplateVariable('activation_link', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_ACTIVATION_LINK'), ''));
		$this->addVariable(new TemplateVariable('full_name', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_FULL_NAME'), ''));
		$this->addVariable(new TemplateVariable('email_address', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_EMAIL'), ''));
		$this->addVariable(new TemplateVariable('account_number', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_ACCOUNT_NUMBER'), ''));
		$this->addVariable(new TemplateVariable('registration_date', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_REGISTRATION_DATE'), ''));
		$this->addVariable(new TemplateVariable('days_passed', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_DAYS_PASSED'), ''));
		$this->addVariable(new TemplateVariable('grid_end', JText::_('PLG_SELLACIOUS_MAILQUEUE_USER_ACTIVATION_SHORTCODE_GRID_END'), ''));
	}
}
