<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * User controller class.
 */
class SellaciousControllerUser extends SellaciousControllerForm
{
	/**
	 * @var    string  The prefix to use with controller messages.
	 *
	 * @since  1.6
	 */
	protected $text_prefix = 'COM_SELLACIOUS_USER';

	/**
	 * Method to check if you can add a new record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array $data An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowAdd($data = array())
	{
		return $this->helper->access->check('user.create');
	}

	/**
	 * Method to check if you can edit an existing record.
	 *
	 * Extended classes can override this if necessary.
	 *
	 * @param   array  $data An array of input data.
	 * @param   string $key  The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   12.2
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		return $this->helper->access->check('user.edit');
	}

	/**
	 * Method to run batch operations.
	 *
	 * @param   object  $model The model.
	 *
	 * @return  boolean  True if successful, false otherwise and internal error is set.
	 *
	 * @since   2.4.0
	 */
	public function batch($model = null)
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		/** @var JModelLegacy $model */
		$model = $this->getModel();

		$this->setRedirect('index.php?option=com_sellacious&view=users');

		try
		{
			return parent::batch($model);
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}
	}

	/**
	 * Method to save an address via Ajax request.
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function saveAddressAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		/** @var SellaciousModelVariant $model */
		$model = $this->getModel();
		$post  = $this->input->post->get('jform', array(), 'array');

		try
		{
			if (!$this->allowSave($post['address'], 'user_id'))
			{
				throw new Exception(JText::_('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'));
			}

			/** @var JForm $form */
			$form      = JForm::getInstance('com_sellacious.user.address', 'user/address');
			$validData = $model->validate($form, $post);

			if ($validData == false)
			{
				throw new Exception(JText::sprintf($this->text_prefix . '_ADDRESS_SAVE_ERROR_INVALID_DATA', $model->getError()));
			}

			$address = $validData['address'];
			$address = $this->helper->user->saveAddress($address, $address['user_id']);
			$message = JText::_($this->text_prefix . '_ADDRESS_SAVE_SUCCESS_BACKEND');
			$data    = $address->id;
			$state   = 1;
		}
		catch (Exception $e)
		{
			$state   = 0;
			$message = JText::sprintf('JLIB_APPLICATION_ERROR_SAVE_FAILED', $e->getMessage());
			$data    = null;
		}

		echo json_encode(array('state' => $state, 'message' => $message, 'data' => $data));

		$this->app->close();
	}

	/**
	 * Method to get an address via Ajax request.
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function getAddressAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$pk  = $this->input->post->getInt('id');

		try
		{
			// fixme: This state value read here may be unreliable at times, not sure!
			$user_id = $this->app->getUserState('com_sellacious.edit.user.id');
			$address = $this->helper->user->getAddressById($pk);

			// Make sure edit id matches the selected user.
			if ($pk && (!isset($address) || $address->user_id != $user_id))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_USER_ADDRESS_LOAD_FAILED'));
			}

			$data    = null;
			$state   = 1;
			$message = '';

			if ($address)
			{
				$html       = JLayoutHelper::render('com_sellacious.user.address.row', $address);
				$data       = $address;
				$data->html = preg_replace(array('|[\n\t]|', '|\s+|'), array('', ' '), $html);
			}
		}
		catch (Exception $e)
		{
			$data    = null;
			$state   = 0;
			$message = $e->getMessage();
		}

		echo json_encode(array('state' => $state, 'message' => $message, 'data' => $data));

		$this->app->close();
	}

	/**
	 * Method to get an address via Ajax request.
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function deleteAddressAjax()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		$pk  = $this->input->post->getInt('id');

		try
		{
			// fixme: This state value read here may be unreliable at times, not sure!
			$user_id = $this->app->getUserState('com_sellacious.edit.user.id');
			$this->helper->user->removeAddress($pk, $user_id);
			$message = JText::plural($this->text_prefix . '_ADDRESS_REMOVE_SUCCESS_N', 1);
			$state   = 1;
		}
		catch (Exception $e)
		{
			$message = JText::sprintf($this->text_prefix . '_ADDRESS_REMOVE_FAILED', $e->getMessage());
			$state   = 0;
		}

		echo json_encode(array('state' => $state, 'message' => $message, 'data' => null));

		$this->app->close();
	}

	/**
	 * Get a user object via ajax
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function getUserAjax()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try
		{
			// Allow caller to match desired key among: id, email, username
			$key      = $this->input->post->getCmd('key', 'id');
			$value    = $this->input->post->getString('value');
			$multiple = $this->input->post->getString('multiple', false) == 'true';

			/** @var  JTableUser  $table */
			$table = SellaciousTable::getInstance('User');

			if (!in_array($key, array('id', 'username', 'email')))
			{
				throw new Exception(JText::sprintf($this->text_prefix . '_INVALID_QUERY_KEY_USER_TABLE', $key));
			}

			if ($multiple)
			{
				$values = explode(',', $value);
				$data   = array();

				foreach ($values as $val)
				{
					$val  = trim($val);
					$item = $this->helper->user->getItem(array($key => $val));

					if ($item->id == 0)
					{
						throw new Exception(JText::sprintf($this->text_prefix . '_RECORD_NO_MATCH', $key));
					}

					$data[] = $item;
				}

				echo new JResponseJson($data);
			}
			else
			{
				$item = $this->helper->user->getItem(array($key => $value));

				if ($item->id == 0)
				{
					throw new Exception(JText::sprintf($this->text_prefix . '_RECORD_NO_MATCH', $key));
				}

				echo new JResponseJson($item);
			}
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Gets the URL arguments to append to a list redirect.
	 *
	 * @return  string  The arguments to append to the redirect URL.
	 *
	 * @since   12.2
	 */
	protected function getRedirectToListAppend()
	{
		$append = '&filter[profile_type]=';
		$str    = $this->option . '.' . $this->view_list . '.filter.profile_type';

		if ($filter_type = $this->app->getUserState($str))
		{
			$append = $append . $filter_type;
		}

		return $append . parent::getRedirectToListAppend();
	}

	/**
	 * Method to save a record.
	 *
	 * @param   string  $key
	 * @param   string  $urlVar
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function save($key = null, $urlVar = null)
	{
		if (!parent::save($key, $urlVar))
		{
			return false;
		}

	        if ($this->getTask() === 'save2new')
	        {
		        $context  = "$this->option.edit.$this->context";
		        $recordId = $this->app->getUserState($context . '.id');
        
		        $this->releaseEditId($context, $recordId);
		        $this->app->setUserState($context . '.data', null);
	        }

		return true;
	}

	/**
	 * Method to edit an existing record.
	 *
	 * @param   string  $key     The name of the primary key of the URL variable.
	 * @param   string  $urlVar  The name of the URL variable if different from the primary key
	 *                           (sometimes required to avoid router collisions).
	 *
	 * @return  boolean  True if access level check and checkout passes, false otherwise.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.1
	 */
	public function edit($key = null, $urlVar = null)
	{
		$userTypes = [
			'manufacturer_id' => $this->helper->manufacturer,
			'seller_id'       => $this->helper->seller,
			'staff_id'        => $this->helper->staff,
			'client_id'       => $this->helper->client
		];

		foreach ($userTypes as $type => $helper)
		{
			$type_id = $this->input->get($type, null);

			if ($type_id)
			{
				$item = $helper->getItem($type_id);

				if ($item->id)
				{
					$this->input->set('id', $item->user_id);
				}
				else
				{
					$this->app->enqueueMessage(JText::_($this->text_prefix . '_RECORD_' . strtoupper($type) . '_NO_MATCH'), 'warning');
				}

				break;
			}
		}

		return parent::edit($key, $urlVar);
	}
}
