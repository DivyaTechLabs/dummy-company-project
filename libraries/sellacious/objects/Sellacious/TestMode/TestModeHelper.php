<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\TestMode;

// No direct access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;

class TestModeHelper
{
	/**
	 * Whether a user is in TEST mode or not
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public static function isActive()
	{
		$app = JFactory::getApplication();

		return (bool) $app->getUserState('sellacious.test_mode', 0);
	}

	/**
	 * Method to check whether a user is allowed to use TEST mode
	 *
	 * @param   int  $userId
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function isAllowed($userId = null)
	{
		$userId = !$userId ? JFactory::getUser()->id : $userId;

		// Guest mode and Test mode are not compatible as of now
		if (!$userId)
		{
			return false;
		}

		if (AccessHelper::allow('app.test_mode.usage'))
		{
			return true;
		}

		$helper  = SellaciousHelper::getInstance();
		$profile = $helper->profile->getItem(array('user_id' => $userId));
		$params  = new Registry($profile->params);

		return (bool) $params->get('allow_test_mode', false);
	}

	/**
	 * Set user in TEST or LIVE mode
	 *
	 * @param   bool  $flag  Whether to set user in TEST mode
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function set($flag = false)
	{
		// Check if TEST mode usage is allowed first
		if (static::isAllowed())
		{
			JFactory::getApplication()->setUserState('sellacious.test_mode', $flag);
		}
	}

	/**
	 * Get a list of Test mode recipients of given type
	 *
	 * @param   int     $userId  Id of the user for whom test mode is allowed
	 * @param   string  $type    The recipient type
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getRecipients($userId, $type)
	{
		if ($type == 'admin')
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			return $config->getArray('test_mode_admins');
		}

		if (($type == 'seller' || $type == 'self') && $userId && static::isAllowed($userId))
		{
			$helper  = SellaciousHelper::getInstance();
			$profile = $helper->profile->getItem(array('user_id' => $userId));
			$params  = new Registry($profile->params);

			if ($type == 'seller')
			{
				return (array) $params->get('test_mode_sellers');
			}
			else
			{
				return (array) $params->get('test_mode_clients');
			}
		}

		return array();
	}
}
