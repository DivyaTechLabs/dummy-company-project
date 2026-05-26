<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Language\LanguageText;
use Sellacious\Media\Upload\UploaderForm;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 *
 * @since   2.4.0
 */
class SellaciousModelConfig extends SellaciousModelAdmin
{
	/**
	 * Method to autopopulate the model state.
	 *
	 * @note   Calling getState in this method will result in recursion.
	 *
	 * @param   string  $ordering   The ordering to apply
	 * @param   string  $direction  The direction in which ordering will be applied.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		$this->app->getUserStateFromRequest('com_sellacious.config.return', 'return', '', 'cmd');

		parent::populateState();
	}

	/**
	 * Method to save the form data
	 *
	 * @param   array  $data  The form data
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function save($data)
	{
		$jconfig            = ArrayHelper::getValue($data, 'jconfig');
		$languages          = ArrayHelper::getValue($data, 'language');
		$registry           = new Registry(ArrayHelper::getValue($data, 'com_sellacious'));
		$fulfilmentStatuses = $registry->get('order_view_settings.fulfilment_pending_status', array());
		$fulfilmentStatuses = is_array($fulfilmentStatuses) ? $fulfilmentStatuses : array_filter(array($fulfilmentStatuses));

		$data['com_sellacious']['order_view_settings']['fulfilment_pending_status'] = $fulfilmentStatuses;

		unset($data['jconfig']);
		unset($data['tags']);
		unset($data['language']);

		$dispatcher = $this->helper->core->loadPlugins();

		if ($data['com_sellacious']['enable_random_stock'] > 0 && $data['com_sellacious']['random_stock_min'] >= $data['com_sellacious']['random_stock_max'])
		{
			$this->setError(JText::sprintf('COM_SELLACIOUS_CONFIG_FIELD_RANDOM_STOCK_MIN_WARNING'));

			return false;
		}

		// This will be moved to separate component in future which is why we are storing it in different subcontext
		$descriptions = $data['com_sellacious']['descriptions'];

		unset($data['com_sellacious']['descriptions']);

		foreach ($data as $name => $params)
		{
			$config = ConfigHelper::getInstance($name);

			$config->clear();
			$config->bind($params);

			$config->store();
		}

		$descConfig = ConfigHelper::getInstance('com_sellacious', 'descriptions');

		foreach ($descriptions as $key => $value)
		{
			$descConfig->set($key, $value);
		}

		$descConfig->store();

		try
		{
			$form     = new UploaderForm;
			$_options = ArrayHelper::getValue($data['com_sellacious'], 'shop_logo', array(), 'array');

			$form->setControl('jform.com_sellacious.shop_logo')
				->setTableName('config')
				->setContext('shop_logo')
				->setRecordId(1)
				->setExtensions(array('bmp', 'gif', 'jpeg', 'png', 'webp', 'svg'))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'warning');
		}

		if (!empty($languages))
		{
			$languageC = JFactory::getLanguage();
			$tag       = $languageC->getTag();

			JModelLegacy::addIncludePath(JPATH_SELLACIOUS . '/components/com_languages/models');
			/** @var  LanguagesModelStrings  $model */
			$model = JModelLegacy::getInstance('Strings', 'LanguagesModel');

			foreach ($languages as $code => $value)
			{
				$query = $this->_db->getQuery(true)
					->select('a.id')
					->from($this->_db->qn('#__languages_strings', 'a'))
					->where('a.lang_constant = ' . $this->_db->q($code));

				$this->_db->setQuery($query);

				$id = $this->_db->loadResult();

				if (!$id)
				{
					$values = array($code, $value, 'site', 'com_sellacious', $tag . '.com_sellacious.ini');

					$query->insert($this->_db->qn('#__languages_strings'))
						->columns($this->_db->qn(array('lang_constant', 'orig_text', 'client', 'extension', 'filename')));
					$query->values(implode(', ', $this->_db->q($values)));

					$this->_db->setQuery($query)->execute();

					$id = $this->_db->insertid();
				}

				$model->setValue($id, $value, $tag);
			}
		}

		$this->helper->config->saveJConfig($jconfig);
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.config', (object) $data, false));

		return true;
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   integer  $pk  The id of the primary key.
	 *
	 * @return  stdClass
	 *
	 * @since   1.6
	 */
	public function getItem($pk = null)
	{
		// Todo: This should load all configurations which are allowed to edit here
		$config = ConfigHelper::getInstance('com_sellacious');
		$params = $config->getParams();

		if (!$this->helper->access->isSubscribed())
		{
			$params->set('show_brand_footer', 1);
			$params->set('show_rate_us', 1);
			$params->set('show_doc_link', 1);
			$params->set('show_support_link', 1);
			$params->set('show_back_to_joomla', 1);
			$params->set('show_sellacious_version', 1);
			$params->set('show_license_to', 1);
			$params->set('enable_fe_messages', 0);
			$params->set('cache_preload_table', 0);
			$params->set('copyright_information.show_copyright_text', 0);
			$params->set('copyright_information.copyright_text', '');
			$params->set('dashboard_widget_settings.show_quick_links', 1);
			$params->set('dashboard_widget_settings.show_daily_order_count', 1);
			$params->set('dashboard_widget_settings.show_daily_order_revenue', 1);
			$params->set('dashboard_widget_settings.show_total_revenue', 1);
			$params->set('dashboard_widget_settings.show_total_withdrawal', 1);
			$params->set('dashboard_widget_settings.show_available_balance', 1);
			$params->set('dashboard_widget_settings.show_language_switcher', 1);
		}

		$fields = $this->helper->field->getGlobalFields('checkoutform');
		$params->set('checkoutform_global', $fields);

		$data = (object) array('com_sellacious' => $params->toArray());

		// Languages
		$this->setLanguages($data);

		// JConfig data
		$cfg = new JConfig;

		$data->jconfig = (array) $cfg;

		return $data;
	}

	/**
	 * Method to allow derived classes to preprocess the data.
	 *
	 * @param   string  $context  The context identifier.
	 * @param   mixed   $data     The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		$config            = new Registry($data);
		$orderStatusChange = $config->get('com_sellacious.order_status_change', 0);

		// This configs in backend-display-option will be disabled/modified when
		// order_status_change = seller wise. if product wise, then they should have their previous value if any.
		if ($orderStatusChange)
		{
			$config->set('com_sellacious.order_view_settings.badge_click_action', 0);
		}
		else
		{
			$viewConfig         = $this->helper->order->getViewConfig();
			$defaultItemColumns = array(
				'listing_type',
				'seller',
				'quantity',
				'status',
				'fulfil_now',
				'list_price',
				'sales_price',
				'shipping_rule',
				'shipping_cost',
				'tax_amount',
				'discount_amount',
				'grand_total'
			);
			$orderItemCols      = $viewConfig->get('order_item_form_columns', $defaultItemColumns);
			$badgeClickAction   = $viewConfig->get('badge_click_action', '1');

			$config->set('com_sellacious.order_view_settings.badge_click_action', $badgeClickAction);
			$config->set('com_sellacious.order_view_settings.order_item_form_columns', $orderItemCols);
		}

		// Fallback check for the config
		$categoryProductCount = $config->get('com_sellacious.show_category_product_count');

		if (is_object($data) && in_array($categoryProductCount, ['0','1']))
		{
			$config->set('com_sellacious.show_category_product_count', $categoryProductCount == 1 ? 'all' : 'no');
		}

		$cfg = ConfigHelper::getInstance('com_sellacious', 'descriptions');

		$config->set('com_sellacious.descriptions', $cfg->toArray(true));

		$data = $config->toObject();

		parent::preprocessData($context, $data, $group);
	}

	/**
	 * Override preprocessForm to load the sellacious plugin group instead of content.
	 *
	 * @param   JForm   $form   The form to process
	 * @param   mixed   $data   The loaded form data
	 * @param   string  $group  The group in which this form belongs
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$this->helper->core->loadPlugins();

		$form->loadFile('config/search');
		$form->loadFile('config/shop');
		$form->loadFile('config/prices');
		$form->loadFile('config/premium');
		$form->loadFile('config/layout');
		$form->loadFile('config/layout_admin');
		$form->loadFile('config/preset');
		$form->loadFile('config/sef');
		$form->loadFile('config/seo');
		$form->loadFile('config/media');
		$form->loadFile('config/registration');
		$form->loadFile('config/seller');
		$form->loadFile('config/shipment');
		$form->loadFile('config/rating');
		$form->loadFile('config/b2b');
		$form->loadFile('config/sellertimings');
		$form->loadFile('config/test_mode');
		$form->loadFile('config/logs');
		$form->loadFile('config/descriptions');
		$form->loadFile('config/communications');

		$registry  = new Registry($data);
		$shippedBy = $registry->get('com_sellacious.shipped_by');

		if ($shippedBy == 'shop')
		{
			$form->setFieldAttribute('shipping_country', 'required', true, 'com_sellacious');
			$form->setFieldAttribute('shipping_state', 'required', true, 'com_sellacious');
			$form->setFieldAttribute('shipping_district', 'required', true, 'com_sellacious');
			$form->setFieldAttribute('shipping_zip', 'required', true, 'com_sellacious');
			$form->setFieldAttribute('shipping_address_line1', 'required', true, 'com_sellacious');
		}

		// This will be in trigger of the module after "events" plugin is merged in core
		JFactory::getLanguage()->load('mod_sellacious_filters.sys', JPATH_SITE . '/modules/mod_sellacious_filters');
		JFactory::getLanguage()->load('mod_sellacious_filters.sys', JPATH_SITE);

		$form->loadFile(JPATH_SITE . '/modules/mod_sellacious_filters/config.xml');

		if (!$this->helper->access->isSubscribed())
		{
			$form->setFieldAttribute('backoffice_logo', 'disabled', 'true', 'com_sellacious');
			$form->setFieldAttribute('backoffice_logo', 'limit', '1', 'com_sellacious');
			$form->setFieldAttribute('backoffice_logoicon', 'disabled', 'true', 'com_sellacious');
			$form->setFieldAttribute('backoffice_logoicon', 'limit', '1', 'com_sellacious');
			$form->setFieldAttribute('backoffice_favicon', 'disabled', 'true', 'com_sellacious');
			$form->setFieldAttribute('backoffice_favicon', 'limit', '1', 'com_sellacious');
			$form->setFieldAttribute('show_brand_footer', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_rate_us', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_doc_link', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_support_link', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_back_to_joomla', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_sellacious_version', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_license_to', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('enable_fe_messages', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('allow_client_authorised_users', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('allow_credit_limit', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('login_to_see_price', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('cache_preload_table', 'readonly', 'true', 'com_sellacious');
			$form->setFieldAttribute('show_copyright_text', 'readonly', 'true', 'com_sellacious.copyright_information');
			$form->setFieldAttribute('copyright_text', 'readonly', 'true', 'com_sellacious.copyright_information');
			$form->setFieldAttribute('show_quick_links', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_daily_order_count', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_daily_order_revenue', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_total_revenue', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_total_withdrawal', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_available_balance', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_language_switcher', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_site_orders', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_orders_value', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_orders_today', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_revenue_today', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_products', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_users', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_rma_requests', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_rma_requests_today', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_cancellation_requests', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
			$form->setFieldAttribute('show_cancellation_requests_today', 'readonly', 'true', 'com_sellacious.dashboard_widget_settings');
		}

		$orderStatusChange = $registry->get('com_sellacious.order_status_change', 0);

		if ($orderStatusChange)
		{
			$deliverOrderStatus = $this->helper->order->getStatusId('delivered', false, 'order');
			$shippedOrderStatus = $this->helper->order->getStatusId('shipped', false, 'order');
			$lockCountStatus    = $registry->get('com_sellacious.lock_count_order_status', $deliverOrderStatus);
			$fulfilmentStatus   = $registry->get('com_sellacious.order_view_settings.fulfilment_pending_status', $shippedOrderStatus);

			/** @var JFormFieldList $orderStatuses */
			$orderStatuses = $form->getField('fulfilment_pending_status', 'com_sellacious.order_view_settings');
			$orderStatuses->addOption(JText::_('COM_SELLACIOUS_ORDER_OPTION_CHOOSE_STATUS'), array('value' => ''));

			$form->setFieldAttribute('lock_count_order_status', 'context', 'order', 'com_sellacious');
			$form->setFieldAttribute('lock_count_order_status', 'multiple', 'false', 'com_sellacious');
			$form->setFieldAttribute('lock_count_order_status', 'class', 'inputbox small-input lock-count-order-status-order', 'com_sellacious');

			$form->setFieldAttribute('invoice_order_status', 'context', 'order', 'com_sellacious');
			$form->setFieldAttribute('invoice_order_status', 'multiple', 'false', 'com_sellacious');
			$form->setFieldAttribute('invoice_order_status', 'class', 'inputbox small-input', 'com_sellacious');

			/** @var JFormFieldOrderStatus $invoiceStatusField */
			$invoiceStatusField = $form->getField('invoice_order_status', 'com_sellacious');
			$invoiceStatusField->addOption('COM_SELLACIOUS_ORDER_OPTION_CHOOSE_STATUS');

			$form->setFieldAttribute('fulfilment_pending_status', 'context', 'order', 'com_sellacious.order_view_settings');
			$form->setFieldAttribute('fulfilment_pending_status', 'multiple', 'false', 'com_sellacious.order_view_settings');
			$form->setFieldAttribute(
				'fulfilment_pending_status',
				'class',
				'inputbox small-input fulfilment-pending-status-order',
				'com_sellacious.order_view_settings'
			);
			$form->setFieldAttribute('badge_click_action', 'readonly', true, 'com_sellacious.order_view_settings');
		}
		else
		{
			$contexts                  = array();
			$allowedProductType        = $registry->get('com_sellacious.allowed_product_type', 'both');
			$allowedProductPackage     = $registry->get('com_sellacious.allowed_product_package', 1);
			$deliveredPhysicalStatus   = $this->helper->order->getStatusId('delivered', false, 'order.physical');
			$deliveredElectronicStatus = $this->helper->order->getStatusId('delivered', true, 'order.electronic');
			$deliveredPackagedStatus   = $this->helper->order->getStatusId('delivered', false, 'order.package');
			$shippedPhysicalStatus     = $this->helper->order->getStatusId('shipped', false, 'order.physical');
			$approvedElectronicStatus  = $this->helper->order->getStatusId('approved', true, 'order.electronic');
			$shippedPackagedStatus     = $this->helper->order->getStatusId('shipped', false, 'order.package');
			$lockCountStatus           = $registry->get('com_sellacious.lock_count_order_status',
				array(
					$deliveredPhysicalStatus,
					$deliveredElectronicStatus,
					$deliveredPackagedStatus
				)
			);
			$fulfilmentStatus          = $registry->get('com_sellacious.order_view_settings.fulfilment_pending_status',
				array(
					$shippedPhysicalStatus,
					$approvedElectronicStatus,
					$shippedPackagedStatus
				)
			);

			if ($allowedProductType == 'physical' || $allowedProductType == 'both')
			{
				$contexts[] = 'order.physical';
			}

			if ($allowedProductType == 'electronic' || $allowedProductType == 'both')
			{
				$contexts[] = 'order.electronic';
			}

			if ($allowedProductPackage)
			{
				$contexts[] = 'order.package';
			}

			$form->setFieldAttribute('lock_count_order_status', 'context', implode(',', $contexts), 'com_sellacious');
			$form->setFieldAttribute('fulfilment_pending_status', 'context', implode(',', $contexts), 'com_sellacious.order_view_settings');

			$form->setFieldAttribute('invoice_order_status', 'context', implode(',', $contexts), 'com_sellacious');
			$form->setFieldAttribute('invoice_order_status', 'class', 'inputbox small-input invoice_order_status', 'com_sellacious');
		}

		$form->setValue('lock_count_order_status', 'com_sellacious', $lockCountStatus);
		$form->setValue('fulfilment_pending_status', 'com_sellacious.order_view_settings', $fulfilmentStatus);

		JText::script('COM_SELLACIOUS_CONFIG_REFRESH_RATING_CACHE');
		JText::script('COM_SELLACIOUS_CONFIG_RATING_CACHE_REFRESHING');
		JText::script('COM_SELLACIOUS_CONFIG_RATING_REFRESH_SUCCESS');
		JText::script('COM_SELLACIOUS_CONFIG_ORDER_STATUS_CHANGE_ALERT_MESSAGE');
		JText::script('COM_SELLACIOUS_CONFIG_FIELD_LOCK_FUNDS_ORDER_STATUS_WARNING');
		JText::script('COM_SELLACIOUS_CONFIG_LOGS_RETENTION_PERIOD_CHANGE_MESSAGE');
		JText::script('COM_SELLACIOUS_CONFIG_FIELD_UNIQUE_FIELDS_WARNING');

		$spacer = '<a class="btn btn-primary btn-refresh-rating-cache" href="#">' . JText::_('COM_SELLACIOUS_CONFIG_REFRESH_RATING_CACHE') . '</a>';
		$form->setFieldAttribute('refresh_rating_cache', 'label', $spacer, 'com_sellacious');

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to set languages data
	 *
	 * @param   \stdClass  $data  The config form data
	 *
	 * @return  void
	 *
	 * @since   1.7.0
	 */
	public function setLanguages($data)
	{
		$data->language = new stdClass;
		$languageC      = JFactory::getLanguage();
		$tag            = $languageC->getTag();

		$query = $this->_db->getQuery(true)
			->select('a.*')
			->from($this->_db->qn('#__languages_strings', 'a'))
			->where('a.lang_constant = ' . $this->_db->q('COM_SELLACIOUS_CART_SHIPMENT_STATUS_TBD_DISCLAIMER'));

		$this->_db->setQuery($query);
		$string = $this->_db->loadObject();

		if ($string)
		{
			$language = new LanguageText($tag);
			$clients  = JApplicationHelper::getClientInfo();
			$clients  = ArrayHelper::pivot($clients, 'name');
			$client   = ArrayHelper::getValue($clients, $string->client);

			if ($client)
			{
				$sys = substr($string->filename, -8) === '.sys.ini' ? '.sys' : '';

				$language->load($string->extension . $sys, $client->path, false, false);

				$data->language->COM_SELLACIOUS_CART_SHIPMENT_STATUS_TBD_DISCLAIMER = $language->getString($string->lang_constant);
			}
		}
	}
}
