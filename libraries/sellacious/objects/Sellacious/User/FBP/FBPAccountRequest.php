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
use SellaciousTable;
use stdClass;

/**
 * Get Account Request Record from its table
 *
 * @since   2.4.4
 */
class FBPAccountRequest
{
	/**
	 * @var  integer
	 *
	 * @since   2.4.4
	 */
	protected $id = 0;

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $name = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $email = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $phone = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $company = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $address = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $city = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $state = '';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $zip = '';

	/**
	 * @var  integer
	 *
	 * @since   2.4.4
	 */
	protected $userId = 0;

	/**
	 * @param   integer  $id  ID of the request
	 *
	 * @since   2.4.4
	 */
	public function __construct($id = null)
	{
		if ($id)
		{
			$this->load($id);
		}
	}

	/**
	 * Method to bind a record to the object
	 *
	 * @param   array  $record  Record to bind
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function bind($record)
	{
		if ($record)
		{
			foreach ($record as $key => $value)
			{
				$this->__set($key, $value);
			}
		}
	}

	/**
	 * Insert an account request record to the table
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	public function store()
	{
		try
		{
			$helper = SellaciousHelper::getInstance();
		}
		catch (Exception $e)
		{
			return false;
		}

		$db     = Factory::getDbo();
		$record = new stdClass;

		$record->name            = $this->name;
		$record->email           = $this->email;
		$record->phone           = $this->phone;
		$record->company_name    = $this->company;
		$record->address         = $this->address;
		$record->city            = $this->city;
		$record->state_loc       = $this->state;
		$record->zip             = $this->zip;
		$record->submission_date = Factory::getDate()->toSql();

		if (!$db->insertObject('#__sellacious_account_requests', $record, 'id'))
		{
			return false;
		}

		$this->id = $db->insertid();

		// Trigger requires table object
		$table = SellaciousTable::getInstance('AccountRequest');
		$table->load($this->id);

		// Trigger after save event
		$dispatcher = $helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', ['com_sellacious.accountrequest', $table, true]);

		return true;
	}

	/**
	 * Load account request from its table
	 *
	 * @param   integer  $id  ID of the request
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected function load($id)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('a.*')
			->from($db->qn('#__sellacious_accountrequests', 'a'))
			->where('a.id = ' . (int) $id);

		$record = $db->setQuery($query)->loadAssoc();

		$this->bind($record);
	}

	/**
	 * Magic method to read properties
	 *
	 * @param   string  $name  Property name
	 *
	 * @return  mixed
	 *
	 * @since   2.4.4
	 */
	public function __get($name)
	{
		return isset($this->$name) ? $this->$name : null;
	}

	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'id':
			case 'userId':
				$this->$name = (int) $value;
				break;
			case 'name':
			case 'email':
			case 'phone':
			case 'address':
			case 'city':
			case 'company':
			case 'state':
			case 'zip':
				$this->$name = (string) $value;
				break;
			case 'company_name':
				$this->company = (string) $value;
				break;
			case 'state_loc':
				$this->state = (string) $value;
				break;
			case 'user_id':
				$this->userId = (int) $value;
				break;
			default:
				// Do not set
				break;
		}
	}
}
