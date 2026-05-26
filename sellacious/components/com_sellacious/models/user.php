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

use Joomla\CMS\Access\Access as JAccess;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\Access;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Event\EventHelper;
use Sellacious\Management\BulkAction\Manufacturer\DeleteManufacturerProducts;
use Sellacious\Management\BulkAction\Manufacturer\UnlinkManufacturerProducts;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\User\UserHelper;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;

/**
 * Sellacious model.
 *
 * @since   1.0.0
 */
class SellaciousModelUser extends SellaciousModelAdmin
{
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
		$data = $this->app->getUserStateFromRequest("$this->option.edit.$this->name.data", 'jform', array(), 'array');

		if (empty($data))
		{
			// Load user info
			$data = $this->getItem();

			// Remove password
			unset($data->password);

			// Add profile info
			$userId  = $data->get('id');
			$profile = $this->helper->profile->getItem(array('user_id' => $userId));
			$custom  = $this->helper->field->getValue('profile', $userId);

			$profile->params = json_decode($profile->params, true);

			$canEditTestMode = AccessHelper::allow('app.test_mode.grant');
			$allowTestMode   = Access::check($userId, 'app.test_mode.usage');

			// If TEST mode usage is set to anything but "Not Allowed" for the user, then force set that value in the form
			if ($canEditTestMode && is_bool($allowTestMode))
			{
				$profile->params['allow_test_mode'] = (int) $allowTestMode;
			}

			$data->set('profile', $profile);
			$data->set('custom_profile', $custom);

			// This is the form data so we only load active records
			$accounts = $this->helper->user->getLinkedAccounts($userId, true);

			foreach ($accounts as $type => $account)
			{
				if (!empty($account))
				{
					if ($type == 'seller')
					{
						$account->shipping_geo = $this->helper->seller->getShipLocations($userId, true);
						$account->commission   = $this->helper->seller->getCommissions($userId);

						$account->seller_timings            = array();
						$account->seller_timings['timings'] = $this->helper->seller->getTimings($userId, 'timings');

						// Replace zero values with empty for shipping origin fields as they cause issues with required field validation
						$account->ship_origin_country  = $account->ship_origin_country ?: '';
						$account->ship_origin_state    = $account->ship_origin_state ?: '';
						$account->ship_origin_district = $account->ship_origin_district ?: '';
						$account->ship_origin_zip      = $account->ship_origin_zip ?: '';

						// Additional info
						$data->set('seller_additional_info', SellerRole::getAdditionalInfo($userId));
					}
					elseif ($type == 'client')
					{
						// Load client's authorised users list
						$account->authorised = $this->helper->client->getAuthorised($userId, false);
					}
				}

				$data->set($type, $account);
			}
		}
		else
		{
			if (isset($data['client']['authorised']['email']) && is_array($data['client']['authorised']['email']))
			{
				$data['client']['authorised'] = $this->helper->core->skew2dArray($data['client']['authorised']);
			}
		}

		$this->preprocessData('com_sellacious.' . $this->name, $data);

		return $data;
	}

	/**
	 * Method to delete one or more records.
	 *
	 * @param   array    $pks        An array of record primary keys.
	 * @param   boolean  $skipItems  Whether to delete with or without products. (For manufacturers)
	 *
	 * @return  boolean  True if successful, false if an error occurs.
	 *
	 * @throws  Exception
	 *
	 * @since   12.2
	 */
	public function delete(&$pks, bool $skipItems = true) : bool
	{
		$me  = JFactory::getUser();

		if (in_array($me->id, $pks))
		{
			$pks = array_diff($pks, array($me->id));

			$this->app->enqueueMessage(JText::plural('COM_SELLACIOUS_USERS_OWN_PROFILE_DELETE_WARNING', $me->name), 'warning');
		}

		if ($delete = parent::delete($pks))
		{
			$this->helper->field->deleteValue('profile', $pks);

			$tables = array(
				array('#__sellacious_addresses', 'user_id'),
				array('#__sellacious_cart', 'user_id'),
				array('#__sellacious_cart', 'seller_uid'),
				array('#__sellacious_cart_info', 'user_id'),
				array('#__sellacious_clients', 'user_id'),
				array('#__sellacious_client_authorised', 'user_id'),
				array('#__sellacious_client_authorised', 'client_uid'),
				array('#__sellacious_coupons', 'seller_uid'),
				array('#__sellacious_eproduct_media', 'seller_uid'),
				array('#__sellacious_manufacturers', 'user_id'),
				array('#__sellacious_product_prices', 'seller_uid'),
				array('#__sellacious_profiles', 'user_id'),
				array('#__sellacious_product_queries', 'seller_uid'),
				array('#__sellacious_product_sellers', 'seller_uid'),
				array('#__sellacious_ratings', 'seller_uid'),
				array('#__sellacious_sellers', 'user_id'),
				array('#__sellacious_seller_listing', 'seller_uid'),
				array('#__sellacious_seller_shippable', 'seller_uid'),
				array('#__sellacious_shoprules', 'seller_uid', array('id > 1', 'seller_uid > 0')),
				array('#__sellacious_staffs', 'user_id'),
				array('#__sellacious_variant_sellers', 'seller_uid'),
				// Following are NOT duplicates one is for customer and the other for seller,
				array('#__sellacious_wishlist', 'user_id'),
				array('#__sellacious_wishlist', 'seller_uid'),
				array('#__sellacious_seller_commissions', 'seller_uid', array('seller_uid > 0')),
			);

			$queries = array();

			$uid   = $this->_db->getQuery(true)->select('id')->from('#__users');
			$query = $this->_db->getQuery(true);

			foreach ($tables as $table)
			{
				$query->clear()->delete($table[0])->where($table[1] . ' NOT IN (' . $uid . ')');

				if (isset($table[2]))
				{
					$query->where($table[2]);
				}

				$queries[] = (string) $query;
			}

			// Seller references for products (except, unlisted ones that can be deleted anyway)
			$psx = $this->_db->getQuery(true)->select('id')->from('#__sellacious_product_sellers')->where('state IN (0, 1)');

			$queries[] = (string) $query->clear()->delete('#__sellacious_physical_sellers')->where('psx_id NOT IN (' . $psx . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_sellers')->where('psx_id NOT IN (' . $psx . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_package_sellers')->where('psx_id NOT IN (' . $psx . ')');

			// Execute all queries
			foreach ($queries as $query)
			{
				try
				{
					$this->_db->setQuery($query)->execute();
				}
				catch (Exception $e)
				{
					// Ignore as of now
				}
			}

			/** @var SellaciousModelUsers $mfrsModel */
			$mfrsModel = SellaciousModel::getInstance('Users', 'SellaciousModel');
			$type      = $mfrsModel->getState('filter.profile_type');

			if ($type === 'mfr')
			{
				if ($skipItems)
				{
					// Unlink the deleted manufacturers from the products
					$unlink = new UnlinkManufacturerProducts;
					$unlink->execute($pks);
				}
				else
				{
					$deleteProducts = new DeleteManufacturerProducts;
					$deleteProducts->execute($pks);
				}
			}
		}

		return $delete;
	}

	protected function canEditState($record)
	{
		return $this->helper->access->check('user.edit.state');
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
		$userId   = $registry->get('id');
		$isNew    = ($userId == 0);
		$me       = JFactory::getUser();
		$allowed  = AccessHelper::getAllowed('com_sellacious');

		if ($me->id == $userId)
		{
			// Can't block/unblock self
			$form->setFieldAttribute('block', 'type', 'hidden');
			$form->setFieldAttribute('block', 'filter', 'unset');
		}

		$catIdC = $registry->get('client.category_id');
		$catIdS = $registry->get('seller.category_id');
		$catIdM = $registry->get('manufacturer.category_id');
		$catIdF = $registry->get('staff.category_id');

		if (AccessHelper::allow('app.test_mode.grant'))
		{
			$form->loadFile('user/test_mode');

			$allowTestMode = Access::check($userId, 'app.test_mode.usage');

			// If TEST mode usage is set to anything but "Not Allowed" for the user, then disable changing this permission
			if (is_bool($allowTestMode))
			{
				$form->setFieldAttribute('allow_test_mode', 'disabled', true, 'profile.params');

				if ($allowTestMode)
				{
					$form->setFieldAttribute('allow_test_mode', 'trueLabel', 'COM_SELLACIOUS_PROFILE_FIELD_ALLOW_TEST_MODE_ALLOWED_LABEL', 'profile.params');
				}
				else
				{
					$form->setFieldAttribute('allow_test_mode', 'falseLabel', 'COM_SELLACIOUS_PROFILE_FIELD_ALLOW_TEST_MODE_DENIED_LABEL', 'profile.params');
				}
			}
		}

		if (!$catIdC)
		{
			$cCatD  = $this->helper->category->getDefault('client', 'a.id');
			$catIdC = $cCatD ? $cCatD->id : 0;
		}

		if ($catIdC)
		{
			$form->loadFile('user/client');

			$form->setFieldAttribute('org_certificate', 'recordId', $registry->get('client.id'), 'client');

			if (!$this->helper->access->isSubscribed())
			{
				$form->setFieldAttribute('authorised', 'readonly', 'true', 'client');
				$form->setFieldAttribute('credit_limit', 'readonly', 'true', 'client');
			}
			else
			{
				if (!$config->get('allow_client_authorised_users'))
				{
					$form->removeField('authorised', 'client');
				}

				if (!$config->get('allow_credit_limit'))
				{
					$form->removeField('credit_limit', 'client');
				}
			}

			$form->setFieldAttribute('account_number', 'userId', $userId, 'client');
		}

		if ($catIdS)
		{
			$form->loadFile('user/seller');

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

			if (!$config->get('multi_seller'))
			{
				$form->removeField('commission', 'seller');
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
			$form->loadFile('user/manufacturer', true);

			$form->setFieldAttribute('logo', 'recordId', $registry->get('manufacturer.id'), 'manufacturer');
		}

		if ($catIdF)
		{
			$form->loadFile('user/staff');
		}

		if (!$isNew)
		{
			$form->loadFile('user/address');
		}

		$form->setFieldAttribute('avatar', 'recordId', $userId);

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

		$sellerAddnInfo = ArrayHelper::getValue($data, 'seller_additional_info');

		unset($data['custom_profile'], $data['profile'], $data['manufacturer'], $data['seller'], $data['seller_additional_info'], $data['staff'], $data['client']);

		$isNew = empty($data['id']);

		if ($isNew)
		{
			if (empty($data['username']))
			{
				$data['username'] = empty($data['email']) ? $profile['mobile'] : $data['email'];
			}

			if (empty($data['email']))
			{
				$data['email'] = 'placeholder_' . time() . rand(0, 999) . '@email.com';
			}
		}

		$user  = $this->saveUser($data);

		if (!($user instanceof JUser))
		{
			return false;
		}

		// Set up profile and all for the user just saved
		$profile['state'] = $user->block ? 0 : 1;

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
			$seller['user_id'] = $user->id;

			$locations = ArrayHelper::getValue($seller, 'shipping_geo', array(), 'array');
			$locations = explode(',', implode(',', $locations));

			if (isset($seller['commission']))
			{
				$commissions = $seller['commission'];

				unset($seller['commission']);
			}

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

			if (!empty($commissions))
			{
				$this->helper->seller->setCommissions($user->id, $commissions);
			}

			$user->set('seller_category_id', $seller['category_id']);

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
			$accNum = !empty($client['account_number']) ? $client['account_number'] : null;

			if ($accNum && !UserHelper::isAccountNumberUnique($accNum, $user->id))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_FIELDS_ACCOUNTNUMBER_ERROR_ACCOUNT_NUMBER_EXISTS'));
			}

			$client['user_id'] = $user->id;

			$authorised = ArrayHelper::getValue($client, 'authorised', array(), 'array');
			$authorised = $this->helper->core->skew2dArray($authorised);

			unset($client['authorised']);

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

			$cAuth = array();

			foreach ($authorised as $auth_one)
			{
				$auth_one['isNew'] = false;

				if (empty($auth_one['id']))
				{
					$temp = $auth_one;

					$temp['username'] = $temp['email'];

					try
					{
						$xUid = $this->helper->user->loadResult(array('email' => $temp['email']));

						if ($xUid)
						{
							$auth_one['id'] = $xUid;
						}
						else
						{
							unset($temp['id']);

							$cAuthU = $this->helper->user->autoRegister(new Registry($temp));

							$auth_one['isNew'] = true;
							$auth_one['id']    = $cAuthU->id;
						}
					}
					catch (Exception $e)
					{
						JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
					}
				}

				if ($auth_one['id'])
				{
					$cAuth[] = $auth_one;
				}
			}

			$this->helper->client->setAuthorised($user->id, $cAuth);
			$user->set('client_category_id', $client['category_id']);
		}
		else
		{
			// Remove from existing
			$this->helper->user->removeAccount($user->id, 'client');
		}

		$user->set('profile', $profile);

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.user', $user, $isNew));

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

			if (!$data['block'] && $user->block)
			{
				$data['activation'] = '';
				$data['activate']   = 0;
			}
			else
			{
				// We need to slient to avoid resendnig emails
				$data['silent'] = 1;
			}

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

		if (!$visible->get('username'))
		{
			$form->removeField('username');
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

		if (!$visible->get('account_number', true))
		{
			$form->removeField('account_number', 'client');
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

		return $params ? $params->get('admin') : null;
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   1.0.0
	 */
	protected function canDelete($record)
	{
		return $this->helper->access->check('user.delete');
	}

	/**
	 * Saves the manually set order of records.
	 *
	 * @param   array    $pks    An array of primary key ids.
	 * @param   integer  $order  +1 or -1
	 *
	 * @return  boolean|\JException  Boolean true on success, false on failure, or \JException if no items are selected
	 *
	 * @since   1.6
	 */
	public function saveorder($pks = array(), $order = null)
	{
		$table          = $this->getTable('Profile');
		$tableClassName = get_class($table);
		$contentType    = new \JUcmType;
		$type           = $contentType->getTypeByTable($tableClassName);
		$tagsObserver   = $table->getObserverOfClass('\JTableObserverTags');
		$conditions     = array();

		if (empty($pks))
		{
			return \JError::raiseWarning(500, \JText::_($this->text_prefix . '_ERROR_NO_ITEMS_SELECTED'));
		}

		$orderingField = $table->getColumnAlias('ordering');

		// Update ordering values
		foreach ($pks as $i => $pk)
		{
			$table->load(array('user_id' => (int) $pk));

			// Access checks.
			if (!$this->canEditState($table))
			{
				// Prune items that you can't change.
				unset($pks[$i]);

				\JLog::add(\JText::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), \JLog::WARNING, 'jerror');
			}
			elseif ($table->$orderingField != $order[$i])
			{
				$table->$orderingField = $order[$i];

				if ($type)
				{
					$this->createTagsHelper($tagsObserver, $type, $pk, $type->type_alias, $table);
				}

				if (!$table->store())
				{
					$this->setError($table->getError());

					return false;
				}

				// Remember to reorder within position and client_id
				$condition = $this->getReorderConditions($table);
				$found     = false;

				foreach ($conditions as $cond)
				{
					if ($cond[1] == $condition)
					{
						$found = true;
						break;
					}
				}

				if (!$found)
				{
					$key          = $table->getKeyName();
					$conditions[] = array($table->$key, $condition);
				}
			}
		}

		// Execute reorder for each category.
		if ($conditions)
		{
			foreach ($conditions as $cond)
			{
				$table->load($cond[0]);
				$table->reorder($cond[1]);
			}
		}
		else
		{
			$table->reorder();
		}

		// Clear the component's cache
		$this->cleanCache();

		return true;
	}

	/**
	 * Method to change the published state of one or more records.
	 *
	 * @param   array    &$pks   A list of the primary keys to change.
	 * @param   integer  $value  The value of the published state.
	 *
	 * @return  boolean  True on success.
	 *
	 * @since   1.0.0
	 */
	public function publish(&$pks, $value = 1)
	{
		$me  = JFactory::getUser();

		if (in_array($me->id, $pks))
		{
			$pks = array_diff($pks, array($me->id));

			$this->app->enqueueMessage(JText::plural('COM_SELLACIOUS_USERS_OWN_PROFILE_UNPUBLISH_WARNING', $me->name), 'warning');
		}

		$published = parent::publish($pks, $value);

		if ($published && count($pks))
		{
			$query = $this->_db->getQuery(true);
			$query->update('#__sellacious_profiles')
				->set('state = ' . ($value == 1 ? 1 : 0))
				->where('user_id IN (' . implode(', ', $pks) . ')');

			try
			{
				$this->_db->setQuery($query)->execute();
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}

		return $published;
	}

	/**
	 * Method to perform batch operations on an item or a set of items.
	 *
	 * @param   array  $commands  An array of commands to perform.
	 * @param   array  $pks       An array of item ids.
	 * @param   array  $contexts  An array of item contexts.
	 *
	 * @return  boolean  Returns true on success, false on failure.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function batch($commands, $pks, $contexts)
	{
		$action = ArrayHelper::getValue($commands, 'action', 0, 'int');

		switch ($action)
		{
			case '1':
			case '-1':
				$usergroup = ArrayHelper::getValue($commands, 'usergroup', 0, 'int');
				$category  = ArrayHelper::getValue($commands, 'category', 0, 'int');
				$filter    = ArrayHelper::getValue($commands, 'filter', 0, 'int');

				$this->startCategoryUpdateProcessInUserGroup($usergroup, $category, $action, $filter);

				break;
			case '2':
				$targetMfrId = ArrayHelper::getValue($commands, 'target_manufacturer', 0, 'int');

				$this->startManufacturerProductsTrasfer($pks, $targetMfrId);

				break;
			default:
				throw new Exception(JText::_('COM_SELLACIOUS_USER_BATCH_ERROR_INVALID_ACTION'));
		}

		$this->cleanCache();

		return true;
	}

	/**
	 * Method to perform category update operations on user group
	 *
	 * @param   int  $usergroup  The user group id
	 * @param   int  $category   The target category id
	 * @param   int  $action     Whether to attach or detach category. -1 to detach and 1 to attach
	 * @param   int  $filter     Any filter that needs to be applied in given action
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	protected function startCategoryUpdateProcessInUserGroup($usergroup, $category, $action, $filter)
	{
		if (!$usergroup)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_USER_BATCH_ERROR_INVALID_USERGROUP'));
		}

		$pks = JAccess::getUsersByGroup($usergroup);

		if (count($pks))
		{
			$roles = UserHelper::getRoles();
			$type  = $this->helper->category->loadResult(array('id' => (int) $category, 'list.select' => 'a.type'));

			if (!array_key_exists($type, $roles))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_USER_BATCH_ERROR_INVALID_CATEGORY'));
			}

			if ($action == -1)
			{
				// Only existing can be removed, intersect to optimize
				$eks = UserHelper::getUsersByGroup($category, false);
				$pks = array_intersect($pks, $eks);
			}
			elseif ($filter == 1)
			{
				// Filter for Add action: 1 = Unassigned only, 2 = All
				$eks = UserHelper::getUsersByRole($type, false);
				$pks = array_diff($pks, $eks);
			}

			foreach ($pks as $i => $pk)
			{
				if ($action == 1)
				{
					$this->helper->profile->create($pk);
				}

				$table = $this->getTable($type);
				$table->load(array('user_id' => $pk));

				if (!$table->get('id'))
				{
					$table->set('user_id', $pk);
					$table->set('state', 1);
				}

				$table->set('category_id', $action == 1 ? $category : 0);

				$table->check();
				$table->store();

				$this->state->set('user.batch.count', $i + 1);
			}
		}
	}

	/**
	 * Start manufacturer's product transfer process
	 *
	 * @param   array  $selectedMfrs  The list of selected manufacturers' ids to process
	 * @param   int    $targetMfrId   The target manufacturer id to which products will be transfered
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	protected function startManufacturerProductsTrasfer($selectedMfrs, $targetMfrId)
	{
		if (!count($selectedMfrs))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_USERS_BATCH_ACTIONS_SELECT_ITEMS'));
		}

		$targetManufacturer = $this->helper->manufacturer->loadObject(array('user_id' => $targetMfrId));

		if (!$targetManufacturer)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_USER_BATCH_ERROR_INVALID_MANUFACTURER'));
		}

		$allMfrs       = UserHelper::getUsersByRole('manufacturer', false);
		$mfrsToProcess = array_diff(array_intersect($selectedMfrs, $allMfrs), [$targetMfrId]);

		$transferredTotal = $this->transferProductsToManufacturer($mfrsToProcess, $targetMfrId);

		ManufacturerRole::refreshProductCount();

		$this->app->enqueueMessage(JText::plural('COM_SELLACIOUS_USER_BATCH_ACTION_TRANSFER_PRODUCTS_N', $transferredTotal, $targetManufacturer->title));
		$this->app->enqueueMessage(JText::plural('COM_SELLACIOUS_USER_BATCH_ACTION_TRANSFER_PRODUCTS_MFR_DISABLED_N', count($mfrsToProcess)));

		$this->setProfileState($mfrsToProcess, 0, 'manufacturer');

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onManufacturerProductsTransfer', array('com_sellacious.user', $mfrsToProcess, $targetManufacturer));
	}

	/**
	 * Transfer products of manufacturers to target manufacturer
	 *
	 * @param   array  $fromIds  The manufacturers' ids from which to transfer products
	 * @param   int    $toId     Target manufacturer id to whom products will be transferred
	 *
	 * @return  integer
	 *
	 * @since   2.4.2
	 */
	protected function transferProductsToManufacturer($fromIds, $toId)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->update('#__sellacious_products')
			->set('manufacturer_id = ' . $dbo->q($toId))
			->where('state = 1')
			->where('manufacturer_id IN (' . implode(',', $dbo->q($fromIds)) . ')');

		$dbo->setQuery($query)->execute();

		return $dbo->getAffectedRows();
	}

	/**
	 * This method sends a reminder email for given non-activated users.
	 *
	 * @param   array  $pks  A list of the primary keys.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function resendActivationMail($pks)
	{
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => 'user_activation.self'));

		if ($table->get('state'))
		{
			$users = $this->getInactiveUsersInfo($pks);

			foreach ($users as $user)
			{
				$this->addUserMail($table, $user);
			}
		}
	}

	/**
	 * Send the email for the given user object using given email template object
	 *
	 * @param   JTable  $template  The template table object
	 * @param   object  $user      The user object
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	protected function addUserMail($template, $user)
	{
		$base = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$link = JRoute::_('index.php?option=com_users&task=registration.activate&token=' . $user->activation);

		$link = str_replace(JUri::base(true), JUri::root(true), $link);

		$emailParams = $this->helper->config->getEmailParams();

		$replacements = array(
			'sitename'          => JFactory::getConfig()->get('sitename'),
			'site_url'          => rtrim(JUri::root(), '/'),
			'email_header'      => $emailParams->get('header', ''),
			'email_footer'      => $emailParams->get('footer', ''),
			'activation_link'   => rtrim($base, '/') . $link,
			'full_name'         => $user->name,
			'email_address'     => $user->email,
			'registration_date' => JHtml::_('date', $user->registerDate, 'F d, Y h:i A T'),
			'days_passed'       => $user->days,
		);

		$recipients = explode(',', $template->get('recipients'));

		if ($template->get('send_actual_recipient'))
		{
			array_unshift($recipients, $user->email);
		}

		CommunicationHelper::addMailToQueue($template, $replacements, $recipients);
	}

	/**
	 * Get a list of users that have not yet activated their account
	 *
	 * @param   array    $pks   A list of the primary keys.
	 *
	 * @return  array
	 *
	 * @since   1.6.0
	 */
	protected function getInactiveUsersInfo($pks)
	{
		$users = array();
		$today = JHtml::_('date', 'now', 'Y-m-d');

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.name, a.username, a.email, a.block, a.registerDate, a.activation')
			->select('datediff(' .$db->q($today) . ', a.registerDate) as days')
			->from($db->qn('#__users', 'a'))
			->where('a.block = 1')
			->where('id IN (' . implode(', ', $pks) . ')')
			->where('a.activation != ' . $db->q(''));

		$db->setQuery($query);

		if ($results = $db->loadObjectList())
		{
			foreach ($results as $result)
			{
				$users[$result->id] = $result;
			}
		}

		return array_values($users);
	}

	/**
	 * This method sends a password reset email for given users.
	 *
	 * @param   array    $pks   A list of the primary keys.
	 *
	 * @return  mixed  JException | boolean
	 *
	 * @since   1.6.0
	 */
	public function processResetPasswordRequest($pks)
	{
		$table = JTable::getInstance('EmailTemplate', 'SellaciousTable');
		$table->load(array('context' => 'password_reset.self'));

		if ($table->get('state'))
		{
			foreach ($pks as $pk)
			{
				// Get the user object.
				$user = JUser::getInstance($pk);

				// Set the confirmation token.
				$token = JApplicationHelper::getHash(JUserHelper::genRandomPassword());
				$hashedToken = JUserHelper::hashPassword($token);

				$user->activation = $hashedToken;

				// No activation emails
				$user->set('silent', true);

				// Save the user to the database.
				if (!$user->save(true))
				{
					return new JException(JText::sprintf('COM_USERS_USER_SAVE_FAILED', $user->getError()), 500);
				}

				$this->addPasswordResetUserMail($table, $user, $token);
			}
		}
		return true;
	}

	/**
	 * Send the email for the given user object using given email template object
	 *
	 * @param   JTable  $template  The template table object
	 * @param   object  $user      The user object
	 * @param   string  $token     New Generated token
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	protected function addPasswordResetUserMail($template, $user, $token)
	{
		// Assemble the password reset confirmation link.
		$base = JUri::getInstance()->toString(array('scheme', 'user', 'pass', 'host', 'port'));
		$link = JRoute::_('index.php?option=com_users&view=reset&layout=confirm&token=' . $token);
		$link = str_replace(JUri::base(true), JUri::root(true), $link);

		$emailParams = $this->helper->config->getEmailParams();

		$replacements = array(
			'sitename'          => JFactory::getConfig()->get('sitename'),
			'site_url'          => rtrim(JUri::root(), '/'),
			'email_header'      => $emailParams->get('header', ''),
			'email_footer'      => $emailParams->get('footer', ''),
			'verification_code' => $token,
			'verification_url'  => rtrim($base, '/') . $link,
			'full_name'         => $user->name,
			'email_address'     => $user->email,
			'registration_date' => JHtml::_('date', $user->registerDate, 'F d, Y h:i A T'),
		);

		$recipients = explode(',', $template->get('recipients'));

		if ($template->get('send_actual_recipient'))
		{
			array_unshift($recipients, $user->email);
		}

		CommunicationHelper::addMailToQueue($template, $replacements, $recipients);
	}

	/**
	 * Ajax query suggestion list
	 *
	 * @param   string  $key             Searched key
	 * @param   array   $ids             The preselected Ids
	 * @param   string  $type            Type of user
	 * @param   array   $offset          Search result list offset and Max number of result items to return
	 * @param   array   $defaultOptions  Default options
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function suggest($key, $ids = null, $type = '', $offset = null, $defaultOptions = null)
	{
		$items = array();

		if (!$type && !$ids)
		{
			return $items;
		}

		if ($type == 'seller')
		{
			$items = $this->helper->seller->getSuggestions($key, $ids, $offset, $defaultOptions);
		}

		// TODO: other usertypes

		return $items;
	}

	/**
	 * Set visibility status of user profile
	 *
	 * @param   array   $pks
	 * @param   int     $value
	 * @param   string  $type
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setProfileState($pks, $value, $type)
	{
		try
		{
			$tableName = $this->helper->user->getTable($type)->getTableName();
			$query     = $this->_db->getQuery(true);

			$query->update($tableName)
				->set('state = ' . ($value == 1 ? 1 : 0))
				->where('user_id IN (' . implode(', ', $pks) . ')');

			$this->_db->setQuery($query)->execute();

			EventHelper::trigger('onContentChangeState', array('context' => 'com_sellacious.user', 'pks' => $pks, 'value' => $value));

			return true;
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return false;
	}
}
