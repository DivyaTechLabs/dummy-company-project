<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\CustomField\Category\CategoryCustomFieldBatch;
use Sellacious\Config\ConfigHelper;
use Sellacious\Document\LegalDocument;
use Sellacious\Event\EventHelper;
use Sellacious\LongTexts\LongTextHelper;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\NestedList\Category\Product\ProductCategoryNestedList;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;

/**
 * Sellacious Category model.
 *
 * @since   1.0.0
 */
class SellaciousModelCategory extends SellaciousModelAdmin
{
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
		return $this->helper->access->check('category.delete');
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object $record A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   1.0.0
	 */
	protected function canEditState($record)
	{
		return $this->helper->access->check('category.edit.state');
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function save($data)
	{
		// Initialise variables
		$dispatcher = JEventDispatcher::getInstance();

		/** @var SellaciousTableCategory $table */
		$table = $this->getTable();
		$pk    = (!empty($data['id'])) ? $data['id'] : (int) $this->getState($this->getName() . '.id');
		$isNew = true;

		$config                 = ConfigHelper::getInstance('com_sellacious');
		$translations           = ArrayHelper::getValue($data, 'translations', array());
		$allowedImageExtensions = $config->get('allowed_image_extensions');

		// Include current language translation, if not already included
		$lang = JFactory::getLanguage()->getTag();

		if (!isset($translations[$lang]))
		{
			$translations[$lang] = array('title' => $data['title'], 'description' => $data['description']);
		}

		// Include the content plugins for the on save events.
		JPluginHelper::importPlugin('sellacious');

		// Load the row if saving an existing category.
		if ($pk > 0)
		{
			$table->load($pk);
			$isNew = false;

			$existing_translations = $this->helper->translation->getTranslations($pk, 'sellacious_categories');

			// Main table should always have English translations
			if (isset($existing_translations['en-GB']) && JLanguageMultilang::isEnabled() && $lang != 'en-GB')
			{
				$data = array_merge($data, $existing_translations['en-GB']);
			}
		}

		if (isset($data['seller_commission']))
		{
			$sellerCommission = $data['seller_commission'];

			unset($data['seller_commission']);
		}

		// Set the new parent id if parent id not matched OR while New/Save as Copy .
		if ($table->get('parent_id') != $data['parent_id'] || $data['id'] == 0)
		{
			$table->setLocation($data['parent_id'], 'last-child');
		}

		// Alter the title for save as copy
		if ($this->app->input->get('task') == 'save2copy')
		{
			list($title, $alias) = $this->generateNewTitle($data['parent_id'], $data['alias'], $data['title']);
			$data['title']      = $title;
			$data['alias']      = $alias;
			$data['is_default'] = false;
		}

		if (!isset($data['core_fields']))
		{
			$data['core_fields'] = array();
		}
		else
		{
			$data['core_fields'] = is_string($data['core_fields']) ? explode(',', $data['core_fields']) : $data['core_fields'];
		}

		if (!isset($data['variant_fields']))
		{
			$data['variant_fields'] = array();
		}
		else
		{
			$data['variant_fields'] = is_string($data['variant_fields']) ? explode(',', $data['variant_fields']) : $data['variant_fields'];
		}

		$customFields = isset($data['custom_fields']) ? (array) $data['custom_fields'] : array();
		unset($data['custom_fields']);

		$tncBody = isset($data['params']['tnc_body']) ? $data['params']['tnc_body'] : null;
		unset($data['params']['tnc_body']);

		$categoryFooterDesc = isset($data['category_footer_description']) ? $data['category_footer_description'] : null;
		unset($data['category_footer_description']);

		if ($data['params']['enable_random_pricing'] > 0 && $data['params']['random_price_min'] >= $data['params']['random_price_max'])
		{
			$this->setError(JText::sprintf('COM_SELLACIOUS_CONFIG_FIELD_RANDOM_PRICE_MIN_WARNING'));

			return false;
		}

		if ($data['params']['enable_random_stock'] > 0 && $data['params']['random_stock_min'] >= $data['params']['random_stock_max'])
		{
			$this->setError(JText::sprintf('COM_SELLACIOUS_CONFIG_FIELD_RANDOM_STOCK_MIN_WARNING'));

			return false;
		}

		// Bind the data.
		if (!$table->bind($data))
		{
			$this->setError($table->getError());

			return false;
		}

		// Check the data.
		if (!$table->check())
		{
			$this->setError($table->getError());

			return false;
		}

		// Trigger the onBeforeSave event.
		$result = $dispatcher->trigger($this->event_before_save, array($this->option . '.' . $this->name, &$table, $isNew));

		if (in_array(false, $result, true))
		{
			$this->setError($table->getError());

			return false;
		}

		// Store the data.
		if (!$table->store())
		{
			$this->setError($table->getError());

			return false;
		}

		if (strlen($tncBody) > 0)
		{
			$terms = new LegalDocument('terms', $table->get('id'));

			$terms->save($tncBody);
		}

		if (strlen($categoryFooterDesc) > 0)
		{
			LongTextHelper::save('categories', $table->get('id'), 'category_footer_description', $categoryFooterDesc);
		}
		elseif (!is_null($categoryFooterDesc))
		{
			LongTextHelper::delete('categories', $table->get('id'), 'category_footer_description');
		}

		$this->setState($this->getName() . '.id', $table->get('id'));

		// Save Custom fields
		try
		{
			$batch = new CategoryCustomFieldBatch($table->get('id'));
			$batch->setFields($customFields);
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		try
		{
			$form     = new UploaderForm;
			$_options = ArrayHelper::getValue($data, 'images', array(), 'array');

			$form->setControl('jform.images')
				->setTableName('categories')
				->setContext('images')
				->setRecordId($table->get('id'))
				->setExtensions(explode(',', $allowedImageExtensions))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		try
		{
			$form     = new UploaderForm;
			$_options = ArrayHelper::getValue($data, 'icon', array(), 'array');

			$form->setControl('jform.icon')
				->setTableName('categories')
				->setContext('icon')
				->setRecordId($table->get('id'))
				->setExtensions(explode(',', $allowedImageExtensions))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		try
		{
			$form     = new UploaderForm;
			$_options = ArrayHelper::getValue($data, 'banners', array(), 'array');

			$form->setControl('jform.banners')
				->setTableName('categories')
				->setContext('banners')
				->setRecordId($table->get('id'))
				->setExtensions(explode(',', $allowedImageExtensions))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		if (isset($sellerCommission))
		{
			if ($table->get('type') == 'seller')
			{
				$this->helper->category->setSellerCommissionBySellerCategory($table->get('id'), $sellerCommission);
			}
			if (strpos($table->get('type'), 'product/') !== false)
			{
				$this->helper->category->setSellerCommissionByProductCategory($table->get('id'), $sellerCommission);
			}
		}

		if ($isNew && $table->get('parent_id') == 1)
		{
			AccessHelper::setDefaultAccess($table->get('id'));
		}

		// Save Translations if any
		$this->helper->translation->saveTranslations($translations, $table->get('id'), 'sellacious_categories');

		// Trigger the onAfterSave event.
		$dispatcher->trigger($this->event_after_save, array($this->option . '.' . $this->name, &$table, $isNew));

		// Rebuild the path for the category
		if (!$table->rebuildPath($table->get('id')))
		{
			$this->setError($table->getError());

			return false;
		}

		// Rebuild the paths of the category's children
		if (!$table->rebuild($table->get('id'), $table->lft, $table->level, $table->get('path')))
		{
			$this->setError($table->getError());

			return false;
		}

		if ($isNew)
		{
			ProductCategoryNestedList::assignMaxOrdering($table->get('id'));
		}

		return true;
	}

	/**
	 * Method to allow derived classes to preprocess the data.
	 *
	 * @param   string  $context  The context identifier.
	 * @param   mixed   &$data    The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		// Get the dispatcher and load the plugins.
		$dispatcher = $this->helper->core->loadPlugins();

		if (is_array($data))
		{
			$cType = &$data['type'];
		}
		elseif (is_object($data))
		{
			$cType = &$data->type;
		}

		if (empty($cType))
		{
			$filterState = $this->app->getUserState('com_sellacious.categories.filter', array());
			$cType       = ArrayHelper::getValue($filterState, 'type');
		}

		// Trigger the data preparation event.
		$results = $dispatcher->trigger('onContentPrepareData', array($context, $data));

		// Check for errors encountered while preparing the data.
		if (count($results) > 0 && in_array(false, $results, true))
		{
			$this->setError($dispatcher->getError());
		}

		if (is_object($data))
		{
			// Only modify if object
			if (in_array($cType, array('client', 'seller', 'manufacturer')))
			{
				$data->global_fields = $this->helper->field->getGlobalFields('user');

				if (!is_null($data->id))
				{
					$terms   = new LegalDocument('terms', $data->id);
					$tncBody = $terms->getContent();

					if (!is_null($tncBody))
					{
						$data->params['tnc_body'] = $tncBody;
					}
				}
			}

			if ($cType == 'seller')
			{
				$rates = $this->helper->category->getSellerCommissionsBySellerCategory($data->id);

				$data->seller_commission = $rates;
			}
			elseif (strpos($cType, 'product/') !== false)
			{
				$rates = $this->helper->category->getSellerCommissionsByProductCategory($data->id);

				$data->seller_commission = $rates;
				$data->global_fields     = $this->helper->field->getGlobalFields('product');

				if (!is_null($data->id))
				{
					$catFooterDesc = LongTextHelper::getContents('categories', $data->id, 'category_footer_description');

					if (!is_null($catFooterDesc))
					{
						$data->category_footer_description = $catFooterDesc;
					}
				}
			}

			// Load Translations to form
			if ($data->id)
			{
				$data->translations = $this->helper->translation->getTranslations($data->id, 'sellacious_categories');
			}

			$this->helper->translation->translateRecord($data, 'sellacious_categories');

			$data = ArrayHelper::fromObject($data);
		}
	}

	/**
	 * Override preprocessForm to load the sellacious plugin group instead of content.
	 *
	 * @param   JForm   $form   A form object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  Plugin Group
	 *
	 * @return  void
	 * @throws  Exception  If there is an error in the form event.
	 *
	 * @since   1.0.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$obj    = is_array($data) ? ArrayHelper::toObject($data) : $data;
		$config = ConfigHelper::getInstance('com_sellacious');

		// prevent root item's parent change
		if (isset($obj->parent_id) && $obj->parent_id == 0 && $obj->id > 0)
		{
			$form->setFieldAttribute('parent_id', 'type', 'hidden');
			$form->setFieldAttribute('parent_id', 'hidden', 'true');
		}

		if (!empty($obj->id))
		{
			$form->setFieldAttribute('type', 'readonly', 'true');
		}

		// Check if a valid category type is selected, and extend form.
		$types = $this->helper->category->getTypes(true);

		if (!empty($obj->type) && array_key_exists($obj->type, $types))
		{
			$isPC = strpos($obj->type, 'product/') !== false;

			$form->loadFile('category/' . $obj->type, false);

			if (!$isPC || !$config->get('product_compare'))
			{
				$form->removeField('compare');

				$form->loadFile('category/params', false);
			}

			if ($isPC)
			{
				$form->loadFile('category/product', false);

				if (!$config->get('use_category_barcodes'))
				{
					$form->removeField('allowed_barcode_fields', 'params');
				}

				$form->loadFile('category/product/config_prices', false);

				if ($config->get('product_qty_category_override', false))
				{
					$form->loadFile('category/product/product_qty', false);
				}

				$form->loadFile('category/product/seo', false);
				$form->setFieldAttribute('custom_fields', 'category_id', $obj->id);

				$form->setFieldAttribute('description', 'label', 'COM_SELLACIOUS_CATEGORY_FIELD_HEADER_DESCRIPTION_LABEL');
				$form->setFieldAttribute('description', 'description', 'COM_SELLACIOUS_CATEGORY_FIELD_HEADER_DESCRIPTION_DESC');
			}

			if (!$config->get('multi_seller'))
			{
				if ($obj->type == 'seller')
				{
					$form->removeField('seller_commission');
				}

				if ($isPC)
				{
					$form->removeField('seller_commission');
				}

				if ($obj->type == 'staff')
				{
					$form->removeGroup('commission');
				}
			}

			if (!$isPC)
			{
				$form->removeField('banners_on_product_listing', 'params');
				$form->removeField('banners');
			}

			if ($isPC)
			{
				$handling = $config->get('stock_management', 'product');

				if ($handling == 'global')
				{
					$form->removeField('stock_management', 'params');
					$form->removeField('stock_over_default', 'params');
					$form->removeField('stock_default', 'params');
					$form->removeField('frontend_stock_check', 'params');
				}
			}

			/** @var JFormFieldCheckMatrix $profileFields */
			$profileFields = $form->getField('profile_fields', 'params');
			$params        = new Registry($obj->params);

			if ($profileFields)
			{
				$loginMethods            = $config->get('login_methods', []);
				$emailRequiredLayouts    = null;
				$passwordRequiredLayouts = null;
				$mobileRequiredLayouts   = null;
				$layouts                 = ['register', 'profile', 'admin'];

				if (in_array('email-pw', $loginMethods) || in_array('email-otp', $loginMethods))
				{
					$emailRequiredLayouts = $layouts;
				}

				if (in_array('mobile-pw', $loginMethods) || in_array('mobile-otp', $loginMethods))
				{
					$mobileRequiredLayouts = $layouts;
				}

				if (in_array('email-pw', $loginMethods) || in_array('mobile-pw', $loginMethods))
				{
					$passwordRequiredLayouts = $layouts;
				}

				if (empty($emailRequiredLayouts) && empty($mobileRequiredLayouts))
				{
					$emailRequiredLayouts    = $layouts;
					$passwordRequiredLayouts = $layouts;
				}

				$profileFields->addRow(
					'email',
					'COM_SELLACIOUS_PROFILE_USER_FIELD_EMAIL_LABEL',
					null,
					$emailRequiredLayouts,
					$emailRequiredLayouts
				);

				$profileFields->addRow(
					'password',
					'COM_SELLACIOUS_PROFILE_USER_FIELD_PASSWORD_LABEL',
					null,
					$passwordRequiredLayouts,
					$passwordRequiredLayouts
				);

				$profileFields->addRow(
					'profile.mobile',
					'COM_SELLACIOUS_PROFILE_FIELD_MOBILE_LABEL',
					null,
					$mobileRequiredLayouts,
					$mobileRequiredLayouts
				);

				$listingCurrency = $config->get('listing_currency');
				$userCurrency    = $config->get('user_currency');

				if (($obj->type == "seller" || $obj->type == "client") && $userCurrency)
				{
					$profileFields->addRow(
						'profile.currency',
						'COM_SELLACIOUS_PROFILE_FIELD_CURRENCY_LABEL'
					);
				}

				if ($obj->type == "seller" && $listingCurrency)
				{
					$profileFields->addRow(
						'seller.currency',
						'COM_SELLACIOUS_PROFILE_FIELD_CURRENCY_LISTING_LABEL'
					);
				}

				if ($obj->type == 'client')
				{
					$fields   = new Registry($params->get('profile_fields'));
					$selected = $fields->get('admin.account_number') === null;

					$profileFields->addRow(
						'account_number',
						'COM_SELLACIOUS_PROFILE_USER_FIELD_ACCOUNT_NUMBER_LABEL',
						['admin', 'profile'],
						null,
						$selected ? ['admin'] : null
					);
				}
			}

			$form->setFieldAttribute('parent_id', 'group', $obj->type);

			if (in_array($obj->type, array('staff', 'seller', 'manufacturer')))
			{
				$form->loadFile('category/orders_config', false);

				$statusDrawerFields = $params->get('category.order_view_settings.order_status_change_fields', '');

				if (!$statusDrawerFields)
				{
					$form->setFieldAttribute('order_status_change_fields', 'checked', 'customer_notes', 'params.category.order_view_settings');
				}
			}
		}

		// Show Translation fields
		$this->setTranslationFields($form);

		$form->setFieldAttribute('images', 'recordId', $obj->id);
		$form->setFieldAttribute('banners', 'recordId', $obj->id);
		$form->setFieldAttribute('icon', 'recordId', $obj->id);

		if ($config->get('order_status_change', 0) == 0)
		{
			/* @var JFormFieldListViewElements $orderItemCols */
			$orderItemCols = $form->getField('order_item_form_columns', 'params.category.order_view_settings');

			if ($orderItemCols)
			{
				$orderItemCols->addOption('COM_SELLACIOUS_CONFIG_ORDERS_ITEM_FORM_FIELDS_OPTION_FULFIL_NOW', ['value' => 'fulfil_now']);
			}
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to set a category as default for its type.
	 *
	 * @param   int  $id  The primary key ID for the category.
	 *
	 * @return  boolean  True if successful.
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function setDefault($id)
	{
		// Initialise variables.
		$db = $this->getDbo();

		$category = $this->getTable();

		if (!$category->load((int) $id))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CATEGORY_NOT_FOUND'));
		}

		// Detect disabled category
		if ($category->get('state') != 1)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CATEGORY_DISABLED_CANNOT_SET_DEFAULT'));
		}

		// Reset the default fields for the category type.
		$query = $db->getQuery(true);

		$query->update('#__sellacious_categories')
		      ->set('is_default = 0')
		      ->where('type = ' . $db->q($category->get('type')));

		$db->setQuery($query);
		$db->execute();

		// Set the new default category.
		$category->set('is_default', 1);
		$category->store();
		$category->store();

		// Clean the cache.
		$this->cleanCache();

		return true;
	}

	/**
	 * Method to translations fields to form
	 *
	 * @param   \JForm  $form  The category form
	 *
	 * @return  void
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function setTranslationFields(&$form)
	{
		$defLanguage = JFactory::getLanguage();
		$tag         = $defLanguage->getTag();
		$languages   = JLanguageHelper::getContentLanguages();

		$languages = array_filter($languages, function ($item) use ($tag) {
			return ($item->lang_code != $tag);
		});

		if (!empty($languages))
		{
			$form->loadFile('category/translations', false);

			// Language Tabs
			$spacer = htmlentities('<div class="container">');

			foreach ($languages as $language)
			{
				$spacer .= htmlentities('<a class="btn btn-primary margin-right-5" href="#jform_translations_' . str_replace('-', '_', $language->lang_code) . '_language_title-lbl">' . '<img src="' . JUri::root() . 'media/mod_languages/images/' . $language->image . '.gif" alt="' . $language->image . '"> ') . $language->title . htmlentities('</a>');
			}

			$spacer .= htmlentities('</div>');

			$spacerElement = new SimpleXMLElement('
				<field type="spacer" name="language_tab" label="' . $spacer . '" />
			');

			$form->setField($spacerElement, 'translations', true, 'translations');

			// Language Translation fields
			foreach ($languages as $language)
			{
				$spacer = htmlentities('<b>') . $language->title . htmlentities('</b>');

				$element = new SimpleXMLElement('
				<fields name="' . $language->lang_code . '">
					<field type="spacer" name="language_title" label="' . $spacer . '" />
					<field
						name="title"
						type="text"
						label="COM_SELLACIOUS_CATEGORY_FIELD_TITLE_LABEL"
						description="COM_SELLACIOUS_CATEGORY_FIELD_TITLE_DESC"
						class="inputbox"
					/>
					<field
						name="description"
						type="editor"
						label="COM_SELLACIOUS_CATEGORY_FIELD_DESCRIPTION_LABEL"
						description="COM_SELLACIOUS_CATEGORY_FIELD_DESCRIPTION_DESC"
						rows="5"
						height="200"
						filter="safehtml"
						class="inputbox"
					/>
					<field
						name="introtext"
						type="editor"
						label="COM_SELLACIOUS_CATEGORY_FIELD_SUMMARY_LABEL"
						description="COM_SELLACIOUS_CATEGORY_FIELD_SUMMARY_DESC"
						rows="10"
						height="300"
						filter="raw"
						class="inputbox"
					/>
				</fields>');

				$form->setField($element, 'translations', true, 'translations');
			}
		}
		else
		{
			$form->removeGroup('translations');
		}
	}

	/**
	 * Ajax query suggestion list
	 *
	 * @param   string  $key      Searched key
	 * @param   array   $ids      The preselected Ids
	 * @param   array   $offset   Search result list offset and Max number of result items to return
	 * @param   array   $types    Types of categories
	 * @param   array   $options  Array of options
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function suggest($key, $ids = null, $offset = null, $types = array(), $options = array())
	{
		// Whether to show all categories i.e. all hierarchy, parent, child etc
		$showAll = ArrayHelper::getValue($options, 'show_all', false);

		// Language to translate the categories
		$language = ArrayHelper::getValue($options, 'language');

		// Select categories up to a level, zero means all levels
		$maxLevel = ArrayHelper::getValue($options, 'max_level', 0);

		$filters = array(
			'list.select' => 'a.id, a.title, a.lft, a.rgt, a.level',
			'list.where'  => array('a.state = 1'),
			'list.order'  => 'a.lft ASC, a.title ASC',
		);

		$filters['list.where'][] = $maxLevel ? 'a.level <= ' . $maxLevel : 'a.level > 0';

		$types = array_filter($types);

		if ($types)
		{
			$filters['type'] = $types;
		}

		if ($offset && is_array($offset) && isset($offset[1]))
		{
			$filters['list.start'] = (int) $offset[0];
			$filters['list.limit'] = (int) $offset[1];
		}

		if ($ids)
		{
			$filters['id'] = $ids;
		}

		if (strlen($key))
		{
			$match = $this->_db->q('%' . $this->_db->escape($key) . '%', false);

			$filters['list.where'][] = 'a.title LIKE ' . $match;
		}

		// Intelligently disable child of self
		$disabledId = ArrayHelper::getValue($options, 'disabled_id', 0);

		if ($disabledId)
		{
			$table = JTable::getInstance('Category', 'SellaciousTable');
			$table->load($disabledId);

			$filters['list.where'][] = '(a.lft NOT BETWEEN '. $this->_db->q($table->get('lft')) .' AND '. $this->_db->q($table->get('rgt')) .')';
		}

		$items = $this->helper->category->loadObjectList($filters);

		foreach ($items as $item)
		{
			$level   = ($item->level > 1) ? (str_repeat('|&mdash; ', $item->level - 1)) : '';
			$disable = $showAll ? false : ($item->rgt - $item->lft) > 1;

			$item->tree     = $this->helper->category->getTreeLevels($item->id, true);
			$item->tree_ids = $this->helper->category->getTreeLevels($item->id, true, 'b.id');

			if ($language)
			{
				foreach ($item->tree as $key => &$tree)
				{
					$this->helper->translation->translateValue($item->tree_ids[$key], 'sellacious_categories', 'title', $tree, $language);
				}

				$this->helper->translation->translateRecord($item, 'sellacious_categories', $language);
			}

			$item->full_title      = $level . $item->title;
			$item->formatted_title = implode(' / ', $item->tree) ?: $item->title;
			$item->disabled        = (string) $disable;
		}

		// Default options
		$defaultOptions = ArrayHelper::getValue($options, 'default_options', array());

		if ($defaultOptions)
		{
			foreach ($defaultOptions as $defaultOption)
			{
				$defaultOption = (object) $defaultOption;

				if (!$ids || in_array($defaultOption->value, $ids))
				{
					$item           = new stdClass();
					$item->id       = isset($defaultOption->value) ? $defaultOption->value : '';
					$item->disabled = isset($defaultOption->disabled) ? $defaultOption->disabled : '';
					$item->title    = '<span' . (isset($defaultOption->class) ? ' class="' . $defaultOption->class . '"' : '') . '>' . $defaultOption->text . '</span>';

					array_unshift($items, $item);
				}
			}
		}

		return $items;
	}

	/**
	 * Method to change the published state of one or more records.
	 *
	 * @param   array    $pks        A list of the primary keys to change.
	 * @param   integer  $value      The value of the published state.
	 * @param   boolean  $skipItems  Whether to change published state with or without products. (For product categories)
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function publish(&$pks, $value = 1, $skipItems = true)
	{
		$dispatcher = JEventDispatcher::getInstance();
		$user       = JFactory::getUser();
		$table      = $this->getTable();
		$pks        = (array) $pks;

		$listModel = SellaciousModel::getInstance('Categories', 'SellaciousModel');
		$type      = $listModel->getState('filter.type');
		$isProduct = strpos($type, 'product/') !== false;

		// Include the plugins for the change of state event.
		JPluginHelper::importPlugin($this->events_map['change_state']);

		// Access checks.
		foreach ($pks as $i => $pk)
		{
			$table->reset();

			if ($table->load($pk))
			{
				if (!$this->canEditState($table))
				{
					// Prune items that you can't change.
					unset($pks[$i]);

					\JLog::add(\JText::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), \JLog::WARNING, 'jerror');

					return false;
				}

				// If the table is checked out by another user, drop it and report to the user trying to change its state.
				if (property_exists($table, 'checked_out') && $table->checked_out && ($table->checked_out != $user->id))
				{
					\JLog::add(\JText::_('JLIB_APPLICATION_ERROR_CHECKIN_USER_MISMATCH'), \JLog::WARNING, 'jerror');

					// Prune items that you can't change.
					unset($pks[$i]);

					return false;
				}

				/**
				 * Prune items that are already at the given state.  Note: Only models whose table correctly
				 * sets 'published' column alias (if different than published) will benefit from this
				 */
				$publishedColumnName = $table->getColumnAlias('published');

				if (property_exists($table, $publishedColumnName) && $table->get($publishedColumnName, $value) == $value)
				{
					unset($pks[$i]);

					continue;
				}
			}
		}

		// Check if there are items to change
		if (!count($pks))
		{
			return true;
		}

		// Attempt to change the state of the records.
		if (!$table->publish($pks, $value, $user->get('id')))
		{
			$this->setError($table->getError());

			return false;
		}

		// Further operations on product categories
		if ($isProduct)
		{
			// Change state of items under category (applicable only for trash state for now)
			if (($value == 0 || $value == -2) && !$skipItems)
			{
				$this->changeProductsState($pks, $value);
			}

			// Update item count and ordering based on that
			$toUpdate = $this->helper->category->getParents($pks, true);

			ProductCategoryNestedList::refreshItemCount($toUpdate);
			ProductCategoryNestedList::rebuildItemCountOrdering();
			ProductCategoryNestedList::rebuildItemCountOrdering(1, 1, 'DESC');
		}

		$context = $this->option . '.' . $this->name;

		// Trigger the change state event.
		$result = $dispatcher->trigger($this->event_change_state, array($context, $pks, $value));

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
	 * Method to delete one or more records.
	 *
	 * @param   array    $pks        An array of record primary keys.
	 * @param   boolean  $skipItems  Whether to delete with or without products. (For product categories)
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function delete(&$pks, $skipItems = true)
	{
		$deletedPks = [];
		$childIds   = [];

		$listModel = SellaciousModel::getInstance('Categories', 'SellaciousModel');
		$type      = $listModel->getState('filter.type');
		$isProduct = strpos($type, 'product/') !== false;

		foreach ($pks as $i => $pk)
		{
			// Variable assignment is required to pass array by reference
			$pk = [$pk];

			$myChildren = $this->helper->category->getChildren($pk, true);

			if (parent::delete($pk))
			{
				$deletedPks[] = $pks[$i];

				// Collect child categories to delete if we're going to delete their products as well
				if ($isProduct)
				{
					$childIds[] = $myChildren;
				}
			}
		}

		if ($isProduct && $childIds)
		{
			if (!$skipItems)
			{
				$childIds = array_reduce($childIds, 'array_merge', []);

				$this->changeProductsState($childIds, null, true);
			}

			// Attempt to remove any residual product-category records for deleted categories
			$this->unlinkProducts();
		}

		try
		{
			if (count($deletedPks) > 0)
			{
				LongTextHelper::removeTableRecords('categories', $deletedPks);
			}

			return count($pks) === count($deletedPks);
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}
	}

	/**
	 * Method rebuild the entire nested set tree.
	 *
	 * @return  boolean  False on failure or error, true otherwise.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function rebuild()
	{
		if (!parent::rebuild())
		{
			return false;
		}

		$model = SellaciousModel::getInstance('Categories', 'SellaciousModel');
		$type  = $model->getState('filter.type');

		if (strpos($type, 'product/') !== false)
		{
			ProductCategoryNestedList::refreshItemCount();
			ProductCategoryNestedList::rebuildItemCountOrdering();
			ProductCategoryNestedList::rebuildItemCountOrdering(1, 1, 'DESC');
		}

		return true;
	}

	/**
	 * Change state for (or delete) all the products in the categories
	 *
	 * @param   integer[]  $categoryIds  Ids of the categories
	 * @param   integer    $state        The value of the published state.
	 * @param   boolean    $delete       Whether to delete or trash the products, this will override $state
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	protected function changeProductsState($categoryIds, $state = null, $delete = false)
	{
		if (!$categoryIds || (is_null($state) && !$delete))
		{
			return true;
		}

		$db         = $this->getDbo();
		$dispatcher = $this->helper->core->loadPlugins();

		try
		{
			/** @var SellaciousModelProduct $productModel */
			$productModel = SellaciousModel::getInstance('Product', 'SellaciousModel');
			$categoryIds  = array_map('intval', $categoryIds);

			if ($delete)
			{
				// Delete all the products under the selected categories (assuming children are already included)
				$query = 'DELETE a FROM ' . $db->qn('#__sellacious_products', 'a')
						. ' LEFT JOIN ' . $db->qn('#__sellacious_product_categories', 'b') . ' ON b.product_id = a.id'
						. ' WHERE ' . sprintf('b.category_id IN (%s)', implode(',', $categoryIds));

				$db->setQuery($query);

				if (!$db->execute())
				{
					throw new Exception(JText::_('COM_SELLACIOUS_CATEGORIES_PRODUCTS_DELETE_ERROR'));
				}

				// Trigger the items delete event.
				$dispatcher->trigger('onItemsAfterDelete', ['com_sellacious.category.product', $categoryIds]);

				// Perform tasks after delete
				$pks = [];

				$productModel->delete($pks, true);
			}
			else
			{
				// Change state of all the products under the selected categories and their children
				$query = $db->getQuery(true);

				$query->update($db->qn('#__sellacious_categories', 'a'))
					->join('left', $db->qn('#__sellacious_categories', 'b') . ' ON b.lft >= a.lft AND b.rgt <= a.rgt')
					->join('left', $db->qn('#__sellacious_product_categories', 'c') . ' ON c.category_id = b.id')
					->join('left', $db->qn('#__sellacious_products', 'd') . ' ON d.id = c.product_id')
					->set('d.state = ' . (int) $state)
					->where(sprintf('a.id IN (%s)', implode(',', $categoryIds)))
					->where('c.product_id > 0');

				$db->setQuery($query);

				if (!$db->execute())
				{
					throw new Exception(JText::_('COM_SELLACIOUS_CATEGORIES_PRODUCTS_PUBLISH_ERROR'));
				}

				// Trigger the change state event.
				$dispatcher->trigger('onContentChangeState', ['com_sellacious.category.product', $categoryIds, $state]);

				ManufacturerRole::refreshProductCount();
				SellerRole::refreshProductCount();
			}
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		return true;
	}

	/**
	 * Remove product-category records for all deleted categories
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	protected function unlinkProducts()
	{
		$dispatcher = $this->helper->core->loadPlugins();

		$db    = $this->_db;
		$query = 'DELETE a FROM ' . $db->qn('#__sellacious_product_categories', 'a')
				. ' LEFT JOIN ' . $db->qn('#__sellacious_categories', 'b') . ' ON b.id = a.category_id'
				. ' WHERE b.state IS NULL';

		$db->setQuery($query)->execute();

		$dispatcher->trigger('onUnlinkProducts', array('com_sellacious.category'));

		return true;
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
	 * @since   2.4.2
	 */
	public function batch($commands, $pks, $contexts)
	{
		if (!count($pks))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CATEGORIES_BATCH_ACTIONS_SELECT_ITEMS'));
		}

		$type        = $this->app->input->getString('filter')['type'];
		$targetCatId = ArrayHelper::getValue($commands, 'target_category', 0, 'int');
		$targetCat   = $this->helper->category->loadObject(array('id' => $targetCatId, 'type' => $type));

		if (!$targetCat)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CATEGORY_BATCH_ERROR_INVALID_CATEGORY'));
		}

		$cats = $this->helper->category->loadColumn(array(
			'list.select' => 'a.id',
			'state'       => '1',
			'type'        => $type
		));

		$catToProcess = array_filter(
			array_intersect($pks, $cats),
			function ($catId) use ($targetCatId)
			{
				return $catId != $targetCatId;
			}
		);

		if (count($catToProcess) < 1)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CATEGORY_BATCH_ERROR_INVALID_FROM_CATEGORY'));
		}

		$transferredTotalFields   = $this->transferFieldsToCategory($catToProcess, $targetCatId);
		$transferredTotalProducts = $this->transferProductsToCategory($catToProcess, $targetCatId);

		$this->disableCategories($catToProcess);
		$this->rebuild();

		$this->app->enqueueMessage(\JText::plural('COM_SELLACIOUS_CATEGORY_BATCH_ACTION_MERGE_CATEGORIES_PRODUCTS_SUCCESS', $transferredTotalProducts, $targetCat->title));
		$this->app->enqueueMessage(\JText::plural('COM_SELLACIOUS_CATEGORY_BATCH_ACTION_MERGE_CATEGORIES_FIELDS_SUCCESS', $transferredTotalFields, $targetCat->title));
		$this->app->enqueueMessage(\JText::plural('COM_SELLACIOUS_CATEGORY_BATCH_ACTION_MERGE_CATEGORIES_DISABLED_SUCCESS', count($catToProcess)));
		$this->app->enqueueMessage(\JText::sprintf('COM_SELLACIOUS_CATEGORY_BATCH_ACTION_MERGE_CATEGORIES_CACHE_WARNING'), 'warning');

		EventHelper::trigger('onAfterBatchProcess', array('commands' => $commands, 'pks' => $pks, 'contexts' => $contexts));

		return true;
	}

	/**
	 * Transfer fields of categories to other category
	 *
	 * @param   array  $fromIds  The categories' ids from which to transfer fields
	 * @param   int    $toId     Target category id to whom fields will be transferred
	 *
	 * @return  integer
	 *
	 * @since   2.4.2
	 */
	protected function transferFieldsToCategory($fromIds, $toId)
	{
		$existing = $this->getAttachedFieldIdsOfCategory($toId);

		return $this->transferNotAttachedFieldsToCategory($fromIds, $toId, $existing);
	}

	/**
	 * Get list of already attached field ids to a category
	 *
	 * @param   int  $categoryId  The category id of which to find attached fields
	 *
	 * @return  array
	 *
	 * @since   2.4.2
	 */
	protected function getAttachedFieldIdsOfCategory($categoryId)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->select(array('field_id'))
			->from('#__sellacious_category_fields')
			->where('category_id =' . $dbo->q($categoryId));

		return $dbo->setQuery($query)->loadColumn();
	}

	/**
	 * Transfer fields of categories to other category by skipping already attached fields
	 *
	 * @param   array  $fromIds             The categories' ids from which to transfer fields
	 * @param   int    $toId                Target category id to whom fields will be transferred
	 * @param   array  $alreadyAttachedIds  The field ids which are already attached and needs to be skipped
	 *
	 * @return  integer
	 *
	 * @since   2.4.2
	 */
	protected function transferNotAttachedFieldsToCategory($fromIds, $toId, $alreadyAttachedIds)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->from('#__sellacious_category_fields')
			->select('*')
			->where('category_id IN (' . implode(',', $dbo->q($fromIds)) . ')');

		if (count($alreadyAttachedIds))
		{
			$query->where('field_id NOT IN (' . implode(',', $dbo->q($alreadyAttachedIds)) . ')');
		}

		$attachedFields    = $dbo->setQuery($query)->getIterator();
		$query             = $dbo->getQuery(true);
		$fieldsToBeUpdated = [];

		$query->update('#__sellacious_category_fields');

		$categoryUpdateCase = $fieldConfigsCase = 'CASE';

		foreach ($attachedFields as $field)
		{
			if (isset($fieldsToBeUpdated[$field->field_id]))
			{
				$fieldConfigsCase .= sprintf(' WHEN field_id = %s AND category_id = %s THEN NULL', $field->field_id, $fieldsToBeUpdated[$field->field_id]);
			}
			else
			{
				$categoryUpdateCase .= sprintf(' WHEN field_id = %s AND category_id = %s THEN %s', $field->field_id, $field->category_id, $toId);

				$fieldsToBeUpdated[$field->field_id] = $field->category_id;
			}
		}

		if ($categoryUpdateCase === 'CASE')
		{
			return 0;
		}

		$categoryUpdateCase .= ' ELSE category_id END';

		$query->set('category_id = ' . $categoryUpdateCase);

		if ($fieldConfigsCase !== 'CASE')
		{
			$fieldConfigsCase   .= ' ELSE %s END';

			$query->set('title = ' . sprintf($fieldConfigsCase, 'title'))
				->set('required = ' . sprintf($fieldConfigsCase, 'required'))
				->set('filterable = ' . sprintf($fieldConfigsCase, 'filterable'))
				->set('sortable = ' . sprintf($fieldConfigsCase, 'sortable'))
				->set('scope = ' . sprintf($fieldConfigsCase, 'scope'))
				->set('params = ' . sprintf($fieldConfigsCase, 'params'));
		}

		$dbo->setQuery($query)->execute();

		return $dbo->getAffectedRows();
	}

	/**
	 * Transfer products of categories to other category
	 *
	 * @param   array  $fromIds  The categories' ids from which to transfer products
	 * @param   int    $toId     Target category id to whom products will be transferred
	 *
	 * @return  integer
	 *
	 * @since   2.4.2
	 */
	protected function transferProductsToCategory($fromIds, $toId)
	{
		$existing = $this->getAttachedProductIdsOfCategory($toId);
		$affected = $this->transferNotAttachedProductsToCategory($fromIds, $toId, $existing);

		$this->detachCategoriesFromProducts($fromIds, $existing);

		return $affected;
	}

	/**
	 * Get list of already attached product ids to a category
	 *
	 * @param   int  $categoryId  The category id of which to find attached products
	 *
	 * @return  array
	 *
	 * @since   2.4.2
	 */
	protected function getAttachedProductIdsOfCategory($categoryId)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->select(array('product_id'))
			->from('#__sellacious_product_categories')
			->where('category_id =' . $dbo->q($categoryId));

		return $dbo->setQuery($query)->loadColumn();
	}

	/**
	 * Transfer products of categories to other category by skipping product ids
	 *
	 * @param   array  $fromIds             The categories' ids from which to transfer products
	 * @param   int    $toId                Target category id to whom products will be transferred
	 * @param   array  $alreadyAttachedIds  The product ids which are already attached and needs to be skipped
	 *
	 * @return  integer
	 *
	 * @since   2.4.2
	 */
	protected function transferNotAttachedProductsToCategory($fromIds, $toId, $alreadyAttachedIds)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->from('#__sellacious_product_categories')
			->select('*')
			->where('category_id IN (' . implode(',', $dbo->q($fromIds)) . ')');

		if (count($alreadyAttachedIds))
		{
			$query->where('product_id NOT IN (' . implode(',', $dbo->q($alreadyAttachedIds)) . ')');
		}

		$attachedCategories = $dbo->setQuery($query)->getIterator();
		$query              = $dbo->getQuery(true);
		$updates            = [];

		$query->update('#__sellacious_product_categories');

		$updateCase = 'CASE';

		foreach ($attachedCategories as $category)
		{
			if (!isset($updates[$category->product_id]))
			{
				$updateCase .= sprintf(' WHEN category_id = %s AND product_id = %s THEN %s', $category->category_id, $category->product_id, $toId);

				$updates[$category->product_id] = $category->category_id;
			}
		}

		if ($updateCase === 'CASE')
		{
			return 0;
		}

		$updateCase .= ' ELSE category_id END';

		$query->set('category_id = ' . $updateCase);

		$dbo->setQuery($query)->execute();

		return $dbo->getAffectedRows();
	}

	/**
	 * Detach categories from products
	 *
	 * @param   array  $categoryIds  The categories' ids to detach
	 * @param   array  $productIds   The products ids to detach
	 *
	 * @return  void
	 *
	 * @since   2.4.2
	 */
	protected function detachCategoriesFromProducts($categoryIds, $productIds)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->delete('#__sellacious_product_categories');

		if (count($productIds) > 0)
		{
			$query->where('product_id IN (' . implode(',', $dbo->q($productIds)) . ')');
		}

		if (count($categoryIds) > 0)
		{
			$query->where('category_id IN (' . implode(',', $dbo->q($categoryIds)) . ')');
		}

		$dbo->setQuery($query)->execute();
	}

	/**
	 * Disable given categories
	 *
	 * @param   array  $cats  The categories' ids to disable
	 *
	 * @return  void
	 *
	 * @since   2.4.2
	 */
	protected function disableCategories($cats)
	{
		$dbo   = JFactory::getDbo();
		$query = $dbo->getQuery(true);

		$query->where('id IN (' . implode(',', $dbo->q($cats)) . ')')
			->update('#__sellacious_categories')
			->set('state = 0');

		$dbo->setQuery($query)->execute();
	}
}
