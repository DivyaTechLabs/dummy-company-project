<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('JPATH_PLATFORM') or die;

use Joomla\Registry\Registry;
use Sellacious\Access\Access;
use Sellacious\Access\AccessHelper;
use Sellacious\Access\Rule;
use Sellacious\Access\Rules;
use Sellacious\Config\ConfigHelper;
use Sellacious\CustomField\Migration\CategoryCustomFieldMigration;
use Sellacious\Marketplace\CrossReference\RelatedGroupMigration;
use Sellacious\Shipping\Migration\ShipmentLogMigration;
use Sellacious\Shipping\Migration\ShippingParamMigration;
use Sellacious\User\UserGroupHelper;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;

/**
 * Class pkg_sellacious_extendedInstallerScript
 *
 * @since   1.0.0
 */
class pkg_sellacious_extendedInstallerScript
{
	/**
	 * Current version of package before update
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $version;

	/**
	 * Method to run before an install/update/uninstall method.
	 * Used to warn user that core package needs to be installed first before installing this one.
	 *
	 * @param   string                    $type
	 * @param   JInstallerAdapterPackage  $installer
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function preFlight($type, $installer)
	{
		// Todo: Detect existing installation and active backoffice directory when in update routine
		if ($type == 'install')
		{
			$table = JTable::getInstance('Extension');

			if (!$table->load(array('type' => 'component', 'element' => 'com_sellacious')))
			{
				$message = 'You need to install <strong>Sellacious Core Package first</strong>. ' .
					'You can <a target="_blank" href="https://extensions.joomla.org/extension/sellacious">download it from JED</a> for FREE!';

				throw new RuntimeException($message);
			}
		}
		elseif ($type == 'update')
		{
			$this->version = $this->getVersion();
		}
	}

	/**
	 * Method to run after an install/update/uninstall method
	 *
	 * @param   string                    $type
	 * @param   JInstallerAdapterPackage  $installer
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function postFlight($type, $installer)
	{
		// Delete the old version files
		if ($type == 'update')
		{
			$this->cleanupOldFiles();
			$this->enablePlugins();
			$this->fixPermissions();

			$this->updateRules();
			$this->updateRules('shippingrule');
			$this->updateRules('coupon');

			if ($this->version && version_compare($this->version, '1.7.3', '='))
			{
				$this->updateSellerTimingsConfig();
				$this->updateSellerCategories();
			}

			if ($this->version && version_compare($this->version, '2.4.0', '<'))
			{
				$this->createRmaRequests();
				$this->rebuildFields();
				$this->migrateCategoryFooterDesc();

				// Migrate old related products data into new related product group tables
				RelatedGroupMigration::execute();

				// Migrate old custom fields into new category fields table
				CategoryCustomFieldMigration::execute();

				// Migrate old shipping params into new shipping params structure in orders table
				ShippingParamMigration::execute();

				// Migrate old shipment logs with shipping params included in order status table
				ShipmentLogMigration::execute();
			}

			if ($this->version && version_compare($this->version, '2.4.2', '<'))
			{
				ManufacturerRole::generateAliases();
			}

			if ($this->version && version_compare($this->version, '2.5.3', '<'))
			{
				SellerRole::generateAliases();
			}

			$this->updatePayMethodModes();
		}
		elseif ($type == 'install')
		{
			$this->setupUserGroups();
			$this->enablePlugins(true);
			$this->rebuildFields();
		}
	}

	/**
	 * Create RMA requests for each return/exchange requests in the system
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function createRmaRequests()
	{
		$helper         = SellaciousHelper::getInstance();
		$returnPlaced   = $helper->order->getStatusId('return_placed', true, 'order.physical');
		$returned       = $helper->order->getStatusId('returned', false, 'order.physical');
		$exchanged      = $helper->order->getStatusId('exchanged', false, 'order.physical');
		$exchangePlaced = $helper->order->getStatusId('exchange_placed', true, 'order.physical');

		$db       = JFactory::getDbo();
		$reqTable = SellaciousTable::getInstance('RmaRequest');
		$query    = $db->getQuery(true);

		$query->select('a.order_id, a.item_uid, a.status, a.created, a.created_by')
			->from($db->qn('#__sellacious_order_status', 'a'))
			->join('inner', $db->qn('#__sellacious_orders', 'b') . ' ON b.id = a.order_id')
			->join('left', $db->qn($reqTable->getTableName(), 'c') . ' ON c.order_id = a.order_id AND c.item_uid = a.item_uid')
			->where('a.status IN (' . $returnPlaced . ',' . $exchangePlaced . ') and a.item_uid IS NOT NULL AND c.id IS NULL')
			->group('a.id');

		$db->setQuery($query);

		$results = $db->loadObjectList();

		foreach ($results as $result)
		{
			$context = $result->status == $returnPlaced ? 'order.item.return' : 'order.item.exchange';

			$orderId = $result->order_id;
			$itemUid = $result->item_uid;
			$userId  = $result->created_by;
			$date    = JFactory::getDate($result->created);

			// We have to assume older approved return requests were processed and refunded
			$finalOrderStatus = $helper->order->getStatus($orderId, $itemUid);
			$orderStatusId    = (int) $finalOrderStatus->id;
			$refundStatus     = ($context == 'order.item.return' && $finalOrderStatus->s_id == $returned) ? 1 : 0;
			$requestStatus    = ($finalOrderStatus->s_id == $returned || $finalOrderStatus->s_id == $exchanged) ? 1 : -1;

			$reqData = array(
				'context'                 => $context,
				'order_id'                => $orderId,
				'item_uid'                => $itemUid,
				'order_status_id'         => $orderStatusId,
				'request_status'          => $requestStatus,
				'refund_to_source_status' => $refundStatus,
				'created'                 => $date->toSql(),
				'created_by'              => $userId,
			);

			$helper->rmaRequest->createRequest($reqData, $orderId);
		}
	}

	/**
	 * Update is_live column in payment methods for which its pending
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function updatePayMethodModes()
	{
		$db     = JFactory::getDbo();
		$helper = SellaciousHelper::getInstance();
		$table  = SellaciousTable::getInstance('PaymentMethod');
		$query  = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn($table->getTableName(), 'a'))
			->where('a.is_live = -1');

		$db->setQuery($query);

		$payMethodIds = $db->loadColumn();

		foreach ($payMethodIds as $id)
		{
			try
			{
				$helper->paymentMethod->restoreMode($id);
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}
	}

	/**
	 * Method to update Rules (Shop, Shipping, Coupons)
	 *
	 * @param   string  $type  The Rule type
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.2
	 */
	protected function updateRules($type = 'shoprule')
	{
		$db     = JFactory::getDbo();
		$helper = SellaciousHelper::getInstance();

		// Set Filter products to new table
		$query = $db->getQuery(true);
		$query->select('a.id, a.params')->from($db->qn('#__sellacious_' . $type . 's', 'a'));

		$db->setQuery($query);

		$rules = $db->loadObjectList();

		if (!empty($rules))
		{
			foreach ($rules as $rule)
			{
				$params = new Registry($rule->params);
				$filter = $params->extract('product');

				if ($filter)
				{
					$product_filter = $filter->get('products', null);
					$product_filter = is_array($product_filter) ? $product_filter : explode(',', $product_filter);
					$product_filter = array_filter($product_filter);

					$helper->product->setRuleProducts($rule->id, $type, $product_filter);
				}
			}
		}
	}

	/**
	 * Enable all plugins installed with sellacious packages
	 *
	 * @param   bool  $all  Whether to enable all plugins or just the isnew="true" marked ones.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	protected function enablePlugins($all = false)
	{
		$fileNames[] = JPATH_MANIFESTS . '/packages/pkg_sellacious_extended.xml';

		foreach ($fileNames as $filename)
		{
			if (file_exists($filename))
			{
				$manifest = simplexml_load_file($filename);

				if ($manifest instanceof SimpleXMLElement)
				{
					$plugins = $manifest->xpath('/extension/files[@folder="extensions"]/file[@type="plugin"]');
					$enabled = 0;

					foreach ($plugins as $plugin)
					{
						if ($all || (string) $plugin['isnew'] == 'true')
						{
							$keys = array(
								'type'    => (string) $plugin['type'],
								'folder'  => (string) $plugin['group'],
								'element' => (string) $plugin['id'],
							);

							$extension = JTable::getInstance('Extension');

							if ($extension->load($keys))
							{
								$extension->set('enabled', 1);
								$enabled += $extension->store();
							}
						}
					}
				}
			}
		}
	}

	/**
	 * Delete the files which existed in earlier versions but not in this version
	 *
	 * @return  void
	 *
	 * @since   1.5.2
	 */
	protected function cleanupOldFiles()
	{
		$files = array(
			'__DELETED_FILES__'
		);

		foreach ($files as $file)
		{
			JFile::delete(JPATH_ROOT . '/' . $file);
		}
	}

	/**
	 * Setup user groups and their default permissions as required by sellacious upon first install.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	protected function setupUserGroups()
	{
		jimport('sellacious.loader');

		if (class_exists('SellaciousHelper'))
		{
			$me       = JFactory::getUser();
			$helper   = SellaciousHelper::getInstance();
			$category = $helper->category->getDefault('seller', 'a.id');
			$seller   = array(
				'user_id'     => $me->id,
				'category_id' => $category ? $category->id : 0,
				'title'       => $me->name,
				'code'        => strtoupper($me->username),
			);

			// We may want to skip this if the default seller account is already set up.
			$helper->profile->create($me->id);
			$helper->user->addAccount($seller, 'seller');
			$config = ConfigHelper::getInstance('com_sellacious');

			$config->set('default_seller', $me->id);

			$config->store();

			$groups = UserGroupHelper::getAll();

			foreach ($groups as $group)
			{
				AccessHelper::setDefaultAccess($group->id);
			}
		}
	}

	/**
	 * Fix and Merge all old permissions to new permissions
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function fixPermissions()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		try
		{
			$query->select('rules')->from('#__sellacious_permissions')->where('name = ' . $db->q('com_sellacious'));

			$rules = $db->setQuery($query)->loadResult();

			if (strlen($rules) <= 10)
			{
				$this->processRules(JPATH_SITE . '/sellacious/access.xml');
				$this->processRules(JPATH_SITE . '/sellacious/components/com_sellacious/access.xml', 'com_sellacious');
			}
		}
		catch (Exception $e)
		{
			// Just in case the table could not be read, ignore and skip!
		}
	}

	/**
	 * Process rules for import from legacy permissions to new permissions
	 *
	 * @param   string  $file   Path to manifest
	 * @param   string  $asset  Asset name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processRules($file, $asset = null)
	{
		$db      = JFactory::getDbo();
		$xpath   = "/access/section[@name='component']/actions/";
		$actions = Access::getActionsFromFile($file, $xpath);

		$query = $db->getQuery(true);

		$query->select('a.id, a.type, a.usergroups')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.state = 1 AND a.level > 0');

		$categories = $db->setQuery($query)->loadObjectList();

		$rules = new Rules;

		foreach ($actions as $action)
		{
			$rule       = new Rule(array());
			$actionName = $action->name;

			foreach ($categories as $category)
			{
				$userGroups = json_decode($category->usergroups, 1) ?: array();

				foreach ($userGroups as $userGroup)
				{
					$allow = JAccess::checkGroup($userGroup, $actionName, 'com_sellacious');

					if ($allow !== null)
					{
						$rule->mergeIdentity($category->id, $allow);
					}
				}
			}

			$rules->mergeAction($actionName, $rule->getData());
		}

		AccessHelper::saveRules($rules, $asset);
	}

	/**
	 * Method to extension version
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getVersion()
	{
		$extension = JTable::getInstance('Extension');
		$extension->load(array('element' => 'pkg_sellacious_extended', 'type' => 'package'));

		$mCache   = $extension->get('manifest_cache');
		$mCache   = new Registry($mCache);

		return $mCache->get('version');
	}

	/**
	 * Update Sellacious Seller Timings config
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function updateSellerTimingsConfig()
	{
		$hyperlocal = ConfigHelper::getInstance('plg_system_sellacioushyperlocal');
		$delivery   = ConfigHelper::getInstance('com_sellacious');

		// Update delivery config with previous values from hyperlocal
		$delivery->set('show_store_availability', $hyperlocal->get('show_store_availability', 1));
		$delivery->set('show_delivery_availability', $hyperlocal->get('show_delivery_availability', 1));
		$delivery->set('show_pickup_availability', $hyperlocal->get('show_pickup_availability', 1));
		$delivery->set('show_store_timings', $hyperlocal->get('show_store_timings', 1));
		$delivery->set('show_delivery_timings', $hyperlocal->get('show_delivery_timings', 1));
		$delivery->set('show_pickup_timings', $hyperlocal->get('show_pickup_timings', 1));
		$delivery->set('delivery_time_selection', $hyperlocal->get('delivery_time_selection', 0));

		$delivery->store();
	}

	/**
	 * Method to update seller categories with updated parameters
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function updateSellerCategories()
	{
		JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.type = ' . $db->q('seller'));

		$db->setQuery($query);

		$catIds = $db->loadColumn();

		if ($catIds)
		{
			foreach ($catIds as $catId)
			{
				$category = SellaciousTable::getInstance('Category');
				$category->load($catId);

				$params        = new Registry($category->get('params'));
				$profileFields = $params->extract('profile_fields');

				if (!$profileFields)
				{
					$profileFields = new Registry;
				}

				$storeTimings    = (int) $params->get('seller.store_timings', 0);
				$deliveryTimings = (int) $params->get('seller.delivery_timings', 0);
				$pickupTimings   = (int) $params->get('seller.pickup_timings', 0);

				$profileFields->set('profile|seller.store_timings', $storeTimings, '|');
				$profileFields->set('profile|seller.delivery_timings', $deliveryTimings, '|');
				$profileFields->set('profile|seller.pickup_timings', $pickupTimings, '|');
				$profileFields->set('admin|seller.store_timings', $storeTimings, '|');
				$profileFields->set('admin|seller.delivery_timings', $deliveryTimings, '|');
				$profileFields->set('admin|seller.pickup_timings', $pickupTimings, '|');

				$params->set('profile_fields', $profileFields->toString());

				$category->set('params', $params->toString());
				$category->check();
				$category->store();
			}
		}
	}

	/**
	 * Method to rebuild all the sellacious field attributes. It is used to set the right hierarchy of all fields
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function rebuildFields()
	{
		/** @var SellaciousTableField $table */
		$table = SellaciousTable::getInstance('Field');
		$table->rebuild();
	}

	/**
	 * Method to migrate datasheet category footer description to core new longtext table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function migrateCategoryFooterDesc()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.params')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('a.params LIKE ' . $db->q('{%category_footer_description%}'));

		$categories  = $db->setQuery($query)->getIterator();
		$insertBatch = [];

		foreach ($categories as $category)
		{
			$params = new Registry($category->params);

			$categoryFooterDescription = $params->get('datasheet.category_footer_description', '');

			if (strlen($categoryFooterDescription))
			{
				$insertBatch[] = [
					'categories',
					$category->id,
					'category_footer_description',
					$categoryFooterDescription,
					1,
					JFactory::getDate()->toSql(),
					0
				];

				$params->remove('datasheet.category_footer_description');

				$this->updateCategoryParams($category->id, $params->toString());
			}

			if (count($insertBatch) > 1000)
			{
				$this->insertCategoryFooterDesc($insertBatch);
				$insertBatch = [];
			}
		}

		$this->insertCategoryFooterDesc($insertBatch);
	}

	/**
	 * Method to insert category footer description data in longtext table
	 *
	 * @param   array  $insertBatch  Records to be inserted in #__sellacious_longtexts table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function insertCategoryFooterDesc($insertBatch)
	{
		if (count($insertBatch) > 0)
		{
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->insert('#__sellacious_longtexts')
				->columns($db->qn(['table_name', 'record_id', 'field_name', 'contents', 'state', 'created', 'created_by']));

			foreach ($insertBatch as $row)
			{
				$query->values(implode(',', $db->q($row)));
			}

			$db->setQuery($query)->execute();
		}
	}

	/**
	 * Method to update the params of categories table
	 *
	 * @param   integer  $categoryId  The id of the category to be updated
	 * @param   string   $param       The content of params
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function updateCategoryParams($categoryId, $param)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->update($db->qn('#__sellacious_categories', 'a'))
			->set($db->qn('a.params') . '=' . $db->q($param))
			->where('a.id = ' . $categoryId);

		$db->setQuery($query)->execute();
	}
}
