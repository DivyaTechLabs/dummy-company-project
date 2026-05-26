<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Language\LanguageText;
use Sellacious\User\UserHelper;

/**
 * Sellacious user helper.
 *
 * @since   1.0.0
 */
class SellaciousHelperUser extends SellaciousHelperBase
{
	/**
	 * Proxy method to create/update sellacious profile for a given joomla user
	 *
	 * @param   array  $data     Profile data to add
	 * @param   int    $user_id  User Id
	 *
	 * @return  bool
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function saveProfile($data, $user_id)
	{
		$profile = $this->helper->profile->getItem(array('user_id' => $user_id));

		$data['user_id'] = $user_id;

		$record = array_merge((array) $profile, $data);

		$table = $this->getTable('Profile');
		$table->load(array('user_id' => $user_id));

		$record['params'] = isset($data['params']) ? $data['params'] : array();

		$table->bind($record);
		$table->check();
		$table->store();

		return true;
	}

	/**
	 * Method to load all linked accounts like manufacturer, seller, staff etc for a given user
	 *
	 * @param   int   $user_id  User id of the Joomla user for whom profile data to load
	 * @param   bool  $active   Whether to return only active accounts
	 *
	 * @return  stdClass[]  List of account and their attributes
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getLinkedAccounts($user_id, $active = false)
	{
		$accounts = array(
			'manufacturer' => $this->getAccount($user_id, 'manufacturer', $active),
			'client'       => $this->getAccount($user_id, 'client', $active),
			'seller'       => $this->getAccount($user_id, 'seller', $active),
			'staff'        => $this->getAccount($user_id, 'staff', $active),
		);

		return $accounts;
	}

	/**
	 * Get the single account for the given user of the given type (like - manufacturer, client, seller, staff)
	 *
	 * @param   int     $user_id  User Id
	 * @param   string  $type     Literals 'manufacturer', 'client', 'seller' or 'staff'
	 * @param   bool    $active   Whether to return only active accounts
	 *
	 * @return  stdClass
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function getAccount($user_id, $type, $active = false)
	{
		$roles = UserHelper::getRoles();

		if (!array_key_exists($type, $roles))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PROFILE_UNSUPPORTED_ACCOUNT_TYPE', $type));
		}

		$keys = $active ? array('user_id' => $user_id, 'state' => 1) : array('user_id' => $user_id);
		$item = $this->helper->$type->getItem($keys);

		if (isset($item->params) && is_string($item->params))
		{
			$item->params = json_decode($item->params);
		}

		return $item;
	}

	/**
	 * Method to add/update given multiple linked accounts like manufacturer, seller, staff etc for a user
	 *
	 * @param   array  $array    Properties array for the accounts to link
	 * @param   int    $user_id  User id of the concerned user
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function addLinkedAccounts($array, $user_id)
	{
		foreach ($array as $type => $account)
		{
			if (empty($account) || empty($account['category_id']))
			{
				continue;
			}

			$account['user_id'] = $user_id;

			$this->addAccount($account, $type);
		}
	}

	/**
	 * Method to add a single account of given type (like - manufacturer, client, seller, staff) for the given user.
	 *
	 * @param   array   $data  Properties for the accounts
	 * @param   string  $type  Type of the target account
	 *
	 * @return  int  The record id for the user type specific table
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 *
	 * @deprecated  However no alternates are yet available. Todo: Split into respective helpers
	 */
	public function addAccount($data, $type)
	{
		$roles = UserHelper::getRoles();

		if (!array_key_exists($type, $roles))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PROFILE_UNSUPPORTED_ACCOUNT_TYPE', $type));
		}

		$user_id = $data['user_id'];

		$user  = JFactory::getUser($user_id);
		$table = $this->getTable($type);

		$keys = array('user_id' => $user_id);
		$table->load($keys);

		if (empty($data['title']) && property_exists($table, 'title'))
		{
			$data['title'] = $user->name;
		}

		if (empty($data['code']) && property_exists($table, 'code'))
		{
			$data['code'] = strtoupper($user->username);
		}

		if (!isset($data['state']))
		{
			$data['state'] = 1;
		}

		// Remove id so that no new row is forced
		unset($data['id']);

		foreach ($data as $k => $v)
		{
			if ($k == 'params')
			{
				$params = new Registry($v);
				$v      = $params->toString();
			}

			// If republishing a row, don't overwrite with blank value. Only write non-blank values.
			if ($table->get('state') || strlen($v) != 0)
			{
				$table->set($k, $v);
			}
		}

		// If table has params column and its not present in form data, then save params as empty
		if ($table->hasField('params') && !isset($data['params']))
		{
			$table->set('params', '{}');
		}

		$table->check();

		$table->store();

		return $table->get('id');
	}

	/**
	 * Remove a linked account from the user profile
	 *
	 * @param   int     $user_id  User id for the target user
	 * @param   string  $type     Type of account to unlink
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function removeAccount($user_id, $type)
	{
		if (!in_array($type, array('manufacturer', 'client', 'seller', 'staff')))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PROFILE_UNSUPPORTED_ACCOUNT_TYPE', $type));
		}

		$table = $this->getTable($type);

		// Deleting is not appropriate, so we just unpublish
		if ($table->load(array('user_id' => $user_id)) && $table->get('state'))
		{
			$table->set('state', 0);
			$table->set('category_id', 0);

			if (!$table->store())
			{
				JLog::add($table->getError());
			}
		}
	}

	/**
	 * Get a list of all stored addresses for the given user id. We fetch full address fields always, if you don't display then layout will autohide
	 * empty fields.
	 *
	 * @param   int   $user_id  User id to query for
	 * @param   null  $state    Whether to return filtered by published state (int), or all irrespective (null)
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.0.0
	 */
	public function getAddresses($user_id, $state = null)
	{
		$filter = array(
			'list.select' => 'a.*',
			'list.from'   => '#__sellacious_addresses',
			'list.where'  => 'user_id = ' . (int) $user_id,
		);

		if (isset($state))
		{
			$filter['state'] = $state;
		}

		return $this->loadObjectList($filter);
	}

	/**
	 * Get a stored address for the given user id preferably the primary address otherwise the first address
	 *
	 * @param   int  $user_id  User id to query for
	 *
	 * @return  stdClass
	 *
	 * @since   1.4.2
	 */
	public function getPrimaryAddress($user_id)
	{
		$filter = array(
			'list.from'   => '#__sellacious_addresses',
			'user_id'     => (int) $user_id,
			'is_primary'  => 1,
		);

		$item = $this->loadObject($filter);

		if (!$item)
		{
			unset($filter['is_primary']);

			$filter['list.order'] = 'a.id';

			$item = $this->loadObject($filter);
		}

		return $item;
	}

	/**
	 * Get a list of all stored addresses for the given user id. We fetch full address fields always, if you don't display then layout will autohide
	 * empty fields.
	 *
	 * @param   int  $address_id  Address id to query for
	 *
	 * @return  stdClass
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getAddressById($address_id)
	{
		$filter = array(
			'list.select' => 'a.*',
			'list.from'   => '#__sellacious_addresses',
			'id'          => (int) $address_id,
		);

		return $this->loadObject($filter);
	}

	/**
	 * Get a list of email addresses of the team working under a user
	 *
	 * @param   int     $userId  Id of the user in question
	 * @param   string  $type    Type of user
	 *
	 * @return  array  An array containing objects [name, email]
	 *
	 * @since   2.4.0
	 */
	public function getMailRecipients($userId, $type = 'client')
	{
		// Only client team available for now, other types might be added later
		if ($type == 'client')
		{
			return $this->helper->client->getMailRecipients($userId);
		}

		return array();
	}

	/**
	 * Fetch valid user ids from users array
	 *
	 * @param   string[]|int[]|stdClass[]  $users  Array of user ids / emails / phone numbers / objects
	 *
	 * @return  int[]  Array of valid user ids
	 *
	 * @since   2.4.0
	 */
	public function filterValidUsers($users)
	{
		if (empty($users))
		{
			return array();
		}

		$users   = (array) $users;
		$strings = array_filter($users, 'is_string');
		$nums    = array_filter($users, 'is_numeric');
		$objects = array_filter($users, 'is_object');

		// Collect emails / phones from objects
		foreach ($objects as $object)
		{
			if (isset($object->email))
			{
				$strings[] = $object->email;
			}

			if (isset($object->phone))
			{
				if (is_numeric($object->phone))
				{
					$nums[] = $object->phone;
				}
				elseif (is_string($object->phone))
				{
					$strings[] = $object->phone;
				}
			}
		}

		if (empty($strings) && empty($nums))
		{
			return array();
		}

		$where = array();

		// Mobile could be 9XXXXXXXXX or +919XXXXXXXXX, so need to check in both numeric and strings
		if ($strings)
		{
			$where[] = 'u.email IN (' . implode(',', $this->db->q($strings)) . ')';
			$where[] = 'p.mobile IN (' . implode(',', $this->db->q($strings)) . ')';
		}

		if ($nums)
		{
			$where[] = 'u.id IN (' . implode(',', $this->db->q($nums)) . ')';
			$where[] = 'p.mobile IN (' . implode(',', $this->db->q($nums)) . ')';
		}

		try
		{
			$query = $this->db->getQuery(true)
				->select('DISTINCT u.id')
				->from($this->db->qn('#__users', 'u'))
				->join('left', $this->db->qn('#__sellacious_profiles', 'p') . ' ON p.user_id = u.id');

			$query->where('(' . implode(' OR  ', $where) . ')');

			return $this->db->setQuery($query)->loadColumn();
		}
		catch (RuntimeException $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return array();
		}
	}

	/**
	 * Save a given address record into the database
	 *
	 * @param   array  $data     Record id of item to remove
	 * @param   int    $user_id  NULL = Current user, any other 'int' value = said user id
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function saveAddress($data, $user_id = null)
	{
		$data  = (object) $data;
		$table = $this->getTable('Address');

		// Prevent Injection
		foreach ($data as $key => &$item)
		{
			if (is_string($item))
			{
				$item = htmlentities(strip_tags($item));
			}
		}

		$first_name  = isset($data->first_name) ? $data->first_name : '';
		$middle_name = isset($data->middle_name) ? $data->middle_name : '';
		$last_name   = isset($data->last_name) ? $data->last_name : '';

		// Priority is given to full name
		// Use full name to fill up other name fields only when all those fields are empty (@20210413@)
		if (isset($data->name) && $data->name && !$first_name && !$middle_name && !$last_name)
		{
			$names = explode(' ', $data->name);

			if (count($names) > 1)
			{
				$data->last_name = end($names);
				array_pop($names);

				if (count($names) > 1)
				{
					$data->middle_name = end($names);
					array_pop($names);

					$data->first_name = implode(' ', $names);
				}
				else
				{
					$data->first_name = implode(' ', $names);
				}
			}
			else
			{
				$data->first_name = $data->name;
			}
		}
		elseif (!$data->name)
		{
			$data->name = $first_name ?: '';
			$data->name .= $middle_name ? ' ' . $middle_name : '';
			$data->name .= $last_name ? ' ' . $last_name : '';
		}

		if ((!isset($data->address) || empty($data->address)) && (isset($data->address_line_1) || isset($data->address_line_2) || isset($data->address_line_3)))
		{
			$data->address = $data->address_line_1;

			// Get Address Preset for the country
			$addressConfig = $this->helper->addressPreset->getPreset($data->country);
			$addressConfig = json_decode($addressConfig);
			$separator     = ',';

			foreach ($addressConfig as $i => $cfg)
			{
				$cfg = new Registry($cfg);

				if ($cfg->get('name') === 'address')
				{
					$separator = $cfg->get('separator');
				}
			}

			$data->address .= isset($data->address_line_2) && $data->address_line_2 ? $separator . ' <br>' . $data->address_line_2 : '';
			$data->address .= isset($data->address_line_3) && $data->address_line_3 ? $separator . ' <br>' . $data->address_line_3 : '';
		}

		// Load existing record
		if (!empty($data->id))
		{
			$table->load($data->id);
		}

		// Never overwrite user id
		if ($table->get('user_id'))
		{
			unset($data->user_id);
		}
		// Use $data->user_id OR $user_id OR current user coalescing in that order
		elseif (empty($data->user_id))
		{
			$data->user_id = JFactory::getUser($user_id)->id;
		}

		// Always enable new record
		if (!$table->get('id'))
		{
			$data->state = 1;
		}

		$table->bind($data);
		$table->check();
		$table->store();

		return (object) $table->getProperties();
	}

	/**
	 * Remove a selected address record from the database
	 *
	 * @param   int  $cid      Record id of item to remove
	 * @param   int  $user_id  False = ignore user check, null = current user, any other 'int' value = said user id
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function removeAddress($cid, $user_id = null)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->delete('#__sellacious_addresses')->where('id = ' . (int) $cid);

		if ($user_id !== false)
		{
			$user = JFactory::getUser($user_id);
			$query->where('user_id = ' . (int) $user->id);
		}

		$db->setQuery($query)->execute();

		return $db->getAffectedRows() > 0;
	}

	/**
	 * Get a record from base table for this helper
	 *
	 * @param   mixed  $keys  Record primary key or set of keys
	 *
	 * @return  stdClass
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getItem($keys)
	{
		if (is_array($keys))
		{
			$db    = $this->db;
			$query = $this->getListQuery($keys);

			$db->setQuery($query);

			$record = $db->loadObject();
			$keys   = $record ? $record->id : 0;
		}

		return parent::getItem($keys);
	}

	/**
	 * Auto create a new user account with the given registry data
	 *
	 * @param   Registry  $info      User details to store
	 * @param   bool      $activate  Whether to automatically activate the new account
	 *
	 * @return  JUser
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use Sellacious\User\UserHelper::register()
	 */
	public function autoRegister(Registry $info, $activate = false)
	{
		$name     = $info->get('name');
		$username = $info->get('username');
		$email    = $info->get('email');
		$password = $info->get('password');
		$block    = $info->get('block');
		$params   = $info->get('params', array());

		$block = $block === null ? !$activate : $block;

		return UserHelper::register($name, $username, $email, $password, $block, $params);
	}

	/**
	 * Get the address form for front-end
	 *
	 * @param   array  $options  JForm instance options
	 * @param   array  $data     Data to be bound to the form
	 *
	 * @return  JForm
	 *
	 * @since   1.0.0
	 */
	public function getAddressForm($options, $data = array())
	{
		// Loading JS which might not be loaded if there fields are not present in every preset
		JHtml::_('jquery.framework');
		JHtml::_('script', 'com_sellacious/field.geostate.js', array('relative' => true, 'version' => S_VERSION_CORE));

		$name   = array_key_exists('name', $options) ? $options['name'] : 'com_sellacious.address.form';
		$form   = JForm::getInstance($name, 'user_address', $options);
		$fields = array('company', 'address', 'po_box', 'landmark', 'country', 'state_loc', 'district', 'zip', 'mobile', 'residential');

		$config = ConfigHelper::getInstance('com_sellacious');

		foreach ($fields as $fieldName)
		{
			$show = $config->get('geolocation_levels.' . $fieldName, 1);

			if ($show == 0)
			{
				$form->removeField($fieldName);
			}
			else
			{
				$form->setFieldAttribute($fieldName, 'required', $show == 2 ? 'true' : 'false');
			}
		}

		$showM = $config->get('geolocation_levels.mobile', 1);
		$showZ = $config->get('geolocation_levels.zip', 1);

		if ($showM && ($regexM = $config->get('address_mobile_regex', '')))
		{
			$form->setFieldAttribute('mobile', 'validate', 'regex');
			$form->setFieldAttribute('mobile', 'regex', $regexM);
		}

		if ($showZ && ($regexZ = $config->get('address_zip_regex', '')))
		{
			$form->setFieldAttribute('zip', 'validate', 'regex');
			$form->setFieldAttribute('zip', 'regex', $regexZ);
		}

		if (empty($data['id']))
		{
			$user    = $this->helper->cart->getCart()->getCheckoutUser();
			$filters = array('list.select' => 'a.business_name', 'id' => $user->id);
			$form->setFieldAttribute('company', 'default', $this->helper->client->loadResult($filters));
		}

		$data = array_map(function ($addressItem) {
			return html_entity_decode($addressItem);
		}, $data);

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentPrepareForm', array($form, array()));
		$form->bind($data);
		return $form;
	}

	/**
	 * Method to get address fields configuration with hide/show status
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getAddressFields()
	{
		$config        = ConfigHelper::getInstance('com_sellacious');
		$addressConfig = $config->get('geolocation_levels.user_address');
		$addressConfig = json_decode($addressConfig);
		$addressFields = array();

		foreach ($addressConfig as $i => $cfg)
		{
			$cfg = new Registry($cfg);

			$addressFields[$cfg->get('name')] = $cfg->get('show');
		}

		return $addressFields;
	}

	/**
	 * Sort and filter fields based on Address configuration
	 *
	 * @param   \JForm  $form         Form
	 * @param   string  $context      Context of the form
	 * @param   string  $groupName    Name of the group
	 * @param   string  $fieldsetName Name of the fieldset
	 * @param   int     $countryId    Id of the country for whiich preset will be fetched
	 *
	 * @return  \JFormField[]
	 *
	 * @since   2.4.0
	 */
	public function sortFields(JForm $form, $context = 'register', $fieldsetName = null, $groupName = null, $countryId = null)
	{
		$languageC = JFactory::getLanguage();
		$tag       = $languageC->getTag();
		$language = new LanguageText($tag);

		$language->load('com_sellacious', JPATH_SITE . '/components/com_sellacious');

		$newFields = array();

		// Get Address Preset for the country
		$addressConfig = $this->helper->addressPreset->getPreset($countryId);

		// Country is always required
		$form->setFieldAttribute('country', 'required', true, $groupName);

		// Id and country at the top
		$addressConfig = json_decode($addressConfig);
		$newFields[]   = $form->getField('id', $groupName);
		$newFields[]   = $form->getField('country', $groupName);

		if (empty($addressConfig))
		{
			$newFields = $form->getFieldset($fieldsetName);
		}
		else
		{
			foreach ($addressConfig as $i => $cfg)
			{
				$cfg       = new Registry($cfg);
				$showField = $cfg->get('show', 0);

				if ($showField !== 0)
				{
					$cfgOptions = $cfg->get('options');
					$show       = true;

					foreach ($cfgOptions as $opt)
					{
						if ($opt->name === $context)
						{
							$show = $opt->show;
							break;
						}
					}

					if (!$show)
					{
						continue;
					}

					$label = $cfg->get('label');

					if ($cfg->get('labelValue'))
					{
						// If there's a string present in language which is equal to label in config, then it should be translatable
						$string = $language->getString($cfg->get('label'));
						$label  = $cfg->get('labelValue');
						$label  = $label == $string ? $cfg->get('label') : $label;
					}

					$name = $cfg->get('name');

					$form->setFieldAttribute($name, 'label', $label, $groupName);
					$form->setFieldAttribute($name, 'required', $showField == 2, $groupName);

					if ($name === 'address')
					{
						$form->setFieldAttribute('address', 'required', $showField == 2, $groupName);
						$form->setFieldAttribute('address_line_1', 'required', $showField == 2, $groupName);
						$form->setFieldAttribute('address_line_2', 'required', $showField == 2 && $cfg->get('line2'), $groupName);
						$form->setFieldAttribute('address_line_3', 'required', $showField == 2 && $cfg->get('line3'), $groupName);
					}

					if (in_array($name, ['address', 'country', 'state_loc', 'district']) && $cfg->get('textOnly'))
					{
						$form->setFieldAttribute($name, 'type', 'text', $groupName);
						$form->setFieldAttribute($name, 'default', '', $groupName);
						$form->setFieldAttribute($name, 'hint', '', $groupName);
					}

					$fields = $form->getFieldset($fieldsetName);

					if ($name == 'address')
					{
						$lines = (int) $cfg->get('lines');

						if ($lines == 1)
						{
							$newFields[] = $this->getFieldByName($fields, 'address');
						}

						if ($lines > 1)
						{
							$newFields[] = $this->getFieldByName($fields, 'address_line_1');
							$newFields[] = $this->getFieldByName($fields, 'address_line_2');
						}

						if ($lines > 2)
						{
							$newFields[] = $this->getFieldByName($fields, 'address_line_3');
						}
					}
					else
					{
						$newFields[] = $this->getFieldByName($fields, $name);
					}
				}
			}
		}

		return $newFields;
	}

	/**
	 * Get a field from an array of fields
	 *
	 * @param   \JFormField[]  $fields    Array of JFormField(s)
	 * @param   string         $fieldName Name of field that is to be returned
	 *
	 * @return  \JFormField
	 *
	 * @since   2.4.0
	 */
	protected function getFieldByName($fields, $fieldName)
	{
		foreach ($fields as $field)
		{
			if ($field->getAttribute('name') == $fieldName)
			{
				return $field;
			}
		}
	}

	/**
	 * Save the custom profile attributes of a user
	 *
	 * @param   int    $userId  Product id in concern
	 * @param   array  $values  Associative array of spec field id and field value
	 * @param   bool   $reset   Remove current values before inserting
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.3
	 */
	public function saveCustomProfile($userId, array $values, $reset = true)
	{
		if ($reset)
		{
			$this->helper->field->clearValue('profile', $userId, array_keys($values), true);
		}

		foreach ($values as $fieldId => $value)
		{
			$this->helper->field->setValue('profile', $userId, $fieldId, $value);
		}
	}
}
