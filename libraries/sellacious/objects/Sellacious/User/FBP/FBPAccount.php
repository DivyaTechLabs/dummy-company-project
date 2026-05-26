<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\User\FBP;

// No direct access
defined('_JEXEC') or die;

use Exception;
use Joomla\CMS\Factory;
use SellaciousHelper;

/**
 * Get User Account Detail using account request record
 *
 * @since   2.4.4
 */
class FBPAccount extends FBPAccountRequest
{
	/**
	 * @param   int  $userId     ID of the user
	 * @param   int  $requestId  ID of the user account request
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function __construct($userId = null, $requestId = null)
	{
		parent::__construct($requestId);

		if ($userId)
		{
			$this->loadByUserId($userId);
		}
	}

	/**
	 * Load user account details by email
	 *
	 * @param   string  $email  Email address of the user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function loadByEmail($email)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_account_requests', 'a'))
			->join('inner', $db->qn('#__users', 'u') . ' ON u.id = a.user_id')
			->join('inner', $db->qn('#__sellacious_clients', 'c') . ' ON c.user_id = a.user_id')
			->where('a.email = ' . $db->q($email))
			->where('(c.account_number IS NOT NULL OR c.account_number != ' . $db->q('') . ')');

		$db->setQuery($query);

		$record = $db->setQuery($query)->loadAssoc();

		if ($record)
		{
			foreach ($record as $key => $value)
			{
				$this->__set($key, $value);
			}
		}
		else
		{
			// Find user by email and load default values
			$query = $db->getQuery(true)
				->select('u.id')
				->from($db->qn('#__users', 'u'))
				->where('u.email = ' . $db->q($email));

			$userId = $db->setQuery($query)->loadResult();

			if ($userId > 0)
			{
				$this->setDefault($userId);
			}
		}
	}

	/**
	 * Load user account details by their account number
	 *
	 * @param   string  $accNum  Account number of the user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function loadByAccountNumber($accNum)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_account_requests', 'a'))
			->join('inner', $db->qn('#__users', 'u') . ' ON u.id = a.user_id')
			->join('inner', $db->qn('#__sellacious_clients', 'c') . ' ON c.user_id = a.user_id')
			->where('c.account_number = ' . $db->q($accNum))
			->where('(c.account_number IS NOT NULL OR c.account_number != ' . $db->q('') . ')');

		$db->setQuery($query);

		$record = $db->setQuery($query)->loadAssoc();

		if ($record)
		{
			foreach ($record as $key => $value)
			{
				$this->__set($key, $value);
			}
		}
	}

	/**
	 * Load user account details
	 *
	 * @param   integer  $userId  ID of the user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function loadByUserId($userId)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_account_requests', 'a'))
			->join('inner', $db->qn('#__users', 'u') . ' ON u.id = a.user_id')
			->join('inner', $db->qn('#__sellacious_clients', 'c') . ' ON c.user_id = a.user_id')
			->where('a.user_id = ' . (int) $userId)
			->where('(c.account_number IS NOT NULL OR c.account_number != ' . $db->q('') . ')');

		$db->setQuery($query);

		$record = $db->setQuery($query)->loadAssoc();

		if ($record)
		{
			foreach ($record as $key => $value)
			{
				$this->__set($key, $value);
			}
		}
		else
		{
			$this->setDefault($userId);
		}
	}

	/**
	 * Load and set user detail which is available by default
	 *
	 * @param   int  $userId  User id
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function setDefault($userId)
	{
		if (!$userId)
		{
			return;
		}

		$helper    = SellaciousHelper::getInstance();
		$user      = Factory::getUser($userId);
		$profile   = $helper->profile->getItem(array('user_id' => $userId));
		$client    = $helper->client->getItem(array('user_id' => $userId));
		$addresses = $helper->user->getAddresses($userId);
		$address   = !empty($addresses) ? $addresses[0]->address : '';

		$this->__set('user_id', $user->id);
		$this->__set('name', $user->name);
		$this->__set('email', $user->email);
		$this->__set('phone', $profile->mobile);
		$this->__set('company', $client->business_name);
		$this->__set('address', $address);
	}
}
