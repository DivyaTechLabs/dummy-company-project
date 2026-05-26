<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\User\UserHelper;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 *
 * @since  2.4.4
 */
class SellaciousModelAccountRequest extends SellaciousModelAdmin
{
	/**
	 * Method to get a table object, load it if necessary.
	 *
	 * @param   string  $type    The table name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  JTable  A JTable object
	 *
	 * @since   2.4.4
	 */
	public function getTable($type = 'AccountRequest', $prefix = 'SellaciousTable', $config = array())
	{
		return parent::getTable($type, $prefix, $config);
	}

	/**
	 * Method to return a single record. Joomla model doesn't use caching, we use.
	 *
	 * @param   int  $pk  (optional) The record id of desired item.
	 *
	 * @return  JObject
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);

		$item->submission_date = JHtml::_('date', $item->submission_date, 'M d, Y h:i a');
		$item->approved_date   = $item->status == 1 ? JHtml::_('date', $item->processed_date, 'M d, Y h:i a') : '-';
		$item->rejected_date   = $item->status == 0 ? JHtml::_('date', $item->processed_date, 'M d, Y h:i a') : '-';
		$item->account_number  = '-';

		if ($item->user_id)
		{
			$client               = $this->helper->client->getItem(['user_id' => $item->user_id]);
			$item->account_number = $client->account_number ?: $item->account_number;
		}

		return $item;
	}

	/**
	 * Method to approve or reject a request.
	 *
	 * @param   array    $pks    A list of the primary keys to change.
	 * @param   integer  $value  The value of the published state.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 * @throws  UnexpectedValueException
	 *
	 * @since   2.4.4
	 */
	public function publish(&$pks, $value = 1)
	{
		// Only updating one request is allowed for now
		$requestId  = $pks[0];
		$data       = $this->app->input->post->get('jform', array(), 'array');
		$clientData = [];
		$currUser   = JFactory::getUser();
		$dispatcher = $this->helper->core->loadPlugins();

		if ($value == 1)
		{
			$form = $this->getForm($data, false);

			if (!$form)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_FBP_ACCOUNT_APPROVAL_FORM_ERROR'));
			}

			if (!$this->validate($form, $data))
			{
				return false;
			}

			$clientData = ArrayHelper::getValue($data, 'approval_fields', array());

			if (!$clientData['account_number'])
			{
				throw new Exception(JText::_('COM_SELLACIOUS_FBP_ACCOUNT_APPROVAL_ACCOUNT_NUMBER_MISSING_ERROR'));
			}

			if (!UserHelper::isAccountNumberUnique($clientData['account_number']))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_FIELDS_ACCOUNTNUMBER_ERROR_ACCOUNT_NUMBER_EXISTS'));
			}

			if (!$this->isUserExists($data['email']))
			{
				throw new UnexpectedValueException(JText::_('COM_SELLACIOUS_FBP_ACCOUNT_APPROVAL_REGISTER_USER_EXISTS_ERROR'));
			}
		}

		$table = $this->getTable();

		if (!$table->load($requestId))
		{
			return false;
		}

		if (!$this->canEditState($table))
		{
			throw new Exception(JText::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'));
		}

		// Attempt to change the state of the record.
		if (!$table->publish($pks, $value, $currUser->get('id')))
		{
			$this->setError($table->getError());

			return false;
		}

		$newUserId = null;

		if ($value == 1 && $clientData)
		{
			// Register user and assign the account number if approved
			$newUser   = $this->createUser($data);
			$newUserId = $newUser->id;
		}

		// Update the request
		$this->updateRequest($requestId, $newUserId);

		// Trigger change event after everything is done
		$result = $dispatcher->trigger($this->event_change_state, array($this->option . '.' . $this->name, [$requestId], $value));

		if (in_array(false, $result, true))
		{
			$this->setError($table->getError());

			return false;
		}

		// Clear the component's cache
		$this->cleanCache();

		return true;
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.4
	 */
	protected function canDelete($record)
	{
		return AccessHelper::allow('fbp.accountrequest.delete', 'com_sellacious');
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.4
	 */
	protected function canEditState($record)
	{
		return AccessHelper::allow('fbp.accountrequest.edit.state', 'com_sellacious');
	}

	/**
	 * Create user for the request
	 *
	 * @param   array  $data  Form data
	 *
	 * @return  JUser
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.4
	 */
	protected function createUser($data)
	{
		$clientData = $data['approval_fields'];
		$newUser    = UserHelper::register($data['name'], $data['email'], $data['email'], null, 0);

		if (!$newUser->id)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_FBP_ACCOUNT_APPROVAL_REGISTER_FAILED_ERROR'));
		}

		$profile = ['state' => 1];

		$this->helper->user->saveProfile($profile, $newUser->id);

		// Create client record with the account number
		$clientData['user_id'] = $newUser->id;

		$this->helper->user->addAccount($clientData, 'client');

		$newUser->set('client_category_id', $clientData['category_id']);
		$newUser->set('profile', $profile);

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.user', $newUser, true));

		return $newUser;
	}

	/**
	 * Check if user with the email exists before creating an account
	 *
	 * @param   string  $email  The email address to check
	 *
	 * @return  boolean
	 *
	 * @since   2.4.4
	 */
	protected function isUserExists($email)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		// Build the query.
		$query->select('COUNT(*)')
			->from('#__users')
			->where('email = ' . $db->quote($email));

		$db->setQuery($query);

		$duplicate = (bool) $db->loadResult();

		if ($duplicate)
		{
			return false;
		}

		return true;
	}

	/**
	 * Update request to mark it as processed
	 *
	 * @param   int  $requestId  ID of the request to update
	 * @param   int  $newUserId  (Optional) ID of the created user
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected function updateRequest($requestId, $newUserId = null)
	{
		$currUser = JFactory::getUser();
		$now      = JFactory::getDate();

		$query = $this->_db->getQuery(true);
		$query->update('#__sellacious_account_requests')
			->set('processed_date = ' . $this->_db->q($now->toSql()))
			->set('processed_by = ' . $currUser->id);

		if ($newUserId > 0)
		{
			$query->set('user_id = ' . $newUserId);
		}

		$query->where('id = ' . (int) $requestId);

		$this->_db->setQuery($query)->execute();
	}
}
