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
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\User\UserRole\SellerRole;

/**
 * Sellacious model.
 *
 * @since   1.0.0
 */
class SellaciousModelProfile extends SellaciousModelAdmin
{
	/**
	 * Stock method to auto-populate the model state.
	 *
	 * @return  void
	 *
	 * @since   12.2
	 */
	protected function populateState()
	{
		parent::populateState();

		$uid = JFactory::getUser()->id;

		// This form view is for user's own profile only with restricted access.
		$this->app->setUserState('com_sellacious.edit.profile.id', $uid);
		$this->state->set('profile.id', $uid);
	}

	/**
	 * Returns a reference to the a Table object, always creating it.
	 *
	 * @param   string  $type    Table name
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for table. Optional.
	 *
	 * @return  JTable
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 */
	public function getTable($type = 'User', $prefix = 'SellaciousTable', $config = array())
	{
		return parent::getTable($type, $prefix, $config);
	}

	/**
	 * Method to get the data that should be injected in the form.
	 *
	 * @return  mixed  The data for the form.
	 *
	 * @throws  Exception
	 *
	 * @since   1.6
	 */
	protected function loadFormData()
	{
		// Check the session for previously entered form data.
		$data = $this->app->getUserState("$this->option.edit.$this->name.data", array());

		if (empty($data))
		{
			$data = $this->getFormData();
		}
		else
		{
			$this->preprocessData('com_sellacious.' . $this->name, $data);
		}

		return $data;
	}

	/**
	 * Get form data for profile
	 *
	 * @return  JObject
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public function getFormData()
	{
		// Load user info
		$data = $this->getItem();

		// Remove password
		unset($data->password);

		// Add profile info
		$profile = $this->helper->profile->getItem(array('user_id' => $data->get('id')));
		$custom  = $this->helper->field->getValue('profile', $data->get('id'));

		if (isset($profile->params))
		{
			$profile->params = json_decode($profile->params);
		}

		$data->set('profile', $profile);
		$data->set('custom_profile', $custom);

		// This is the form data so we only load active records
		$accounts = $this->helper->user->getLinkedAccounts($data->get('id'), true);

		foreach ($accounts as $type => $account)
		{
			// Load seller shippable locations also
			if ($type == 'seller' && !empty($account))
			{
				$account->shipping_geo = $this->helper->seller->getShipLocations($data->get('id'), true);

				$account->seller_timings            = array();
				$account->seller_timings['timings'] = $this->helper->seller->getTimings($data->get('id'), 'timings');

				// Replace zero values with empty for shipping origin fields as they cause issues with required field validation
				$account->ship_origin_country  = $account->ship_origin_country ?: '';
				$account->ship_origin_state    = $account->ship_origin_state ?: '';
				$account->ship_origin_district = $account->ship_origin_district ?: '';
				$account->ship_origin_zip      = $account->ship_origin_zip ?: '';

				// Additional info
				$account->seller_additional_info = SellerRole::getAdditionalInfo($data->get('id'));
			}

			$data->set($type, $account);
		}

		$this->preprocessData('com_sellacious.' . $this->name, $data);

		return $data;
	}

	/**
	 * Override preprocessForm to load the sellacious plugin group instead of content.
	 *
	 * @param   JForm   $form   A form object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  Plugin group to load
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$config   = ConfigHelper::getInstance('com_sellacious');
		$registry = new Registry($data);
		$allowed  = AccessHelper::getAllowed('com_sellacious');

		$catIdC = $registry->get('client.category_id');
		$catIdS = $registry->get('seller.category_id');
		$catIdM = $registry->get('manufacturer.category_id');
		$catIdF = $registry->get('staff.category_id');

		if (!$catIdC)
		{
			$cCatD  = $this->helper->category->getDefault('client', 'a.id');
			$catIdC = $cCatD ? $cCatD->id : 0;
		}

		if (TestModeHelper::isAllowed())
		{
			$form->loadFile('profile/test_mode');
		}

		if ($catIdC)
		{
			$form->loadFile('profile/client');

			$form->setFieldAttribute('org_certificate', 'recordId', $registry->get('client.id'), 'client');

			if (!$this->helper->access->isSubscribed() || !$config->get('allow_client_authorised_users'))
			{
				// We are not using authorised users, why keeping this?
				$form->removeField('authorised', 'client');
			}
		}

		if ($catIdS)
		{
			$form->loadFile('profile/seller');

			$form->setFieldAttribute('logo', 'recordId', $registry->get('seller.id'), 'seller');

			if ($config->get('shipped_by') != 'seller' || $config->get('hide_shipping_origin', true))
			{
				$form->removeField('ship_origin_group', 'seller');
				$form->removeField('ship_origin_country', 'seller');
				$form->removeField('ship_origin_state', 'seller');
				$form->removeField('ship_origin_district', 'seller');
				$form->removeField('ship_origin_zip', 'seller');
				$form->removeField('ship_origin_address_line1', 'seller');
				$form->removeField('ship_origin_address_line2', 'seller');
				$form->removeField('ship_origin_address_line3', 'seller');
			}
			else
			{
				$form->setFieldAttribute('ship_origin_country', 'required', true, 'seller');
				$form->setFieldAttribute('ship_origin_state', 'required', true, 'seller');
				$form->setFieldAttribute('ship_origin_district', 'required', true, 'seller');
				$form->setFieldAttribute('ship_origin_zip', 'required', true, 'seller');
				$form->setFieldAttribute('ship_origin_address_line1', 'required', true, 'seller');
			}

			if (!$config->get('listing_currency'))
			{
				$form->removeField('currency', 'seller');
			}

			if (!$config->get('shippable_location_by_seller'))
			{
				$form->removeGroup('seller.shipping_geo');
			}

			$storeAvailability = $config->get('enable_store_availability', 1);

			if (!$storeAvailability)
			{
				$form->removeField('show_store_availability', 'seller.params');
			}

			$storeTimings = $config->get('enable_store_timings', 1);

			if (!$storeTimings)
			{
				$form->removeField('show_store_timings', 'seller.params');
				$form->removeField('timings', 'seller.seller_timings');
			}

			$allow_return   = $config->get('purchase_return', 0);
			$allow_exchange = $config->get('purchase_exchange', 0);

			if ($allow_return == 3 || $allow_exchange == 3)
			{
				$form->loadFile('profile/seller/returnexchange');

				if ($allow_return != 3)
				{
					$form->removeField('return_days', 'seller.params');
					$form->removeField('return_tnc', 'seller.params');
				}

				if ($allow_exchange != 3)
				{
					$form->removeField('exchange_days', 'seller.params');
					$form->removeField('exchange_tnc', 'seller.params');
				}
			}

			if (!$allowed->get('user.edit'))
			{
				$form->setFieldAttribute('units_burnt_in_testing', 'readonly', true, 'seller.seller_additional_info');
			}
		}

		if ($catIdM)
		{
			$form->loadFile('profile/manufacturer', true);

			$form->setFieldAttribute('logo', 'recordId', $registry->get('manufacturer.id'), 'manufacturer');
		}

		if ($catIdF)
		{
			$form->loadFile('profile/staff');
		}

		$form->loadFile('profile/address');

		$form->setFieldAttribute('avatar', 'recordId', JFactory::getUser()->id);

		if (!$config->get('user_currency'))
		{
			$form->removeField('currency', 'profile');
		}

		$categories = array_filter(array($catIdC, $catIdS, $catIdF, $catIdM));
		$fieldIds   = $this->helper->category->getFields($categories, array('core'), true, 'user');
		$elements   = $this->helper->field->getFieldsXML($fieldIds, 'custom_profile', null, null, null, 'basic');

		foreach ($elements as $element)
		{
			$form->load($element);
		}

		$this->removeFields($form, $catIdC, $catIdS, $catIdM);

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to return a single record. Joomla model doesn't use caching, we use.
	 *
	 * @param   JObject  $item  The record item.
	 *
	 * @return  JObject
	 *
	 * @since   1.2.0
	 */
	public function processItem($item)
	{
		if ($user_id = $item->get('id'))
		{
			$item->set('addresses', $this->helper->user->getAddresses($user_id));
		}

		return $item;
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function save($data)
	{
		// Extract variables
		$custom       = ArrayHelper::getValue($data, 'custom_profile', null);
		$profile      = ArrayHelper::getValue($data, 'profile', null);
		$manufacturer = ArrayHelper::getValue($data, 'manufacturer', null);
		$seller       = ArrayHelper::getValue($data, 'seller', null);
		$staff        = ArrayHelper::getValue($data, 'staff', null);
		$client       = ArrayHelper::getValue($data, 'client', null);

		unset($data['custom_profile'], $data['profile'], $data['manufacturer'], $data['seller'], $data['staff'], $data['client']);

		$user = $this->saveUser($data);

		if (!($user instanceof JUser))
		{
			return false;
		}

		// Set up profile and all for the user just saved
		$this->helper->user->saveProfile($profile, $user->id);
		$this->helper->user->saveCustomProfile($user->id, (array) $custom);

		try
		{
			$form     = new UploaderForm;
			$_options = ArrayHelper::getValue($data, 'avatar', array(), 'array');

			$form->setControl('jform.avatar')
				->setTableName('user')
				->setContext('avatar')
				->setRecordId($user->id)
				->setExtensions(array('jpg', 'png', 'jpeg', 'gif'))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'warning');
		}

		// Save manufacturer
		if (!empty($manufacturer['category_id']))
		{
			$manufacturer['user_id'] = $user->id;

			$mId = $this->helper->user->addAccount($manufacturer, 'manufacturer');

			try
			{
				$form     = new UploaderForm;
				$_options = ArrayHelper::getValue($manufacturer, 'logo', array(), 'array');

				$form->setControl('jform.manufacturer.logo')
					->setTableName('manufacturers')
					->setContext('logo')
					->setRecordId($mId)
					->setExtensions(array('jpg', 'png', 'jpeg', 'gif'))
					->setOptions($_options);

				$form->upload();
			}
			catch (Exception $e)
			{
				$this->app->enqueueMessage($e->getMessage(), 'warning');
			}
		}
		else
		{
			// Remove from existing
			$this->helper->user->removeAccount($user->id, 'manufacturer');
		}

		// Save seller
		if (!empty($seller['category_id']))
		{
			$sellerAddnInfo    = ArrayHelper::getValue($seller, 'seller_additional_info', []);
			$seller['user_id'] = $user->id;

			unset($seller['seller_additional_info']);

			$locations = ArrayHelper::getValue($seller, 'shipping_geo', array(), 'array');
			$locations = explode(',', implode(',', $locations));

			$sId = $this->helper->user->addAccount($seller, 'seller');

			try
			{
				$form     = new UploaderForm;
				$_options = ArrayHelper::getValue($seller, 'logo', array(), 'array');

				$form->setControl('jform.seller.logo')
					->setTableName('sellers')
					->setContext('logo')
					->setRecordId($sId)
					->setExtensions(array('jpg', 'png', 'jpeg', 'gif'))
					->setOptions($_options);

				$form->upload();
			}
			catch (Exception $e)
			{
				$this->app->enqueueMessage($e->getMessage(), 'warning');
			}

			$this->helper->seller->setShipLocations($user->id, $locations);

			// Save Seller Timings
			$storeTimings = ArrayHelper::getValue($seller, 'seller_timings.timings', array());

			if (!empty($storeTimings))
			{
				$this->helper->seller->saveTimings($storeTimings, 'timings', $user->id);
			}

			// Save seller additional info
			SellerRole::saveAdditionalInfo($user->id, $sellerAddnInfo);
		}
		else
		{
			// Remove from existing
			$this->helper->user->removeAccount($user->id, 'seller');
			$this->helper->seller->setShipLocations($user->id, array());
		}

		// Save staff
		if (!empty($staff['category_id']))
		{
			$staff['user_id'] = $user->id;

			$this->helper->user->addAccount($staff, 'staff');
		}
		else
		{
			// Remove from existing
			$this->helper->user->removeAccount($user->id, 'staff');
		}

		// Save client
		if (!empty($client['category_id']))
		{
			$client['user_id'] = $user->id;

			$cId = $this->helper->user->addAccount($client, 'client');

			try
			{
				$form     = new UploaderForm;
				$_options = ArrayHelper::getValue($client, 'org_certificate', array(), 'array');

				$form->setControl('jform.client.org_certificate')
					->setTableName('clients')
					->setContext('org_certificate')
					->setRecordId($cId)
					->setExtensions(array('jpg', 'png', 'jpeg', 'gif', 'pdf', 'doc', 'docx'))
					->setOptions($_options);

				$form->upload();
			}
			catch (Exception $e)
			{
				$this->app->enqueueMessage($e->getMessage(), 'warning');
			}
		}
		else
		{
			// Remove from existing
			$this->helper->user->removeAccount($user->id, 'client');
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.user', $user, false));

		return $user->id;
	}

	/**
	 * @param   array  $data  The data to save for related Joomla user account.
	 *
	 * @return  JUser|bool  The user id of the user account on success, false otherwise
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function saveUser($data)
	{
		$pk = !empty($data['id']) ? $data['id'] : (int) $this->getState($this->name . '.id');

		if ($pk == 0)
		{
			$registry = new Registry($data);
			$user     = $this->helper->user->autoRegister($registry);

			// Set global edit id in case rest of the process fails, page should load with new user id
			// Joomla bug in Registry, array key does not update. Fixed in later version of J! 3.4.x
			$state       = $this->app->getUserState("com_sellacious.edit.$this->name.data");
			$state['id'] = $user->id;

			$this->setState("$this->name.id", $user->id);
			$this->app->setUserState("com_sellacious.edit.$this->name.data", $state);
			$this->app->setUserState("com_sellacious.edit.$this->name.id", (int) $user->id);
		}
		else
		{
			$user = JUser::getInstance($data['id']);

			$dispatcher = JEventDispatcher::getInstance();
			JPluginHelper::importPlugin('sellacious');

			// Bind the data.
			if (!$user->bind($data))
			{
				$this->setError($user->getError());

				return false;
			}

			// Trigger the onAfterSave event.
			$dispatcher->trigger('onBeforeSaveUser', array($this->option . '.' . $this->name, &$user, false));

			// Store the data.
			if (!$user->save())
			{
				$this->setError($user->getError());

				return false;
			}

			// Trigger the onAfterSave event.
			$dispatcher->trigger('onAfterSaveUser', array($this->option . '.' . $this->name, &$user, false));
		}

		return $user;
	}

	/**
	 * Method to remove fields from profile edit form
	 *
	 * @param   JForm  $form    The form instance
	 * @param   int    $catidC  The client category id
	 * @param   int    $catidS  The seller category id
	 * @param   int    $catidM  The manufacturer category id
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function removeFields(JForm $form, $catidC, $catidS, $catidM)
	{
		// Separator '.' conflicts with registry path, use JObject instead of Registry
		$visible = new JObject;
		$visible->setProperties($this->getVisible($catidC));
		$visible->setProperties($this->getVisible($catidS));
		$visible->setProperties($this->getVisible($catidM));

		if (count($visible->getProperties()) === 0)
		{
			$visible = $this->helper->config->getVisibleFields();
		}

		// Email can only be hidden if mobile is shown, can't hide both
		if (!$visible->get('profile.mobile'))
		{
			$visible->set('email', 1);
		}

		if (!$visible->get('name'))
		{
			$form->removeField('name');
		}

		if (!$visible->get('email'))
		{
			$form->removeField('email');
			$form->setFieldAttribute('mobile', 'required', 'true', 'profile');
		}

		if (!$visible->get('password'))
		{
			$form->removeField('password');
			$form->removeField('password2');
		}

		if (!$visible->get('params.timezone'))
		{
			$form->removeField('timezone', 'params');
		}

		if (!$visible->get('seller.title'))
		{
			$form->removeField('title', 'seller');
		}

		if (!$visible->get('seller.store_name'))
		{
			$form->removeField('store_name', 'seller');
		}

		if (!$visible->get('seller.store_address'))
		{
			$form->removeField('store_address', 'seller');
		}

		if (!$visible->get('seller.currency'))
		{
			$form->removeField('currency', 'seller');
		}

		if (!$visible->get('seller.alias', 1))
		{
			$form->removeField('alias', 'seller');
		}

		if ($visible->get('seller.params.social'))
		{
			$form->loadFile('profile/seller/social');
		}

		if (!$visible->get('profile.avatar'))
		{
			$form->removeField('avatar');
		}

		if (!$visible->get('client.client_type'))
		{
			$form->removeField('client_type', 'client');
		}

		if (!$visible->get('client.business_name'))
		{
			$form->removeField('business_name', 'client');
		}

		if (!$visible->get('client.org_reg_no'))
		{
			$form->removeField('org_reg_no', 'client');
		}

		if (!$visible->get('client.org_certificate'))
		{
			$form->removeField('org_certificate', 'client');
		}

		if (!$visible->get('profile.mobile'))
		{
			$form->removeField('mobile', 'profile');
		}

		if (!$visible->get('profile.website'))
		{
			$form->removeField('website', 'profile');
		}

		if (!$visible->get('profile.currency'))
		{
			$form->removeField('currency', 'profile');
		}

		if (!$visible->get('seller.store_timings'))
		{
			$form->removeField('timings', 'seller.seller_timings');
			$form->removeField('show_store_availability', 'seller.params');
			$form->removeField('show_store_timings', 'seller.params');
		}

		// Special handling for address fields
		// (@20200128@ - Address fields handling now removed because its already handled in SellaciousHelperUser::sortFields and validate field is already set)
		if (!$visible->get('address'))
		{
			$form->removeGroup('address');
		}

		if (!$visible->get('manufacturer.code'))
		{
			$form->removeField('code', 'manufacturer');
		}

		if (!$visible->get('manufacturer.alias', 1))
		{
			$form->removeField('alias', 'manufacturer');
		}

		if (!$visible->get('manufacturer.logo'))
		{
			$form->removeField('logo', 'manufacturer');
		}

		if (!$visible->get('manufacturer.title'))
		{
			$form->removeField('title', 'manufacturer');
		}

		if (!$visible->get('manufacturer.description'))
		{
			$form->removeField('description', 'manufacturer');
		}

		if (!$visible->get('manufacturer.address'))
		{
			$form->removeField('address', 'manufacturer');
		}

		if (!$visible->get('account_number', false))
		{
			$form->removeField('account_number', 'client');
		}
	}

	/**
	 * Get visible fields array from config
	 *
	 * @param   int  $catid  The category id
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getVisible($catid)
	{
		// Inherited attributes was not used here, fix this in another PR
		$filters = array('list.select' => 'a.params', 'id' => $catid);
		$params  = $catid ? $this->helper->category->loadResult($filters) : null;
		$params  = $params ? new Registry($params) : null;
		$params  = $params ? $params->extract('profile_fields') : null;

		return $params ? $params->get('profile') : null;
	}
}
