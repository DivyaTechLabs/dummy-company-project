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
use Sellacious\Config\ConfigHelper;
use Sellacious\CustomField\Category\CategoryCustomFieldCollection;
use Sellacious\CustomField\CustomFieldXmlHelper;
use Sellacious\Media\Upload\UploaderForm;

/**
 * Sellacious model.
 *
 * @since   2.4.0
 */
class SellaciousModelVariant extends SellaciousModelAdmin
{
	/**
	 * Seller user id
	 *
	 * @var    int
	 * @since  2.4.0
	 */
	protected $seller_uid;

	/**
	 * Method to auto-populate the model state.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function populateState()
	{
		parent::populateState();

		$id        = $this->app->getUserStateFromRequest('com_sellacious.edit.variant.id', 'id', 0, 'int');
		$productId = $this->app->getUserStateFromRequest('com_sellacious.edit.variant.product_id', 'product_id', 0, 'int');
		$sellerUid = $this->app->getUserStateFromRequest('com_sellacious.edit.variant.seller_uid', 'seller_uid', 0, 'int');

		$this->state->set('variant.id', $id);
		$this->state->set('variant.productId', $productId);
		$this->state->set('variant.sellerUid', $sellerUid);
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canDelete($record)
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($canDo->get('variant.delete'))
		{
			return true;
		}

		return $canDo->get('variant.delete.own') && $this->helper->product->isOwner(JFactory::getUser()->id, $record->product_id);
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object $record A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canEditState($record)
	{
		return $this->helper->access->check('variant.edit.state');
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
	 * @since   2.4.0
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		parent::preprocessData($context, $data, $group);

		$data             = is_array($data) ? ArrayHelper::toObject($data) : $data;
		$data->product_id = isset($data->product_id) ? $data->product_id : $this->state->get('variant.productId');
		$data->variant_id = $data->id;

		$variant_id = $data->variant_id;
		$seller_uid = $this->state->get('variant.sellerUid');
		$seller     = $this->helper->variant->getSellerAttributes($variant_id, $seller_uid);

		$data->barcodes = $this->helper->product->getBarcodes(0, $variant_id);

		if ($seller)
		{
			$seller->barcodes = $this->helper->product->getBarcodes(0, $variant_id, $seller_uid);
		}

		$data->seller = $seller;
	}

	/**
	 * Method to allow derived classes to preprocess the form.
	 *
	 * @param   JForm   $form   A JForm object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception if there is an error in the form event.
	 *
	 * @see     JFormField
	 *
	 * @since   2.4.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		// Todo: Variant owned by, and variant x-ref edits e.g. - primary variant
		if (!$canDo->some(array('variant.edit.state', 'variant.edit.state.own')))
		{
			$form->removeField('state', 'variant');
		}

		$me           = JFactory::getUser();
		$variant      = new Registry($data);
		$variantId    = $variant->get('id', 0);
		$productId    = $variant->get('product_id', 0);
		$productId    = $productId ?: $this->state->get('variant.productId');
		$sellerUid    = $this->state->get('variant.sellerUid');
		$sellerUid    = !is_null($sellerUid) ? $sellerUid : $this->app->getUserStateFromRequest('com_sellacious.edit.variant.seller_uid', 'seller_uid', 0, 'int');
		$categories   = $this->helper->product->getCategories($productId);
		$product      = $this->helper->product->getItem($productId);
		$product_type = $product->type;
		$isOwner      = $this->helper->product->isOwner($me->id, $productId);

		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

		$config = ConfigHelper::getInstance('com_sellacious');

		$readOnly    = $config->get('inaccessible_product_fields', 0) == 1;
		$variantEdit = $canDo->get('variant.edit') || ($canDo->get('variant.edit.own') && $isOwner);
		$sellerEdit  = $canLA || ($canLPO && $isOwner) || ($canLO && $sellerUid == $me->id);

		$stockHandling = $this->helper->product->getStockHandling($productId, $sellerUid);
		list($allowStock) = $stockHandling;

		$language = $product->language;
		$language = $language ?: JFactory::getLanguage()->getTag();

		if ($product_type == 'electronic' && $sellerUid)
		{
			$types = $config->get('eproduct_file_type', array());
			$types = empty($types) ? array('image', 'document', 'archive', 'audio', 'video') : (array) $types;

			$form->setFieldAttribute('eproduct', 'filetype', implode(',', $types));
			$form->setFieldAttribute('eproduct', 'product_id', $productId);
			$form->setFieldAttribute('eproduct', 'variant_id', $variantId);
			$form->setFieldAttribute('eproduct', 'seller_uid', $sellerUid);
		}
		else
		{
			$form->removeField('eproduct');
		}

		if ($sellerEdit && $allowStock)
		{
			$form->loadFile('variant/seller');
		}

		$fields = new CategoryCustomFieldCollection($categories);
		$fields->setScopes(array('variant'))->includeGlobal('product')->setGrouped(true);

		$xmlElement = CustomFieldXmlHelper::getFieldsXml($fields, 'variants', 'COM_SELLACIOUS_PRODUCT_FIELDSET_SPECIFICATIONS', 'variant_fields', $language);
		$form->load($xmlElement);

		$form->setFieldAttribute('images', 'recordId', $variant->get('id'));
		$form->setFieldAttribute('eproduct', 'variant_id', $variant->get('id'));

		$editFields = $config->get('product_fields');
		$editFields = new Registry($editFields);
		$editCols   = $editFields->extract($product_type) ?: new Registry;

		if (!$editCols->get('product_features'))
		{
			$form->removeField('features');
		}
		elseif ($config->get('product_features_allow_html', 0))
		{
			$form->setFieldAttribute('features', 'filter', 'safehtml');
		}

		$barcodeTypes    = $this->helper->product->getBarcodeTypes(false);
		$allowedBarcodes = $this->helper->product->getAllowedBarcodeTypes($categories, true);

		if (!$editCols->get('product_barcode'))
		{
			$form->removeGroup('barcodes');
		}
		else
		{
			foreach ($barcodeTypes as $barcodeType => $scopes)
			{
				$type = (count($scopes) > 1 && in_array('product', $scopes)) ? 'product_' . $barcodeType : $barcodeType;

				if (!in_array($type, $allowedBarcodes))
				{
					$form->removeField($barcodeType, 'barcodes');
				}
			}
		}

		if (!$editCols->get('seller_barcode'))
		{
			$form->removeGroup('seller.barcodes');
		}
		else
		{
			foreach ($barcodeTypes as $barcodeType => $scopes)
			{
				$type = (count($scopes) > 1 && in_array('seller', $scopes)) ? 'seller_' . $barcodeType : $barcodeType;

				if (!in_array($type, $allowedBarcodes))
				{
					$form->removeField($barcodeType, 'seller.barcodes');
				}
			}
		}

		$allowImageUrl = $config->get('allow_url_in_product_images', false);

		if ($allowImageUrl)
		{
			$form->setFieldAttribute('images', 'allowUrl', 'true');
		}

		if ($variantId && !$variantEdit && $readOnly)
		{
			foreach ($form->getFieldset('variant') as $variantField)
			{
				$name = $variantField->getAttribute('name');
				$type = $variantField->getAttribute('type');

				if ($type == 'fileplus')
				{
					$form->setFieldAttribute($name, 'disabled', true);
				}
				else
				{
					$form->setFieldAttribute($name, 'readonly', true);
					$form->setFieldAttribute($name, 'readonly', true, 'barcodes');
					$form->setFieldAttribute($name, 'readonly', true, 'params');
				}
			}

			foreach ($form->getFieldset('variants') as $specField)
			{
				$name      = $specField->getAttribute('name');
				$type      = $specField->getAttribute('type');
				$attribute = in_array($type, array('checkbox','checkboxes', 'location', 'unitcombo')) ? 'disabled' : 'readonly';

				$form->setFieldAttribute($name, $attribute, true, 'variant_fields');
			}
		}

		// Setup core unique fields
		$uniqueFields = (array) $config->get('product_unique_fields', array());

		foreach ($uniqueFields as $uniqueField)
		{
			$field = explode('.', $uniqueField);

			if (!$field)
			{
				continue;
			}

			if ($field[0] == 'basic')
			{
				array_shift($field);
			}

			$fieldName = end($field);
			$groupName = count($field) > 2 ? $field[0] . '.' . $field[1] : $field[0];

			$isFieldReadOnly = $form->getFieldAttribute($fieldName, 'readonly', null, $groupName);

			// No validation for readonly field
			if ($isFieldReadOnly)
			{
				continue;
			}

			$form->setFieldAttribute($fieldName, 'validate', 'uniquefield', $groupName);

			// Add class to field
			$classes   = explode(' ', $form->getFieldAttribute($fieldName, 'class', null, $groupName));
			$classes[] = 'validate-unique';

			$form->setFieldAttribute($fieldName, 'class', implode(' ', $classes), $groupName);
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to save the form data
	 *
	 * @param   array  $data  The form data
	 *
	 * @return  bool
	 * @throws  Exception
	 */
	public function save($data)
	{
		$pk        = ArrayHelper::getValue($data, 'id', $this->getState('variant.id'), 'int');
		$variantId = ArrayHelper::getValue($data, 'variant_id', 0);
		$fields    = ArrayHelper::getValue($data, 'variant_fields', array(), 'array');
		$eProducts = ArrayHelper::getValue($data, 'eproduct', array(), 'array');
		$seller    = ArrayHelper::getValue($data, 'seller', array(), 'array');
		$barcodes  = ArrayHelper::getValue($data, 'barcodes', array(), 'array');

		$this->helper->core->loadPlugins('sellacious');

		unset($data['fields']);
		unset($data['barcodes']);

		$isNew = $pk == 0;
		$table = $this->getTable();

		if (!$isNew)
		{
			$table->load($pk);
		}

		/**
		 * If the product is electronic also save the e-products
		 * Product Id etc is already bound to each of these as the rows are created beforehand. Maybe we should unset those to prevent changes?
		 *
		 * Todo: Add validation check whether its permitted and applicable for this variant
		 */
		$eProducts = array_filter($eProducts);

		foreach ($eProducts as $eproduct)
		{
			$tableM = $this->getTable('EProductMedia');

			$eproduct['is_latest'] = isset($eproduct['is_latest']) ? $eproduct['is_latest'] : 0;
			$eproduct['state']     = isset($eproduct['state']) ? $eproduct['state'] : 0;

			$tableM->load($eproduct['id']);
			$tableM->bind($eproduct);
			$tableM->check();
			$tableM->store();
		}

		$table->bind($data);

		// Variant ownership is inherited from product so no need to set here

		$table->check();
		$table->store();

		$config                 = ConfigHelper::getInstance('com_sellacious');
		$allowedImageExtensions = $config->get('allowed_image_extensions');

		try
		{
			$form     = new UploaderForm;
			$_options = (array) $data['images'];

			$form->setControl('jform.images')
				->setTableName('variants')
				->setContext('images')
				->setRecordId($table->get('id'))
				->setExtensions(explode(',', $allowedImageExtensions))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'warning');
		}

		// Update state beforehand
		$this->state->set($this->getName() . '.id', $table->get('id'));

		// Variant Barcodes
		if ($barcodes)
		{
			$this->helper->product->saveBarcodes($barcodes, 0, $table->get('id'));
		}

		// Seller attributes
		if (!empty($seller))
		{
			$sellerUid      = $this->state->get('variant.sellerUid');
			$sellerBarcodes = ArrayHelper::getValue($seller, 'barcodes', array());
			unset($seller['barcodes']);

			$this->helper->variant->setSellerAttributes($table->get('id'), $sellerUid, $seller);

			// Save variant seller barcodes
			if ($sellerBarcodes)
			{
				$this->helper->product->saveBarcodes($sellerBarcodes, 0, $table->get('id'), $sellerUid);
			}
		}

		$this->helper->variant->setSpecifications($table->get('id'), $fields);

		if ($this->app->input->get('task') == 'save2copy')
		{
			$this->copyMedia('variants', $variantId, $table->get('id'));
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.variant', $table, $isNew));

		return true;
	}

	/**
	 * Method to copy media from one record to another
	 *
	 * @param   string  $tableName
	 * @param   int     $recordId
	 * @param   int     $newId
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function copyMedia($tableName, $recordId, $newId)
	{
		$filter = array('list.select' => 'a.id', 'table_name' => $tableName, 'record_id' => $recordId);
		$pks    = $this->helper->media->loadColumn($filter);

		foreach ($pks as $mediaId)
		{
			$this->helper->media->copy($mediaId, $newId);
		}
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
	 * @since   2.4.0
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);

		$variant_fields = $this->helper->variant->getSpecifications($item->get('id', 0), false);

		$item->set('variant_fields', $variant_fields);
		$item->set('eproducts', $this->helper->product->getEProductMedia($item->get('product_id', 0), $item->get('id', 0), $item->get('seller_uid')));

		return $item;
	}
}
