<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @ref         plugins/system/rsfirewall/rsfirewall.php
 */

namespace Distyman\RSFirewall\Blocking;

// No direct access
defined('_JEXEC') or die;

use Distyman\RSFirewall\Helper\RSFHelper;
use Distyman\RSFirewall\Traits\ConfigTrait;
use Distyman\RSFirewall\Traits\LoggerTrait;
use Exception;
use Joomla\CMS\Factory;
use JText;
use RSFirewallSnapshot;
use RSFirewallUsersHelper;
use Sellacious\User\UserHelper;

/**
 * Class for disabling creation of new Super admin users on Sellacious backend
 *
 * @since   2.4.0
 */
class Lockdown
{
	use ConfigTrait, LoggerTrait;

	/**
	 * Protect certain users from any update
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function monitorUsers()
	{
		$obj = new self;
		$app = Factory::getApplication();

		if (!$app->isClient('sellacious') || !RSFHelper::isEnabled())
		{
			return;
		}

		$monitorUsers = (array) $obj->getRSFConfigValue('monitor_users', []);

		if (!$monitorUsers)
		{
			return;
		}

		$input = $app->input;

		if ($obj->isUserEdit() && in_array($input->getInt('id'), $monitorUsers))
		{
			$app->enqueueMessage(JText::_('COM_RSFIREWALL_THIS_USER_CANNOT_BE_EDITED_BECAUSE_IT_IS_PROTECTED'), 'warning');
		}

		// Create snapshot of selected users, if any changes happen to those users, it will be reverted
		// This will be performed on each page load on Sellacious backend
		require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/snapshot.php';

		$snapshots = RSFirewallSnapshot::get('protect');

		foreach ($monitorUsers as $userId)
		{
			// This user isn't selected
			if (!isset($snapshots[$userId]))
			{
				continue;
			}

			// Assign the snapshot
			$snapshot = $snapshots[$userId];

			// Get the user from the database - this way we avoid the JUser error showing up if the user doesn't exist
			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->select('*')
				->from($db->qn('#__users'))
				->where($db->qn('id') . ' = ' . $db->q($userId));

			$user = $db->setQuery($query)->loadObject();

			/*
			 If the user exists and the snapshot information doesn't match
			 OR if the user doesn't exist
			 replace with the snapshot information
			*/
			if (empty($user) || ($modified = RSFirewallSnapshot::modified($user, $snapshot)))
			{
				RSFirewallSnapshot::replace($snapshot, !empty($user));

				if (empty($user))
				{
					$debug = JText::sprintf('COM_RSFIREWALL_MISSING_USER', $snapshot->username);
				}
				else
				{
					$str   = 'COM_RSFIREWALL_MODIFIED_DATA';
					$debug = JText::sprintf($str, $snapshot->username, $modified['key'], $modified['snapshot'], $modified['value']);
				}

				$obj->getLogger()->add('critical', 'PROTECTED_USER_CHANGE_ATTEMPT', $debug)->save();
			}
		}
	}

	/**
	 * Disabling creation of Super admins
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function disableUserCreation()
	{
		$obj = new self;
		$app = Factory::getApplication();

		if (!$app->isClient('sellacious') || !RSFHelper::isEnabled() || !$obj->getRSFConfigValue('disable_new_admin_users'))
		{
			return;
		}

		require_once JPATH_ADMINISTRATOR . '/components/com_rsfirewall/helpers/users.php';

		if ($obj->isUserEdit())
		{
			$msg = JText::sprintf('COM_RSFIREWALL_DISABLE_CREATION_OF_NEW_ADMINS_WARNING', JText::_('COM_RSFIREWALL_DISABLE_CREATION_OF_NEW_ADMINS'));
			$app->enqueueMessage($msg, 'warning');
		}

		// This will be performed on each page load on Sellacious backend
		$superUsers    = UserHelper::getSuperUsers();
		$users         = RSFirewallUsersHelper::getAdminUsers();
		$lockdownUsers = [];

		foreach ($users as $user)
		{
			$lockdownUsers[] = $user->id;
		}

		// These are the only users that should be in the database
		if ($lockdownUsers)
		{
			// We must have some users or else we'll end up leaving no admins
			if ($diffUsers = array_diff($superUsers, $lockdownUsers))
			{
				$db    = Factory::getDbo();
				$query = $db->getQuery(true);

				$query->select('username')
					->from('#__users')
					->where($db->qn('id') . ' IN (' . implode(',', $diffUsers) . ')');

				$db->setQuery($query);

				$usernames = $db->loadColumn();

				$obj->getLogger()->add('critical', 'NEW_ADMINS_CREATED', implode(',', $usernames))->save();

				// Delete any other super admins except Lockdown users
				$query->clear()
					->delete('#__users')
					->where($db->qn('id') . ' IN (' . implode(',', $diffUsers) . ')');

				$db->setQuery($query)->execute();
			}
		}
	}

	/**
	 * Check if the current view is Sellacious user create/edit form
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function isUserEdit()
	{
		static $flag = null;

		if (!isset($flag))
		{
			$app    = Factory::getApplication();
			$input  = $app->input;
			$option = $input->get('option');
			$task   = $input->get('task');
			$view   = $input->get('view');
			$layout = $input->get('layout');

			$ignoreTasks = ['user.cancel', 'user.save'];

			$flag = $option == 'com_sellacious' && $view == 'user' && $layout == 'edit' && !in_array($task, $ignoreTasks);
		}

		return $flag;
	}
}
