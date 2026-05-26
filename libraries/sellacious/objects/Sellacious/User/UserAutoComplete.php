<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Rajesh Lohar <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.

namespace Sellacious\User;

defined('_JEXEC') or die;

use JFactory;
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use stdClass;
use Sellacious\User\UserRole\AbstractUserRole;
use Sellacious\User\UserRole\UserRoleFactory;

/**
 * UserAutoComplete class, provides methods fetching users for autocomplete field
 *
 * @since  2.4.0
 */
class UserAutoComplete
{
	/**
	 * Key to search in result set
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $key;

	/**
	 * @var  integer  The offset for the result set
	 *
	 * @since  2.4.0
	 */
	protected $offset;

	/**
	 * @var  integer  The Limit for the result set
	 *
	 * @since  2.4.0
	 */
	protected $limit;

	/**
	 * @var  integer[]  Preselected User ids for autocomplete field
	 *
	 * @since   2.4.0
	 */
	protected $ids;

	/**
	 * @var  integer[]  Default options to show in autocomplete field
	 *
	 * @since  2.4.0
	 */
	protected $defaultOptions;

	/**
	 * @var  AbstractUserRole[]  UserAutoComplete Class object which contains user information
	 *
	 * @since  2.4.0
	 */
	protected $userRoles;

	/**
	 * Additional parameters to filter out users
	 *
	 * @var   Registry
	 *
	 * @since   2.4.0
	 */
	protected $params;

	/**
	 * Initiate properties
	 *
	 * @since  2.4.0
	 */
	public function __construct()
	{
		$this->params = new Registry;
	}

	/**
	 * Method to set key for searching
	 *
	 * @param   string  $key  Key to search users
	 *
	 * @return  UserAutoComplete  This object to support chaining
	 *
	 * @since   2.4.0
	 */
	public function setKey($key)
	{
		$this->key = $key;

		return $this;
	}

	/**
	 * Method to set offset for result items
	 *
	 * @param   integer  $offset  Query offset
	 *
	 * @return  UserAutoComplete  This object to support chaining.
	 *
	 * @since   2.4.0
	 */
	public function setOffset($offset)
	{
		$this->offset = $offset;

		return $this;
	}

	/**
	 * Method to set limit for result items
	 *
	 * @param   integer  $limit  Query limit
	 *
	 * @return  UserAutoComplete  This object to support chaining
	 *
	 * @since   2.4.0
	 */
	public function setLimit($limit)
	{
		$this->limit = $limit;

		return $this;
	}

	/**
	 * Method to set preselected user Ids.
	 *
	 * @param   integer[]  $ids Preselected user Ids
	 *
	 * @return  UserAutoComplete  This object to support chaining
	 *
	 * @since   2.4.0
	 */
	public function setIds($ids)
	{
		$this->ids = $ids;

		return $this;
	}

	/**
	 * Method to set Default users to show in autocomplete field
	 *
	 * @param   integer[]  $defaultOptions Default User ids
	 *
	 * @return  UserAutoComplete  This object to support chaining
	 *
	 * @since   2.4.0
	 */
	public function setDefaultOptions($defaultOptions)
	{
		$this->defaultOptions = $defaultOptions;

		return $this;
	}

	/**
	 * Set Additional parameters
	 *
	 * @param   array  $data  Parameters to set
	 *
	 * @return  self
	 *
	 * @since   2.4.0
	 */
	public function setParams($data)
	{
		if (!is_array($data))
		{
			return $this;
		}

		$this->params = new Registry($data);

		return $this;
	}

	/**
	 * Set Additional parameter
	 *
	 * @param   string  $key    Parameter to set
	 * @param   mixed   $value  Value of the parameter
	 *
	 * @return  self
	 *
	 * @since   2.4.0
	 */
	public function setParam($key, $value = null)
	{
		$this->params->set($key, $value);

		return $this;
	}

	/**
	 * Method to add UserRole object in array
	 *
	 * @param   string  $userRole Type of user role
	 *
	 * @return  UserAutoComplete This object to support chaining
	 *
	 * @since   2.4.0
	 */
	public function addUserRole($userRole)
	{
		$class = UserRoleFactory::get($userRole);

		$this->userRoles[] = $class;

		return $this;
	}

	/**
	 * Fetch suggestion list of users for autocomplete field using Ajax query
	 *
	 * @return  stdClass[] An array of users
	 *
	 * @since   2.4.0
	 */
	public function suggest()
	{
		if (empty($this->userRoles))
		{
			return array();
		}

		$query = null;
		$db    = JFactory::getDbo();

		foreach ($this->userRoles as $userRole)
		{
			if (!$userRole::TABLE_NAME)
			{
				continue;
			}

			$subQuery = $db->getQuery(true);
			$subQuery->select('u.id, u.name as title')
				->from($db->qn($userRole::TABLE_NAME, 'a'))
				->join('inner', $db->qn('#__users', 'u') . ' ON a.user_id = u.id')
				->where('a.state = 1')
				->where('u.block = 0');

			if (strlen($this->key))
			{
				$match = $db->q('%' . $db->escape($this->key) . '%', false);
				$subQuery->where('u.name LIKE ' . $match);
			}

			if ($this->ids)
			{
				$subQuery->where('user_id IN (' . implode(',', $this->ids) . ')');
			}

			if (!$query)
			{
				$query = $subQuery;
				continue;
			}

			$query->union($subQuery);
		}

		if ($this->limit)
		{
			$query->setLimit($this->limit, $this->offset);
		}

		$db->setQuery($query);

		$users = $db->loadObjectList();

		if ($this->getParam('skip_superusers', false))
		{
			$filtered = array();

			foreach ($users as $user)
			{
				$isSuperAdmin = AccessHelper::allow('app.admin', null, $user->id);

				if (!$isSuperAdmin)
				{
					$filtered[] = $user;
				}
			}

			$users = $filtered;
		}

		if ($this->defaultOptions)
		{
			foreach ($this->defaultOptions as $defaultOption)
			{
				$defaultOption = (object) $defaultOption;

				if ((!$this->ids || in_array($defaultOption->value, $this->ids)))
				{
					$user           = new stdClass;
					$user->id       = isset($defaultOption->value) ? $defaultOption->value : '';
					$user->disabled = isset($defaultOption->disabled) ? $defaultOption->disabled : '';
					$user->title    = $defaultOption->text;
					$user->class    = isset($defaultOption->class) ? $defaultOption->class : '';

					array_unshift($users, $user);
				}
			}
		}

		return $users;
	}

	/**
	 * Retrieve additional parameter to filter out users
	 *
	 * @param   string  $key      Parameter to retrieve
	 * @param   mixed   $default  Default value of the parameter
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	protected function getParam($key, $default = null)
	{
		return $this->params->get($key, $default);
	}
}
