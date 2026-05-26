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

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\Access;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('JPATH_PLATFORM') or die;

/**
 * This is a workaround against the php time limit which causes installation to stop abruptly.
 * This is so far observed only on windows platform, but can occur anywhere.
 *
 * We should fix the issue soon as why the simple install sql is taking so much time.
 */
set_time_limit(600);

/**
 * @package   Sellacious
 *
 * @since     1.4.4
 */
class com_sellaciousInstallerScript
{
	/**
	 * @var  string
	 *
	 * @since   1.5.0
	 */
	protected $version;

	/**
	 * Current version of extension before update
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $current_version;

	/**
	 * Data from the current version before update
	 *
	 * @var  array
	 *
	 * @since   2.4.0
	 */
	protected $oldData = array();

	/**
	 * Method to run before process start
	 *
	 * @param   string                    $route
	 * @param   JInstallerAdapterPackage  $installer
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.4
	 */
	public function preflight($route, $installer)
	{
		if ($route == 'update')
		{
			/** @var  JTableExtension $extension */
			$extension = JTable::getInstance('Extension');

			$extension->load(array('element' => 'com_sellacious', 'type' => 'component', 'client_id' => 1));

			if ($extension->get('extension_id'))
			{
				$this->current_version = $this->getCurrentVersion($extension);
				$this->version         = $this->fixVersion($extension);

				if ($this->current_version && version_compare($this->current_version, '1.7.3', '='))
				{
					$this->oldData['seller_hyperlocal'] = $this->getSellerHyperlocalData();
				}
			}
		}
	}

	/**
	 * Method to run after process finish
	 *
	 * @param   string                    $route
	 * @param   JInstallerAdapterPackage  $installer
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	public function postflight($route, $installer)
	{
		if ($route == 'update')
		{
			if ($this->version && version_compare($this->version, '1.5.0', '<'))
			{
				$this->fixFields();
				$this->fixTransactions();
			}
			elseif ($this->version && version_compare($this->version, '1.7.0', '<'))
			{
				$this->updateConfig();
			}
			elseif ($this->current_version && version_compare($this->current_version, '2.4.0', '<'))
			{
				$this->updateZipCodesToFreeTexts();
				$this->updateTransactionPermissions();
				$this->updateShowHideOrderColumnsConfig();
				$this->removeInvalidCategoryParams();

				$config = ConfigHelper::getInstance('com_sellacious');

				$allowedImgExt        = $config->get('allowed_image_extensions');
				$allowedAttachmentExt = $config->get('allowed_attachment_extensions');

				if (!isset($allowedImgExt))
				{
					$config->set('allowed_image_extensions', 'jpg,jpeg,png,gif,webp,svg');

					$config->store();
				}

				if (!isset($allowedAttachmentExt))
				{
					$config->set('allowed_attachment_extensions', 'webm,jpg,png,jpeg,gif,doc,docx,csv,xls,xlsx,ppt,pptx,pdf,pdfx,txt');

					$config->store();
				}
			}
			elseif ($this->current_version && version_compare($this->current_version, '1.7.3', '='))
			{
				$this->updateSellerProfiles();
			}
			elseif ($this->version && version_compare($this->version, '2.4.0', '<'))
			{
				$config = ConfigHelper::getInstance('com_sellacious');

				$config->set('productmedia_extensions', 'xlsx,docx,zip,tar.gz,mp3,pdf,jpg,png,gif,webp,webm,avi,mpg,dat,doc,xls,csv');
				$config->set('allowed_image_extensions', 'jpg,jpeg,png,gif,webp,svg');
				$config->set('allowed_attachment_extensions', 'webm,jpg,png,jpeg,gif,doc,docx,csv,xls,xlsx,ppt,pptx,pdf,pdfx,txt');

				$config->store();
			}
			elseif ($this->version && version_compare($this->version, '2.4.3', '<'))
			{
				$this->migrateRandomStockSettingsToCore();

				$this->enableValueSortingForTextAttributes();

				$this->updateConfig();

				$this->migrateProductAttachmentToDatasheet();
			}
			elseif ($this->version && version_compare($this->version, '2.4.6', '<'))
			{
				$this->updateConfig();

				$this->migrateProductAttachmentToDatasheet();
			}
		}
	}

	/**
	 * Method to update Config settings
	 *
	 * @throws  \Exception
	 *
	 * @since   1.7.0
	 */
	protected function updateConfig()
	{
		// Update Product Edit Fields Setting
		$config     = ConfigHelper::getInstance('com_sellacious');
		$editFields = new Registry($config->get('product_fields'));

		$newSetting = new Registry('{"product_type":{"row_checked":1},"physical":{"product_type":1,"product_category":1,"product_sku":1,"datasheet":1,"primary_image":1,"primary_video_url":1,"other_images":1,"short_description":1,"description":1,"product_attachments":1,"location":1},"electronic":{"product_type":1,"product_category":1,"product_sku":1,"primary_image":1,"datasheet":1,"primary_video_url":1,"other_images":1,"short_description":1,"description":1,"product_attachments":1,"location":1},"package":{"product_type":1,"product_category":1,"product_sku":1,"primary_image":1,"datasheet":1,"primary_video_url":1,"other_images":1,"short_description":1,"description":1,"product_attachments":1,"location":1},"product_category":{"row_checked":1},"product_sku":{"row_checked":1},"primary_image":{"row_checked":1},"datasheet":{"row_checked":1},"primary_video_url":{"row_checked":1},"other_images":{"row_checked":1},"short_description":{"row_checked":1},"description":{"row_checked":1},"product_attachments":{"row_checked":1},"location":{"row_checked":1}}');
		$types      = array('physical', 'electronic', 'package');
		$fields     = array('parent_product', 'manufacturer', 'manufacturer_sku', 'min_quantity', 'max_quantity', 'over_stock', 'whats_in_box', 'product_features', 'short_description', 'product_attachments', 'seller_attachments', 'eproduct_delivery');

		foreach ($types as $type)
		{
			foreach ($fields as $field)
			{
				if ($field_value = $editFields->get($type . '.' . $field))
				{
					$newSetting->set($type . '.' . $field, $field_value);
				}
				else
				{
					$newSetting->offsetUnset($type . '.' . $field);
				}
			}
		}

		$config->set('product_fields', $newSetting->toString());

		$config->store();
	}

	/**
	 * Update the fields table to use Json only for non string values.
	 * This must run after update as we need the new database structure.
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	protected function fixFields()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.is_json, a.field_value, a.field_html')
			->from($db->qn('#__sellacious_field_values', 'a'))
			->order('a.id');

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $obj)
		{
			if (!empty($obj->field_value))
			{
				$value = json_decode($obj->field_value);

				// We concern only a valid JSON, others would be assumed to be non-json values.
				if (json_last_error() == JSON_ERROR_NONE)
				{
					if (is_scalar($value))
					{
						$obj->is_json = 0;
						$obj->field_value = $value;
					}
					else
					{
						$obj->is_json = 1;
					}

					$db->updateObject('#__sellacious_field_values', $obj, array('id'));
				}
			}
		}
	}

	/**
	 * Update the transactions table to use user id column wherever applicable.
	 * This must run after update as we need the new database structure.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function fixTransactions()
	{
		$db = JFactory::getDbo();

		$queryU = $db->getQuery(true);
		$queryU->update($db->qn('#__sellacious_transactions'))
			->set('user_id = context_id')
			->where('user_id = 0')
			->where('context = ' . $db->q('user.id'))
			->order('a.id');

		$queryR = $db->getQuery(true);
		$queryR->update($db->qn('#__sellacious_transactions', 'a'))
			->where('context = ' . $db->q('shoprule.id'))
			->where('a.user_id = 0');

		$queryR->set('a.user_id = r.seller_uid')
			->join('inner', $db->qn('#__sellacious_shoprules', 'r') . ' ON a.context_id = r.id AND r.seller_uid > 0');

		try
		{
			$db->setQuery($queryU)->execute();
			$db->setQuery($queryR)->execute();
		}
		catch (Exception $e)
		{
		}
	}

	/**
	 * Method to get seller hyperlocal data
	 *
	 * @return  stdClass[]
	 *
	 * @since   __DEPLOY_VERSION_
	 */
	protected function getSellerHyperlocalData()
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')->from($db->qn('#__sellacious_seller_hyperlocal', 'a'));

		$db->setQuery($query);

		try
		{
			$values = $db->loadObjectList();
		}
		catch (Exception $e)
		{
			$values = null;
		}

		return $values;
	}

	/**
	 * Method to extension version
	 *
	 * @param   JTableExtension  $extension  The sellacious component extension record
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getCurrentVersion($extension)
	{
		$mCache = $extension->get('manifest_cache');

		$mCache   = new Registry($mCache);
		$mVersion = $mCache->get('version');

		return $mVersion;
	}

	/**
	 * Insert or fix the missing schema version number in sellacious 1.4.1 before we attempt to update it.
	 *
	 * @param   JTableExtension  $extension  The sellacious component extension record
	 *
	 * @return  string  The current or modified version number as the case may be.
	 *
	 * @since   1.5.0
	 */
	protected function fixVersion($extension)
	{
		$db     = JFactory::getDbo();
		$query  = $db->getQuery(true);
		$extId  = $extension->get('extension_id');

		$mVersion = $this->getCurrentVersion($extension);

		$query->clear()->select('version_id')->from('#__schemas')->where('extension_id = ' . (int) $extId);

		$vid = $db->setQuery($query)->loadResult();

		if (!$vid)
		{
			$ver = '1.4.1';
		}
		elseif (version_compare($vid, '1.7.1-2018-06-03', 'lt') &&
			in_array($db->replacePrefix('#__sellacious_shoprule_class'), $db->getTableList()))
		{
			$ver = '1.7.1-2018-06-03';
		}

		if (isset($ver))
		{
			$query->clear()->delete('#__schemas')->where('extension_id = ' . (int) $extId);

			$db->setQuery($query)->execute();

			$query->clear()->insert('#__schemas')->columns('extension_id, version_id')->values(sprintf("%d, '%s'", $extId, $ver));

			$db->setQuery($query)->execute();
		}

		return $mVersion;
	}

	/**
	 * Method to update seller profiles to retain old data
	 *
	 * @since   2.4.0
	 */
	protected function updateSellerProfiles()
	{
		JTable::addIncludePath(JPATH_SITE . '/components/com_sellacious/tables');

		$sellerHyperlocal = ArrayHelper::getValue($this->oldData, 'seller_hyperlocal');

		if ($sellerHyperlocal)
		{
			foreach ($sellerHyperlocal as $item)
			{
				$seller = SellaciousTable::getInstance('Seller');
				$seller->load(array('user_id' => $item->seller_uid));

				if (!$seller->get('id'))
				{
					continue;
				}

				$sellerParams = new Registry($seller->get('params'));
				$params       = new Registry($item->params);

				$sellerParams->set('show_store_availability', $params->get('show_store_availability', 1));
				$sellerParams->set('show_delivery_availability', $params->get('show_delivery_availability', 1));
				$sellerParams->set('show_pickup_availability', $params->get('show_pickup_availability', 1));

				$sellerParams->set('show_store_timings', $params->get('show_store_timings', 1));
				$sellerParams->set('show_delivery_timings', $params->get('show_delivery_timings', 1));
				$sellerParams->set('show_pickup_timings', $params->get('show_pickup_timings', 1));

				$sellerParams->set('slot_window', $params->get('slot_window'));
				$sellerParams->set('today_availability', $params->get('today_availability'));
				$sellerParams->set('slot_limit', $params->get('slot_limit', 0));
				$sellerParams->set('delivery_prep_time', $params->get('delivery_prep_time'));

				$seller->set('params', $sellerParams->toString());
				$seller->check();
				$seller->store();
			}
		}
	}

	/**
	 * Migrate all old zipcodes from id based to free texts based.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function updateZipCodesToFreeTexts()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->update('#__sellacious_seller_shippable ')
			->join('left', '#__sellacious_locations AS g ON g.id = gl_id')
			->where('is_legacy = ' . $db->q('1'))
			->where('g.type = '. $db->q('zip'))
			->set('is_legacy = ' . $db->q('0'))
			->set('gl_id = g.title');

		$db->setQuery($query)->execute();
	}

	/**
	 * Migrate old transaction withdraw permissions to new permissions
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function updateTransactionPermissions()
	{
		$rules           = Access::getAssetOwnRules('com_sellacious');
		$withdrawRule    = $rules->getRule('transaction.withdraw');
		$withdrawOwnRule = $rules->getRule('transaction.withdraw.own');
		$newRules        = [];

		if ($withdrawRule != null)
		{
			$newRules['transaction.withdraw.direct']  = $withdrawRule;
			$newRules['transaction.withdraw.gateway'] = $withdrawRule;
		}

		if ($withdrawOwnRule != null)
		{
			$newRules['transaction.withdraw.direct.own']  = $withdrawOwnRule;
			$newRules['transaction.withdraw.gateway.own'] = $withdrawOwnRule;
		}

		$rules->replace($newRules);

		AccessHelper::saveRules($rules, 'com_sellacious');
	}

	/**
	 * Method to update Config settings
	 *
	 * @return  void
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	protected function updateShowHideOrderColumnsConfig()
	{
		$config             = ConfigHelper::getInstance('com_sellacious');
		$allConfigsElements = [
			'order_view_columns' => [
				'a.created',
				'a.customer_name',
				'a.st_company',
				'order_items',
				'restore_stock_button',
				'manufacturers',
				'a.order_number',
				'customer_po_number',
				'view_items_button',
				'ss.title',
				'fulfilment_pending',
				'complete_fulfilment_button',
				'payment_method',
				'a.shipping_rule',
				'a.product_shipping',
				'cu.amount',
				'a.cart_taxes',
				'a.cart_discounts',
				'a.product_subtotal',
				'a.grand_total'
			],
			'order_item_form_columns' => [
				'listing_type',
				'seller',
				'manufacturer',
				'quantity',
				'customer_po_number',
				'status',
				'fulfil_now',
				'list_price',
				'sales_price',
				'shipping_rule',
				'shipping_cost',
				'tax_amount',
				'discount_amount',
				'grand_total',
				'restore_stock_button'
			],
			'order_view_actions' => [
				'history',
				'invoice',
				'transaction',
				'receipt',
				'resend_email_customer',
				'resend_email_seller',
				'resend_email_admin',
				'invoice_customer',
				'invoice_seller',
				'invoice_admin'
			],
			'order_status_change_fields' => [
				'customer_notes',
				'notes'
			],
			'delete_orders' => [
				'delete_with_transaction',
				'delete_without_transaction'
			],
		];

		$registry = new Registry;

		foreach ($allConfigsElements as $configName => $elements)
		{
			// Convert config values into an associative array, if not already done so
			$activeElements = (array) $config->get('order_view_settings.' . $configName, array());

			if (!ArrayHelper::isAssociative($activeElements))
			{
				$newConfigValue = $this->getElements($elements, $activeElements);

				$registry->set('order_view_settings.' . $configName, $newConfigValue);
			}
		}

		if ($values = $registry->toArray())
		{
			$config->bind($values);
			$config->store();
		}
	}

	/**
	 * Get show hide status of elements in the form of key value pairs
	 *
	 * @param   array  $allElements     List of all elements managed by the config
	 * @param   array  $activeElements  List of currently enabled elements
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getElements($allElements, $activeElements)
	{
		$newConfigValue = [];

		foreach ($allElements as $element)
		{
			if (in_array($element, $activeElements))
			{
				$newConfigValue[$element] = 1;
			}
			else
			{
				$newConfigValue[$element] = 0;
			}
		}

		return $newConfigValue;
	}

	/**
	 * Method to remove invalid json from params column of catefory table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function removeInvalidCategoryParams()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.params')
			->from($db->qn('#__sellacious_categories', 'a'))
			->where('LENGTH(params) >= 65535');

		$categories         = $db->setQuery($query)->getIterator();
		$corruptedRecordIds = [];

		foreach ($categories as $category)
		{
			$params = json_decode($category->params);

			if (is_null($params) && json_last_error() === JSON_ERROR_CTRL_CHAR)
			{
				$corruptedRecordIds[] = $category->id;
			}

			if (count($corruptedRecordIds) >= 10000)
			{
				$this->setEmptyParams($corruptedRecordIds);

				$corruptedRecordIds = [];
			}
		}

		$this->setEmptyParams($corruptedRecordIds);
	}

	/**
	 * Method to set empty text as params for corrupted data
	 *
	 * @param   array  $recordIds  The array corrupted record ids
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function setEmptyParams($recordIds)
	{
		if (count($recordIds) > 0)
		{
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->update('#__sellacious_categories')
				->set($db->qn('params') . ' = ' . $db->q(''))
				->where($db->qn('id') . ' IN (' . implode(', ', $recordIds) . ')');

			$db->setQuery($query)->execute();
		}
	}

	/**
	 * Migrate first product attachment to datasheet
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	protected function migrateProductAttachmentToDatasheet()
	{
		$db     = JFactory::getDbo();
		$query  = $db->getQuery(true);

		$query->select('record_id')
			->from('#__sellacious_media')
			->where('state = ' . $db->q(1))
			->where('context = ' . $db->q('datasheet'))
			->where('table_name = ' . $db->q('products'));

		$dsRecordIds = $db->setQuery($query)->loadColumn();

		$query = $db->getQuery(true);

		// As group by select first row when not aggregated
		$query->select('*')
			->from('#__sellacious_media')
			->where('table_name = ' . $db->q('products'))
			->where('state = 1')
			->where('context = ' . $db->q('attachments') . ' AND (type = ' . $db->q('application/pdf') . ' OR type IS NULL OR type = ' . $db->q('') . ')');

		if (count($dsRecordIds))
		{
			$query->where('record_id NOT IN (' . implode(',', $db->q($dsRecordIds)) . ')');
		}

		$query->group('record_id')
			->order('id,id ASC');

		$attachments = $db->setQuery($query)->loadObjectList();

		if ($attachments > 0)
		{
			$this->migrateUploadedAttachmentsToDatasheet($attachments);

			$this->migrateExternalUrlsToDatasheet($attachments);
		}
	}

	/**
	 * Migrate first uploaded file attachment to datasheet field
	 *
	 * @param   stdClass[]  $attachments  The list of attachments that will be updated
	 *
	 * @since   2.4.6
	 */
	protected function migrateUploadedAttachmentsToDatasheet($attachments = [])
	{
		$db = JFactory::getDbo();

		if (count($attachments) > 0)
		{
			$ids   = array_column((array) $attachments, 'id');
			$query = $db->getQuery(true);

			$query->update('#__sellacious_media')
				->set('context = ' . $db->q('datasheet'))
				->set('path = REPLACE(path, ' . $db->q('/attachments/') . ', ' . $db->q('/datasheet/') . ')')
				->where('is_external = ' . $db->q(0))
				->where('id IN (' . implode(',', $ids) . ')');

			$db->setQuery($query)->execute();

			foreach ($attachments as $attachment)
			{
				if (!$attachment->is_external)
				{
					$source         = JPATH_SITE . '/' . $attachment->path;
					$destination    = str_replace('/attachments/', '/datasheet/', $source);
					$destinationDir = dirname($destination);

					if (!JFolder::exists($destinationDir))
					{
						JFolder::create($destinationDir);
					}

					JFile::move($source, $destination);
				}
			}
		}
	}

	/**
	 * Migrate external url based attachment to datasheet field
	 *
	 * @param   stdClass[]  $urls  The list of attachments that needs to be updated
	 *
	 * @since   2.4.6
	 */
	protected function migrateExternalUrlsToDatasheet($urls = [])
	{
		$db = JFactory::getDbo();

		if (count($urls) > 0)
		{
			$ids = [];

			foreach ($urls as $url)
			{
				if ($url->is_external)
				{
					$ch = curl_init();

					curl_setopt($ch, CURLOPT_URL, $url->path);
					curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
					curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/pdf']);
					curl_setopt($ch, CURLOPT_NOBODY, 1);
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

					curl_exec($ch);

					if (strpos(curl_getinfo($ch, CURLINFO_CONTENT_TYPE), 'application/pdf') !== false)
					{
						$ids[] = $url->id;
					}
				}
			}

			if (count($ids) > 0)
			{
				$query  = $db->getQuery(true);

				$query->update('#__sellacious_media')
					->set('context = ' . $db->q('datasheet'))
					->where('is_external = ' . $db->q(1))
					->where('id IN (' . implode(',', $ids) . ')');

				$db->setQuery($query)->execute();
			}
		}
	}

	/**
	 * Migrate random stock generation related seo settings to core
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	protected function migrateRandomStockSettingsToCore()
	{
		$seoConfig = ConfigHelper::getInstance('com_distyman_seo');
		$config    = ConfigHelper::getInstance('com_sellacious');

		$config->set('enable_random_stock', $seoConfig->get('product_page_title_enable_random_stock', 0));

		$config->store();
	}

	/**
	 * Enable sorting of values for text attribute's filters
	 *
	 * @return  void
	 *
	 * @since   2.4.5
	 */
	protected function enableValueSortingForTextAttributes()
	{
		$helper = SellaciousHelper::getInstance();
		$fields = $helper->field->loadObjectList(array('type' => 'text', 'context' => 'product'));

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->update('#__sellacious_fields');

		$case = 'CASE id';

		foreach ($fields as $field)
		{
			$params = new Registry($field->params);
			$params->set('sortable', 1);

			$case .= ' WHEN ' . $db->q($field->id) . ' THEN ' . $db->q($params->toString());
		}

		$case .= ' END';

		$query->set('params = ' . $case);
		$db->setQuery($query)->execute();
	}
}
