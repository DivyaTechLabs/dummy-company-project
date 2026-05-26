<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\Builder\ProductsCacheBuilder;
use Sellacious\Cache\Record\ProductCacheRecord;
use Sellacious\Config\ConfigHelper;
use Sellacious\CustomField\Category\CategoryCustomFieldCollection;
use Sellacious\CustomField\CustomFieldXmlHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroupBatch;
use Sellacious\Media\MediaCleanup;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\NestedList\Category\Product\ProductCategoryNestedList;
use Sellacious\Price\PriceHelper;
use Sellacious\Product\Seller\PsxExtras;
use Sellacious\User\UserRole\ManufacturerRole;
use Sellacious\User\UserRole\SellerRole;

/**
 * Sellacious model.
 *
 * @since   1.0.0
 */
class SellaciousModelProduct extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  bool  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   12.2
	 */
	protected function canDelete($record)
	{
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($canDo->get('product.delete'))
		{
			return true;
		}

		return $canDo->get('product.delete.own') && $this->helper->product->isOwner(JFactory::getUser()->id, $record->id, $record->owned_by, $record->manufacturer_id);
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
	 *
	 * @return  boolean  True if allowed to change the state of the record. Defaults to the permission for the component.
	 *
	 * @since   1.0.0
	 */
	protected function canEditState($record)
	{
		$me    = JFactory::getUser();
		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($record->state == 0 || $record->state == 1 || $record->state == 2 || $record->state == -2)
		{
			if ($canDo->get('product.edit.state'))
			{
				return true;
			}

			return $canDo->get('product.edit.state.own') &&
				$this->helper->product->isOwner($me->id, $record->id, $record->owned_by, $record->manufacturer_id);
		}
		else
		{
			return $canDo->get('product.approve');
		}
	}

	/**
	 * Return a product item
	 *
	 * @param   int  $pk  The id of the primary key.
	 *
	 * @return  stdClass
	 *
	 * @since   1.0.0
	 */
	public function getItem($pk = null)
	{
		static $cache;

		$pk = (!empty($pk)) ? $pk : (int) $this->getState('product.id');

		if (empty($cache[$pk]))
		{
			$item = new stdClass;

			$item->id         = $pk;
			$item->basic      = $this->helper->product->getItem($pk);
			$item->categories = $this->helper->product->getCategories($pk);
			$item->language   = $item->basic->language;

			$cache[$pk] = $item;
		}

		return $cache[$pk];
	}

	/**
	 * Method to get the data that should be injected in the form.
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
		if ($wasArray = is_array($data))
		{
			$data = ArrayHelper::toObject($data);
		}

		// Enforce type if configured so
		$me     = JFactory::getUser();
		$config = ConfigHelper::getInstance('com_sellacious');

		$product_type         = $config->get('allowed_product_type', 'both');
		$allow_package        = $config->get('allowed_product_package', 1);
		$default_product_type = $config->get('default_product_type', 'physical');

		if (!isset($data->basic->type))
		{
			if ($product_type == 'both')
			{
				$data->basic->type = $default_product_type;
			}
			else
			{
				$data->basic->type = $product_type;
			}
		}

		if ($data->basic->type == 'package' && $allow_package)
		{
			// For package type product there is only one seller, so we load that
			if (!isset($data->seller_uid))
			{
				$sellerUids       = $this->helper->product->getSellerUids($data->id, false);
				$data->seller_uid = $sellerUids[0];
				$data->seller     = $this->helper->product->getSellerAttributesByType($data->id, $data->seller_uid, $data->basic->type);
			}
		}
		elseif (($product_type == 'physical' || $product_type == 'electronic'))
		{
			// If only a one specific type is allowed enforce it
			$data->basic->type = $product_type;
		}
		elseif (!($data->basic->type == 'physical' || $data->basic->type == 'electronic'))
		{
			// If not a package, and not from of the allowed ones then clear selected
			$data->basic->type = null;
		}

		// Get the attributes pertinent to the specific product type attribution
		if (($data->basic->type == 'physical' && empty($data->physical))
			|| ($data->basic->type == 'electronic' && empty($data->electronic))
			|| ($data->basic->type == 'package' && empty($data->package))
		)
		{
			$data->{$data->basic->type} = $this->helper->product->getAttributesByType($data->id, $data->basic->type);
		}

		$canDo = AccessHelper::getAllowed('com_sellacious');
		$isNew = $data->id == 0;

		if ($isNew)
		{
			$basicEdit = $canDo->some(array('product.create', 'product.create.own'));
		}
		else
		{
			$isOwner   = $this->helper->product->isOwner($me->id, $data->id, $data->basic->owned_by, @$data->basic->manufacturer_id);
			$basicEdit = $canDo->get('product.edit') || ($isOwner && $canDo->get('product.edit.own'));
		}

		if ($basicEdit && isset($data->basic) && empty($data->basic->marketplace_sku))
		{
			$data->basic->marketplace_sku = $this->helper->product->generateUniqueSerial($data->id);
		}

		if (!$canDo->get('product.edit') && $isNew && $this->helper->seller->isAllowedOnlySelfManufactured($me->id))
		{
			$data->basic->manufacturer_id = $this->helper->manufacturer->is($me->id) ? $me->id : 0;
		}

		$data->basic->barcodes = $this->helper->product->getBarcodes($data->id);

		// Get the product specifications
		if (!empty($data->id) && empty($data->specifications))
		{
			$data->specifications = $this->helper->field->getValue('products', $data->id);
		}

		$this->setActiveSeller($data);

		$this->app->setUserState('com_sellacious.edit.product.seller_uid', $data->seller_uid);

		if ($data->seller_uid)
		{
			// Seller was just selected or changed?
			if (empty($data->seller))
			{
				// Reset price if seller switched and load the seller specific attributes
				$data->prices = null;
				$data->seller = $this->helper->product->getSellerAttributesByType($data->id, $data->seller_uid, $data->basic->type);

				$data->seller->phone = $data->seller->mobile;
			}

			$categories = isset($data->categories) ? $data->categories : array();
			$categories = is_string($categories) ? explode(',', $categories) : (array) $categories;
			$priceTypes = PriceHelper::getAllowed($categories, $data->seller_uid);

			// If there is only one available price type, then select it as default
			if (count($priceTypes) == 1)
			{
				$data->seller->pricing_type = reset($priceTypes);
			}

			if (!empty($data->seller->pricing_type))
			{
				try
				{
					$priceHandler = PriceHelper::getHandler($data->seller->pricing_type);

					$priceHandler->processFormData($data, isset($data->id) ? $data->id : 0, $data->seller_uid);
				}
				catch (Exception $e)
				{
					$this->app->enqueueMessage($e->getMessage(), 'warning');
				}
			}

			$data->seller->barcodes = $this->helper->product->getBarcodes($data->id, 0, $data->seller_uid);

			// Extras
			$data->psx_extras = PsxExtras::getByProductSeller((int) $data->id, (int) $data->seller_uid);
		}

		if ($data->id > 0)
		{
			$config   = JFactory::getConfig();
			$limit    = $config->get('list_limit', 20);
			$language = empty($data->language) ? JFactory::getLanguage()->getTag() : $data->language;
			$variants = $this->helper->product->getVariants($data->id, true, false, $language, 0, $limit);
			$total    = $this->helper->variant->count(array('product_id' => $data->id));

			$data->variants['language'] = $language;
			$data->variants['items']    = $variants;
			$data->variants['total']    = $total;

			if (isset($data->prices->variants))
			{
				$data->variants['prices'] = $data->prices->variants;
			}
		}

		$cache = new ProductCacheRecord($data->id);

		$cache->getRecords();

		foreach ($data->variants['items'] ?? [] as $variant)
		{
			$variant->invalid_reason = $cache->getInvalidReasonsFromCode(sprintf('P%dV%dS%d', $data->id, $variant->id, $data->seller_uid));
		}

		if ($wasArray)
		{
			$data = ArrayHelper::fromObject($data);
			$data = ArrayHelper::toObject($data, 'stdClass', false);
		}

		parent::preprocessData($context, $data, $group);
	}

	/**
	 * Select and validate active seller to edit listing in product edit form
	 *
	 * @param   stdClass  $data
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function setActiveSeller($data)
	{
		$me     = JFactory::getUser();
		$config = ConfigHelper::getInstance('com_sellacious');
		$canDo  = AccessHelper::getAllowed('com_sellacious');

		$canCA = $canDo->get('listing.create');
		$canCP = $canDo->get('listing.create.product.own');
		$canCO = $canDo->get('listing.create.own');
		$canEA = $canDo->get('listing.edit');
		$canEP = $canDo->get('listing.edit.product.own');
		$canEO = $canDo->get('listing.edit.own');

		$productId   = $data->id;
		$sellerUid   = 0;
		$isSeller    = $this->helper->seller->is();
		$isOwner     = $this->helper->product->isOwner($me->id, $productId);
		$multiSeller = $config->get('multi_seller');

		// Find active seller, if any
		if ($multiSeller == 0)
		{
			$uid = $config->get('default_seller');
		}
		elseif (isset($data->seller_uid))
		{
			$uid = $data->seller_uid;
		}
		else
		{
			$uid = $this->app->getUserState('com_sellacious.edit.product.seller_uid');
		}

		// Validate active seller, if any and accept or reject
		if ($uid)
		{
			$filter = array(
				'list.select' => 'a.id',
				'list.from'   => '#__sellacious_product_sellers',
				'product_id'  => $productId,
				'seller_uid'  => $uid,
			);
			$old    = $this->helper->product->loadResult($filter);

			if ($old)
			{
				$allow = $canEA || ($canEP && $isOwner) || ($canEO && $uid == $me->id);
			}
			else
			{
				$allow = $canCA || ($canCP && $isOwner) || ($canCO && $uid == $me->id);
			}

			if ($allow)
			{
				$sellerUid = $uid;
			}
		}

		// If no active seller or we rejected it, see if we need to preselect oneself (for seller only)
		if ($multiSeller && $isSeller && $sellerUid == 0 && !($canEA || $canCA) && !($isOwner && ($canEP || $canCP)))
		{
			$filter = array(
				'list.select' => 'a.id',
				'list.from'   => '#__sellacious_product_sellers',
				'product_id'  => $productId,
				'seller_uid'  => $me->id,
			);
			$old    = $this->helper->product->loadResult($filter);

			if ($old ? $canEO : $canCO)
			{
				$sellerUid = $me->id;
			}
		}

		if ($sellerUid)
		{
			$mfrId = isset($data->basic->manufacturer_id) ? $data->basic->manufacturer_id : null;
			$mfrId = $mfrId ?: $this->helper->product->loadResult(array('list.select' => 'a.manufacturer_id', 'id' => $productId));
			$allow = $this->helper->seller->isListingAllowedForManufacturer($sellerUid, $mfrId);

			$sellerUid = $allow ? $sellerUid : 0;
		}

		if ($uid && $uid != $sellerUid)
		{
			$this->app->setUserState('com_sellacious.edit.product.seller_uid', null);

			$msg = JText::_('COM_SELLACIOUS_PRODUCT_LISTING_NOT_ALLOWED' . ($old ? '_EDIT' : '_CREATE') . ($uid == $me->id ? '_SELF' : ''));

			$this->app->enqueueMessage($msg, 'warning');
		}

		$data->seller_uid = $sellerUid;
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
	 * @since   1.0.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		$me       = JFactory::getUser();
		$canDo    = AccessHelper::getAllowed('com_sellacious');
		$config   = ConfigHelper::getInstance('com_sellacious');
		$registry = new Registry($data);
		$isNew    = $registry->get('id', 0) == 0;

		if ($isNew)
		{
			$form->setFieldAttribute('id', 'type', 'hidden');
		}

		$language      = $registry->get('language', JFactory::getLanguage()->getTag());
		$product_type  = $registry->get('basic.type', 'physical');
		$type_allowed  = $config->get('allowed_product_type', 'both');
		$allow_package = $config->get('allowed_product_package', 1);

		// If only a specific type is allowed, disallow change BUT if package is allowed then we still show list
		if (!$allow_package && ($type_allowed == 'physical' || $type_allowed == 'electronic'))
		{
			$form->setFieldAttribute('type', 'type', 'hidden', 'basic');
		}

		// If allowed then extend with edit form
		$allowCreate = $canDo->some(array('product.create', 'product.create.own'));
		$isOwner     = $this->helper->product->isOwner($me->id, $registry->get('id'), $registry->get('basic.owned_by'), $registry->get('basic.manufacturer_id'));

		$readOnly  = $config->get('inaccessible_product_fields', 0) == 1;
		$basicEdit = $isNew ? $allowCreate : $canDo->get('product.edit') || ($isOwner && $canDo->get('product.edit.own'));

		$variantEdit  = $canDo->some(array('variant.create', 'variant.edit', 'variant.edit.own'));
		$multiVariant = $config->get('multi_variant', 0);

		if ($product_type)
		{
			// Disable type change at all after save.
			if (!$isNew)
			{
				$form->setFieldAttribute('type', 'type', 'hidden', 'basic');
				$form->setFieldAttribute('type', 'readonly', 'true', 'basic');
			}

			$product_id  = $registry->get('id');
			$seller_uid  = $registry->get('seller_uid');
			$categoryIds = $registry->get('categories');
			$categoryIds = is_string($categoryIds) ? explode(',', $categoryIds) : (array) $categoryIds;

			$form->setFieldAttribute('language', 'product_id', $product_id);

			if ($basicEdit || $readOnly)
			{
				$form->loadFile('product/basic');

				if ($isNew)
				{
					$form->removeField('marketplace_sku', 'basic');
				}
				else
				{
					// Editing serial allowed but shouldn't be empty
					$form->setFieldAttribute('marketplace_sku', 'readonly', 'false', 'basic');
					$form->setFieldAttribute('marketplace_sku', 'required', 'true', 'basic');
				}

				if (!$canDo->get('product.edit') && $this->helper->seller->isAllowedOnlySelfManufactured($me->id))
				{
					if ($this->helper->manufacturer->is($me->id))
					{
						$form->setFieldAttribute('manufacturer_id', 'type', 'hidden', 'basic');
						$form->setFieldAttribute('manufacturer_id', 'default', $me->id, 'basic');
					}
					else
					{
						$form->setFieldAttribute('manufacturer_id', 'default', '', 'basic');
					}
				}

				if ($config->get('product_introtext_allow_html'))
				{
					$form->setFieldAttribute('introtext', 'filter', 'safehtml', 'basic');
				}

				if ($config->get('product_category_required'))
				{
					$form->setFieldAttribute('categories', 'required', 'true');
				}

				if ($config->get('product_mfr_required'))
				{
					$form->setFieldAttribute('manufacturer_id', 'required', 'true', 'basic');
				}

				$form->setFieldAttribute('attachments', 'recordId', $product_id, 'basic');
				$form->setFieldAttribute('images', 'recordId', $product_id, 'basic');
				$form->setFieldAttribute('primary_image', 'recordId', $product_id, 'basic');
				$form->setFieldAttribute('datasheet', 'recordId', $product_id, 'basic');

				if ($product_type == 'physical')
				{
					$form->loadFile('product/physical');

					$form->setFieldAttribute('categories', 'group', 'product/physical');
					$form->removeField('package_note', 'no_seller');
				}
				elseif ($product_type == 'electronic')
				{
					$form->loadFile('product/electronic');

					$form->setFieldAttribute('categories', 'group', 'product/electronic');
					$form->removeField('package_note', 'no_seller');
				}
				elseif ($product_type == 'package')
				{
					// Allow both type of categories for now
					$form->setFieldAttribute('categories', 'group', 'product/physical;product/electronic');
				}

				// Core (+ variant @20150903@) fields defined in all the categories in hierarchy defines the specifications
				$showVariant = $config->get('show_variant_specifications', true);
				$specTypes   = $showVariant ? array('core', 'variant') : array('core');

				$fields = new CategoryCustomFieldCollection($categoryIds);
				$fields->setScopes($specTypes)->includeGlobal('product')->setGrouped(true);

				$xmlElement = CustomFieldXmlHelper::getFieldsXml($fields,'specifications', 'COM_SELLACIOUS_PRODUCT_FIELDSET_SPECIFICATIONS', 'specifications', $language);
				$form->load($xmlElement);

				// If there are multiple categories in product, global setting will be used
				$categoryId  = count($categoryIds) == 1 ? $categoryIds[0] : 0;
				$qtyOverride = $config->get('product_qty_product_override', 1);
				$qtyOverride = $categoryId ? $this->helper->category->getCategoryParam($categoryId, 'product_qty_product_override', $qtyOverride, true) : $qtyOverride;
				$allowOther  = $categoryId ? $this->helper->category->getCategoryParam($categoryId, 'allow_other_qty_title_in_product', 1, true) : 1;

				if ($qtyOverride)
				{
					$form->loadFile('product/quantity_setting');

					if (!$allowOther)
					{
						$form->setFieldAttribute('product_qty_title', 'allow_other', 'false', 'basic.params');
						$form->removeField('product_qty_title_other', 'basic.params');
					}
				}

				$allowImageUrl         = $config->get('allow_url_in_product_images', false);
				$allowImageAttachments = $config->get('allow_url_in_product_attachments', false);

				if ($allowImageUrl)
				{
					$form->setFieldAttribute('primary_image', 'allowUrl', 'true', 'basic');
					$form->setFieldAttribute('images', 'allowUrl', 'true', 'basic');
				}

				if ($allowImageAttachments)
				{
					$form->setFieldAttribute('attachments', 'allowUrl', 'true', 'basic');
					$form->setFieldAttribute('datasheet', 'allowUrl', 'true', 'basic');
				}

				// Set allowed extensions
				$attachExt = $config->get('allowed_attachment_extensions', 'webm,jpg,png,jpeg,gif,doc,docx,csv,xls,xlsx,ppt,pptx,pdf,pdfx,txt');
				$imgExt    = $config->get('allowed_image_extensions', 'jpg,png,jpeg,gif,webp,svg');

				$form->setFieldAttribute('attachments', 'extensions', $attachExt, 'basic');
				$form->setFieldAttribute('primary_image', 'extensions', $imgExt, 'basic');
				$form->setFieldAttribute('images', 'extensions', $imgExt, 'basic');

				if (!$basicEdit && $readOnly)
				{
					foreach ($form->getFieldset('basic') as $basicField)
					{
						$name = $basicField->getAttribute('name');

						$form->setFieldAttribute($name, 'readonly', true, 'basic');
						$form->setFieldAttribute($name, 'readonly', true, 'basic.barcodes');
						$form->setFieldAttribute($name, 'readonly', true, 'basic.params');
						$form->setFieldAttribute($name, 'readonly', true, $product_type);
						$form->setFieldAttribute($name, 'readonly', true);
					}

					foreach ($form->getFieldset('specifications') as $specField)
					{
						$name      = $specField->getAttribute('name');
						$type      = $specField->getAttribute('type');
						$attribute = in_array($type, array('checkbox','checkboxes', 'location', 'unitcombo')) ? 'disabled' : 'readonly';

						$form->setFieldAttribute($name, $attribute, true, 'specifications');
					}

					foreach ($form->getFieldset($product_type) as $typeField)
					{
						$name      = $typeField->getAttribute('name');
						$fieldType = $typeField->getAttribute('type');
						$attribute = $fieldType == 'MultiVariantProduct' ? 'disabled' : 'readonly';

						$form->setFieldAttribute($name, $attribute, true, $product_type);
					}

					$form->setFieldAttribute('categories', 'disabled', true);
					$form->setFieldAttribute('parent_id', 'disabled', true, 'basic');
					$form->setFieldAttribute('length', 'disabled', true, 'physical');
					$form->setFieldAttribute('width', 'disabled', true, 'physical');
					$form->setFieldAttribute('height', 'disabled', true, 'physical');
					$form->setFieldAttribute('weight', 'disabled', true, 'physical');
				}
			}
			else
			{
				$form->setFieldAttribute('id', 'type', 'hidden');
			}

			if (!$isNew && ($variantEdit || $readOnly) && $multiVariant)
			{
				// This is now just a dummy form so as show the Variants tab
				$form->loadFile('product/variant');

				$form->setFieldAttribute('variants', 'product_id', $product_id);
				$form->setFieldAttribute('variants', 'seller_uid', $seller_uid);
			}

			$form->setFieldAttribute('seller_uid', 'product_id', $product_id);

			$multiSeller = $config->get('multi_seller', 0);

			// If Seller cannot be switched, hide the list
			$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
			$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
			$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

			// If I cannot change seller/prices/shipping remove note
			if (!$multiSeller || (!$canLA && !($canLPO && $isOwner)))
			{
				$form->setFieldAttribute('seller_uid', 'type', 'hidden');
				$form->setFieldAttribute('seller_uid', 'readonly', 'true');

				$form->removeField('prices_note', 'no_seller');
				$form->removeField('shipping_note', 'no_seller');
				$form->removeField('package_note', 'no_seller');
			}

			if ($seller_uid || $readOnly)
			{
				$form->removeGroup('no_seller');

				$sellerEdit = $canLA || ($canLPO && $isOwner) || ($canLO && $seller_uid == $me->id);

				if ($sellerEdit || $readOnly)
				{
					$form->loadFile('product/seller');
					$form->loadFile('product/seller/common');

					$form->setFieldAttribute('attachments', 'recordId', $registry->get('seller.id'), 'seller');

					if ($product_type == 'physical' || $product_type == 'package')
					{
						$form->loadFile('product/seller/' . $product_type);

						$allow_return   = $config->get('purchase_return', 0);
						$allow_exchange = $config->get('purchase_exchange', 0);

						$isElectronic = $product_type == 'package' && $product_id && $this->helper->package->hasElectronicItemsOnly($product_id);

						if (!$isElectronic && ($allow_return == 2 || $allow_exchange == 2))
						{
							$form->loadFile('product/returnexchange');

							if ($allow_return != 2)
							{
								$form->removeField('return_days', 'seller');
								$form->removeField('return_tnc', 'seller');
							}

							if ($allow_exchange != 2)
							{
								$form->removeField('exchange_days', 'seller');
								$form->removeField('exchange_tnc', 'seller');
							}
						}
					}
					elseif ($product_type == 'electronic')
					{
						$form->loadFile('product/seller/electronic');

						$types = $config->get('eproduct_file_type', array());
						$types = empty($types) ? array('image', 'document', 'archive', 'audio', 'video') : (array) $types;

						$form->setFieldAttribute('eproduct', 'filetype', implode(',', $types), 'seller');
						$form->setFieldAttribute('eproduct', 'product_id', $product_id, 'seller');
						$form->setFieldAttribute('eproduct', 'variant_id', 0, 'seller');
						$form->setFieldAttribute('eproduct', 'seller_uid', $seller_uid, 'seller');
					}

					if (!$multiSeller)
					{
						$form->setFieldAttribute('state', 'type', 'hidden', 'seller');
						$form->removeField('seller_sku', 'seller');
					}

					// Remove stock fields if not managing at product level else use the set defaults
					list($shS, $st, $sot) = $this->helper->product->getStockHandling($product_id, $seller_uid);

					if (!$shS)
					{
						list($shP) = $this->helper->product->getStockHandling($product_id);

						if (!$shP)
						{
							// Hide this only if disallowed by settings and not the seller
							$form->removeField('disable_stock', 'seller');
						}
					}
					else
					{
						$form->setFieldAttribute('stock', 'default', $st, 'seller');
						$form->setFieldAttribute('over_stock', 'default', $sot, 'seller');
					}

					$form->setFieldAttribute('item_condition', 'parent_id', $registry->get('seller.listing_type'), 'seller');

					if (!$sellerEdit)
					{
						foreach ($form->getFieldset('seller') as $sellerField)
						{
							$name = $sellerField->getAttribute('name');
							$type = $sellerField->getAttribute('type');

							$attribute = $type == 'TimeInterval' ? 'disabled' : 'readonly';

							$form->setFieldAttribute($name, $attribute, true, 'seller');
							$form->setFieldAttribute($name, $attribute, true, 'seller.barcodes');
						}

						foreach ($form->getFieldset('location_tab') as $locationField)
						{
							$name = $locationField->getAttribute('name');
							$form->setFieldAttribute($name, 'readonly', true, 'seller');
						}
					}
				}

				if ($sellerEdit || $readOnly)
				{
					$categories = $registry->get('categories', array());
					$categories = is_string($categories) ? explode(',', $categories) : (array) $categories;
					$priceTypes = PriceHelper::getAllowed($categories, $seller_uid);

					$form->loadFile('product/prices/handlers');

					$limit = $priceTypes ? implode(',', $priceTypes) : '-';

					$form->setFieldAttribute('pricing_type', 'limit', $limit, 'seller');

					$pricingType = $registry->get('seller.pricing_type', 'hidden');

					if (in_array($pricingType, $priceTypes))
					{
						if (in_array($pricingType, array('flat', 'basic', 'dynamic')))
						{
							$form->loadFile('product/prices/flat-basic-dynamic');

							if (!$multiVariant)
							{
								$form->removeField('variants', 'prices');
							}
						}
						else
						{
							$form->loadFile('product/prices/' . $pricingType);
						}
					}

					if (!$sellerEdit)
					{
						foreach ($form->getFieldset('prices') as $pricesField)
						{
							$name = $pricesField->getAttribute('name');
							$form->setFieldAttribute($name, 'disabled', true, 'seller');
						}
					}
				}

				if (($sellerEdit || $readOnly) && $product_type == 'physical')
				{
					$form->loadFile('product/shipping');

					$form->setFieldAttribute('shipping_rules', 'owner_id', $seller_uid, 'seller.rules');

					$SSP = SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT;

					if ($config->get('itemised_shipping', $SSP) != $SSP || $config->get('shipped_by') != 'seller')
					{
						$form->removeField('flat_shipping', 'seller');
						$form->removeField('shipping_flat_fee', 'seller');
					}

					$shipRulesField = $form->getField('shipping_rules', 'seller.rules');
					$rulesInput     = $shipRulesField->input;

					$SSC = SellaciousHelperShipping::SHIPPING_SELECTION_CART;
					$SSS = SellaciousHelperShipping::SHIPPING_SELECTION_SELLER;

					$itemisedShipping  = $config->get('itemised_shipping');
					$shippingSelection = $config->get('product_select_shipping');
					$selectionDisabled = $itemisedShipping == $SSC || ($itemisedShipping == $SSS && $shippingSelection == 0);

					if ($selectionDisabled || ($shipRulesField && empty($rulesInput)) || ($config->get('shipped_by') == 'shop' && $config->get('flat_shipping', 1)))
					{
						$form->removeField('shipping_rules', 'seller.rules');
					}

					if (!($sellerEdit))
					{
						foreach ($form->getFieldset('shipping') as $shippingField)
						{
							$name = $shippingField->getAttribute('name');
							$form->setFieldAttribute($name, 'readonly', true, 'seller');
						}
					}
				}

				if (($sellerEdit || $readOnly) && $product_type == 'package')
				{
					$form->loadFile('product/package');
					$form->setFieldAttribute('products', 'product_id', $registry->get('id'), 'package');
				}
			}

			$seoEdit = $isNew ? $allowCreate : $canDo->get('product.edit.seo') || ($isOwner && $canDo->get('product.edit.seo.own'));

			if ($seoEdit || $readOnly)
			{
				$form->loadFile('product/seo');

				if (!$seoEdit)
				{
					foreach ($form->getFieldset('seo') as $seoField)
					{
						$name = $seoField->getAttribute('name');
						$type = $seoField->getAttribute('type');

						if ($type == 'tagsInputText')
						{
							$form->setFieldAttribute($name, 'type', 'text', 'basic');
						}

						$form->setFieldAttribute($name, 'readonly', true, 'basic');
					}
				}
			}

			$relatedEdit = $isNew ? $allowCreate : $canDo->get('product.edit.related') || ($isOwner && $canDo->get('product.edit.related.own'));
			$relatedEdit = $relatedEdit && $canDo->some(array('relatedproductgroup.list', 'relatedproductgroup.list.own'));

			if ($relatedEdit || $readOnly)
			{
				$form->loadFile('product/related');
				$form->setFieldAttribute('groups', 'product_id', $product_id, 'related');

				if (!$relatedEdit)
				{
					foreach ($form->getFieldset('related') as $relatedField)
					{
						$name = $relatedField->getAttribute('name');
						$form->setFieldAttribute($name, 'disabled', true, 'related');
					}
				}
			}

			$product_category_limit     = $config->get('product_category_limit', 0);
			$product_category_limit_val = $config->get('product_category_limit_value', 2);

			if ($product_category_limit == 1)
			{
				$form->setFieldAttribute('categories', 'multiple', 'false');
			}
			elseif ($product_category_limit == 2 && $product_category_limit_val >= 2)
			{
				$form->setFieldAttribute('categories', 'selection_limit', $product_category_limit_val);
			}

			// Setup core unique fields
			$uniqueFields = $config->getArray('product_unique_fields', array());

			foreach ($uniqueFields as $uniqueField)
			{
				$field     = explode('.', $uniqueField);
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

			$editFields = $config->get('product_fields');
			$editFields = new Registry($editFields);
			$editCols   = $editFields->extract($product_type) ?: new Registry;

			if (!$editCols->get('product_type'))
			{
				$form->removeField('type', 'basic');
			}

			if (!$editCols->get('product_category'))
			{
				$form->removeField('categories');
			}

			if (!$editCols->get('parent_product'))
			{
				$form->removeField('parent_id', 'basic');
			}

			if (!$editCols->get('product_sku'))
			{
				$form->removeField('local_sku', 'basic');
			}

			if (!$editCols->get('seller_sku'))
			{
				$form->removeField('seller_sku', 'seller');
			}

			$barcodeTypes    = $this->helper->product->getBarcodeTypes(false);
			$allowedBarcodes = $this->helper->product->getAllowedBarcodeTypes($categoryIds, true);

			if (!$editCols->get('product_barcode'))
			{
				$form->removeGroup('basic.barcodes');
			}
			else
			{
				foreach ($barcodeTypes as $barcodeType => $scopes)
				{
					$type = (count($scopes) > 1 && in_array('product', $scopes)) ? 'product_' . $barcodeType : $barcodeType;

					if (!in_array($type, $allowedBarcodes))
					{
						$form->removeField($barcodeType, 'basic.barcodes');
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

			if (!$editCols->get('primary_image'))
			{
				$form->removeField('primary_image', 'basic');
			}

			if (!$editCols->get('primary_video_url'))
			{
				$form->removeField('primary_video_url', 'basic');
			}

			if (!$editCols->get('other_images'))
			{
				$form->removeField('images', 'basic');
			}

			if (!$editCols->get('manufacturer'))
			{
				$form->removeField('manufacturer_id', 'basic');
			}

			if (!$editCols->get('manufacturer_sku'))
			{
				$form->removeField('manufacturer_sku', 'basic');
			}

			if (!$editCols->get('min_quantity'))
			{
				$form->removeField('quantity_min', 'seller');
			}

			if (!$editCols->get('max_quantity'))
			{
				$form->removeField('quantity_max', 'seller');
			}

			if (!$editCols->get('over_stock'))
			{
				$form->removeField('over_stock', 'seller');
			}

			if (!$editCols->get('whats_in_box'))
			{
				$form->removeField('whats_in_box', 'seller');
				$form->removeField('whats_in_box', $product_type);
			}
			else
			{
				// Super admin can always edit product whats-in-box
				$isAdmin   = AccessHelper::allow('app.admin');
				$sellerCat = (int) $this->helper->seller->getCategory($seller_uid);
				$sellerWib = $this->helper->category->getCategoryParam($sellerCat, 'allow_seller_whats_in_box', false);

				if ($sellerWib && !$isAdmin)
				{
					$form->removeField('whats_in_box', $product_type);
				}

				if (!$sellerWib)
				{
					$form->removeField('whats_in_box', 'seller');
				}
			}

			if (!$editCols->get('product_features'))
			{
				$form->removeField('features', 'basic');
				$form->removeField('features', 'variant');
			}
			elseif ($config->get('product_features_allow_html', 0))
			{
				$form->setFieldAttribute('features', 'filter', 'safehtml', 'basic');
				$form->setFieldAttribute('features', 'filter', 'safehtml', 'variant');
			}

			if (!$editCols->get('short_description'))
			{
				$form->removeField('introtext', 'basic');
			}

			if (!$editCols->get('description'))
			{
				$form->removeField('description', 'basic');
			}

			if (!$editCols->get('product_attachments'))
			{
				$form->removeField('attachments', 'basic');
			}

			if (!$editCols->get('datasheet'))
			{
				$form->removeField('datasheet', 'basic');
			}

			if (!$editCols->get('seller_attachments'))
			{
				$form->removeField('attachments', 'seller');
			}

			if (!$editCols->get('eproduct_delivery'))
			{
				$form->setFieldAttribute('delivery_mode', 'type', 'hidden', 'seller');
				$form->setFieldAttribute('delivery_mode', 'default', 'download', 'seller');
			}

			if (!$editCols->get('marketplace_sku'))
			{
				$form->removeField('marketplace_sku', 'basic');
			}
		}
		elseif (!$allowCreate)
		{
			$form->removeField('seller_uid');
			$form->removeField('type', 'basic');
			$form->setFieldAttribute('id', 'type', 'hidden');
		}
		else
		{
			$form->removeField('seller_uid');
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to search all products/variants from the given filters and search query
	 *
	 * @param   array  $filters  The filters to limit the search result
	 * @param   int    $offset   Search result list offset
	 * @param   int    $limit    Max number of result items to return
	 * @param   bool   &$more    Whether more results are available
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.1
	 */
	public function search($filters, $offset = 0, $limit = 0, &$more = false)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select('a.id, a.variant_id, a.title, a.variant_title, a.local_sku, a.variant_sku')
			->from('#__sellacious_products_cache a');

		$seller_uid = ArrayHelper::getValue($filters, 'seller_uid', 0, 'int');
		$keyword    = ArrayHelper::getValue($filters, 'keyword', '', 'string');
		$type       = ArrayHelper::getValue($filters, 'type', '', 'string');

		if ($seller_uid)
		{
			$query->join('inner', '#__sellacious_product_sellers ps ON ps.product_id = a.id AND ps.state = 1')
				->where('ps.seller_uid = ' . (int) $seller_uid);
		}

		if ($keyword)
		{
			$match = $db->q('%' . $db->escape($keyword, true) . '%', false);
			$wh    = array(
				"CONCAT(a.title, ' ', a.variant_title) LIKE " . $match,
				"CONCAT(a.local_sku, ' ', a.variant_sku) LIKE " . $match,
			);
			$query->where('(' . implode(' OR ', $wh). ')');
		}

		$items = array();
		$rows  = $db->setQuery($query, $offset, $limit ? $limit + 1 : 0)->loadObjectList();
		$count = count($rows);
		$more  = $count > $limit;

		foreach ($rows as $i => $item)
		{
			$item->code = $this->helper->product->getCode($item->id, $item->variant_id, $seller_uid);
			$items[]    = $item;

			if ($limit && $limit <= $i + 1)
			{
				break;
			}
		}

		return $items;
	}

	/**
	 * Method to search all products/variants from the given filters and search query
	 *
	 * @param   array  $filters  The filters to limit the search result
	 * @param   int    $offset   Search result list offset
	 * @param   int    $limit    Max number of result items to return
	 * @param   bool   &$more    Whether more results are available
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.1
	 */
	public function searchSeller($filters, $offset = 0, $limit = 0, &$more = false)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$p_code     = ArrayHelper::getValue($filters, 'product', '', 'string');
		$keyword    = ArrayHelper::getValue($filters, 'keyword', '', 'string');
		$product_id = 0;

		// Skip if product selected is not valid
		if ($p_code && !$this->helper->product->parseCode($p_code, $product_id, $variant_id))
		{
			return array();
		}

		$query->select('s.user_id, s.title company, s.code, u.name')
			->from('#__sellacious_sellers s')
			->join('inner', '#__sellacious_product_sellers ps ON s.user_id = ps.seller_uid AND ps.state = 1')
			->join('inner', '#__users u ON s.user_id = u.id')
			->where('u.block = 0')
			->group('u.id');

		if ($product_id)
		{
			$query->where('ps.product_id = ' . (int) $product_id);
		}

		if ($keyword)
		{
			$match = $db->q('%' . $db->escape($keyword, true) . '%', false);
			$query->where('(s.title LIKE ' . $match . ' OR u.name LIKE ' . $match . ')');
		}

		$items = array();
		$rows  = $db->setQuery($query, $offset, $limit ? $limit + 1 : 0)->loadObjectList();
		$count = count($rows);
		$more  = $count > $limit;

		foreach ($rows as $i => $item)
		{
			$item->title = sprintf('%s (%s)', $item->company ?: $item->name, $item->code);

			$items[] = $item;

			if ($limit && $limit <= $i + 1)
			{
				break;
			}
		}

		return $items;
	}

	/**
	 * Method to validate the form data.
	 *
	 * @param   JForm   $form   The form to validate against.
	 * @param   array   $data   The data to validate.
	 * @param   string  $group  The name of the field group to validate.
	 *
	 * @return  mixed  Array of filtered data if valid, false otherwise.
	 *
	 * @see     JFormRule
	 * @see     JFilterInput
	 * @since   12.2
	 */
	public function validate($form, $data, $group = null)
	{
		// Variants are entered separately;
		$tForm = clone $form;
		$tForm->removeGroup('variant');
		$tForm->removeGroup('variant_fields');

		$sellerSku = ArrayHelper::getValue($data, 'seller.seller_sku');
		$sellerUid = ArrayHelper::getValue($data, 'seller_uid');
		$productId = ArrayHelper::getValue($data, 'id');

		if ($sellerSku && !$this->helper->product->isSkuUnique($productId, $sellerUid, $sellerSku))
		{
			$this->setError(JText::_('COM_SELLACIOUS_PRODUCT_SAVE_SELLER_SKU_NOT_UNIQUE'));
			return false;
		}

		return parent::validate($tForm, $data, $group);
	}

	/**
	 * Method to save the form data
	 *
	 * @param   array  $data  The form data
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 */
	public function save($data)
	{
		$me    = JFactory::getUser();
		$table = $this->getTable();
		$pk    = !empty($data['id']) ? $data['id'] : (int) $this->getState('product.id');
		$isNew = ($pk == 0);

		$config = ConfigHelper::getInstance('com_sellacious');

		$product_type           = $config->get('allowed_product_type', 'both');
		$default_product_type   = $config->get('default_product_type', 'physical');
		$allowedImageExtensions = $config->get('allowed_image_extensions');
		$allowedAttachmentExt   = $config->get('allowed_attachment_extensions', 'webm,jpg,png,jpeg,gif,doc,docx,csv,xls,xlsx,ppt,pptx,pdf,pdfx,txt');

		if (!isset($data['basic']['type']))
		{
			if ($product_type == 'both')
			{
				$data['basic']['type'] = $default_product_type;
			}
			else
			{
				$data['basic']['type'] = $product_type;
			}
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$canDo      = AccessHelper::getAllowed('com_sellacious');

		try
		{
			$registry = new Registry($data);

			// Save the basic info first
			$registry->set('basic.id', $pk);

			$noApprove = $config->get('seller_product_approve') && !$canDo->get('product.approve');

			if ($isNew)
			{
				$product_id = 0;

				if ($canDo->get('product.create'))
				{
					$registry->set('basic.state', $noApprove ? -1 : ($canDo->get('product.edit.state') ? 1 : 0));
				}
				elseif ($canDo->get('product.create.own'))
				{
					// Assign ownership if a new product and the author can create only own products
					$registry->set('basic.owned_by', $me->id);

					$registry->set('basic.state', $noApprove ? -1 : ($canDo->some(array('product.edit.state', 'product.edit.state.own')) ? 1 : 0));
				}
			}
			else
			{
				$table->load($pk);

				$product_id = $table->get('id');

				// Let not override ownership and state via editing
				$registry->set('basic.owned_by', $table->get('owned_by'));

				// The value {$noApprove ? -1 : null} would be used when listing edit is separated from product edit
				$registry->set('basic.state', null);
			}

			$isOwner = $this->helper->product->isOwner($me->id, $registry->get('id'), $registry->get('basic.owned_by'), $registry->get('basic.manufacturer_id'));

			if ($isNew)
			{
				$basicEdit = $canDo->some(array('product.create', 'product.create.own'));
			}
			else
			{
				$basicEdit = $canDo->get('product.edit') || ($isOwner && $canDo->get('product.edit.own'));
			}

			// Add extended product attributes based on type
			$type          = $registry->get('basic.type');
			$type_allowed  = $config->get('allowed_product_type', 'both');
			$allow_package = $config->get('allowed_product_package', 1);

			$valid_type  = ($type == 'package' && $allow_package)
						|| ($type == 'physical' && ($type_allowed == 'both' || $type_allowed == 'physical'))
						|| ($type == 'electronic' && ($type_allowed == 'both' || $type_allowed == 'electronic'));

			if (!$valid_type)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_SAVE_INVALID_TYPE'));
			}

			if ($registry->get('seller_uid') && $registry->get('seller.quantity_max') > 0 && $registry->get('seller.quantity_min') > $registry->get('seller.quantity_max'))
			{
				throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCT_SAVE_MIN_GREATER_MAX'));
			}

			// Trigger the onBeforeSave event.
			$dispatcher->trigger($this->event_before_save, array($this->option . '.' . $this->name, &$table, $isNew));

			if ($basicEdit)
			{
				$categories = $registry->get('categories');
				$categories = is_string($categories) ? array_filter(explode(',', $categories)) : (array) $categories;

				$product_category_limit     = $config->get('product_category_limit', 0);
				$product_category_limit_val = $config->get('product_category_limit_value', 2);
				$product_category_limit_val = $product_category_limit <= 1 ? $product_category_limit : $product_category_limit_val;

				if ($product_category_limit_val > 0 && count($categories) > $product_category_limit_val)
				{
					throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCT_SAVE_PRODUCT_CATEGORIES_LIMIT_EXCEEDED', $product_category_limit_val));
				}

				$oldMfrId = $table->get('manufacturer_id', 0);

				if ($basic = $registry->extract('basic'))
				{
					// If serial entered, then check its uniqueness
					$serial = $basic->get('marketplace_sku');

					if ($serial && !$this->helper->product->isSerialUnique($serial, $pk))
					{
						throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_SAVE_SERIAL_NUM_NOT_UNIQUE'));
					}

					if ($bFeatures = $basic->get('features'))
					{
						$bFeatures = array_values(array_filter((array) $bFeatures, 'trim'));

						$basic->set('features', $bFeatures);
					}

					if (isset($data['language']))
					{
						$basic->set('language', $data['language']);
					}

					$table->save($basic->toArray());
				}

				// Get updated record id (for new inserts)
				$product_id = $table->get('id');

				// Update manufacturer product count
				$newMfrId    = $table->get('manufacturer_id', 0);
				$mfrToUpdate = array_unique(array_filter(array($oldMfrId, $newMfrId)));

				if ($mfrToUpdate)
				{
					ManufacturerRole::refreshProductCount($mfrToUpdate);
				}

				// Save product barcodes
				$barcodes = $registry->extract('basic.barcodes');

				if ($barcodes)
				{
					$this->helper->product->saveBarcodes($barcodes->toArray(), $product_id);
				}

				// Update state beforehand
				$this->setState('product.id', $product_id);

				// Assign categories to product
				$catIds = $this->helper->product->setCategories($product_id, $categories);

				if ($catIds)
				{
					$toUpdate = $this->helper->category->getParents($catIds, true);

					ProductCategoryNestedList::refreshItemCount($toUpdate);
					ProductCategoryNestedList::rebuildItemCountOrdering();
				}

				if ($attributes = $registry->extract($type))
				{
					$this->helper->product->setAttributesByType($attributes->toArray(), $product_id, $type);
				}

				// Add extended specifications
				if ($specs = $registry->extract('specifications'))
				{
					$this->helper->product->setSpecifications($product_id, $specs->toArray());
				}
				else
				{
					$specifications = $this->helper->field->getValue('products', $product_id, null, true);
					$checkboxFields = array_filter($specifications, function ($spec) {
						return in_array($spec->field_type, array('checkbox', 'checkboxes'));
					});

					if (count($checkboxFields))
					{
						$this->helper->field->clearValue('products', $product_id, array_keys($checkboxFields));
					}
				}

				try
				{
					$form     = new UploaderForm;
					$_options = (array) $basic->get('primary_image', array());

					$form->setControl('jform.basic.primary_image')
						->setTableName('products')
						->setContext('primary_image')
						->setRecordId($product_id)
						->setExtensions(explode(',', $allowedImageExtensions))
						->setOptions($_options);

					$form->upload();
				}
				catch (Exception $e)
				{
					$this->app->enqueueMessage($e->getMessage(), 'warning');
				}

				try
				{
					$form     = new UploaderForm;
					$_options = (array) $basic->get('images', array());

					$form->setControl('jform.basic.images')
						->setTableName('products')
						->setContext('images')
						->setRecordId($product_id)
						->setExtensions(explode(',', $allowedImageExtensions))
						->setOptions($_options);

					$form->upload();
				}
				catch (Exception $e)
				{
					$this->app->enqueueMessage($e->getMessage(), 'warning');
				}

				try
				{
					$form     = new UploaderForm;
					$_options = (array) $basic->get('attachments', array());

					$form->setControl('jform.basic.attachments')
						->setTableName('products')
						->setContext('attachments')
						->setRecordId($product_id)
						->setExtensions(explode(',', $allowedAttachmentExt))
						->setOptions($_options);

					$form->upload();
				}
				catch (Exception $e)
				{
					$this->app->enqueueMessage($e->getMessage(), 'warning');
				}

				try
				{
					$form     = new UploaderForm;
					$_options = (array) $basic->get('datasheet', array());

					$form->setControl('jform.basic.datasheet')
						->setTableName('products')
						->setContext('datasheet')
						->setRecordId($product_id)
						->setExtensions(array('pdf'))
						->setOptions($_options);

					$form->upload();
				}
				catch (Exception $e)
				{
					$this->app->enqueueMessage($e->getMessage(), 'warning');
				}
			}

			// If no serial number, then generate and save
			if ($product_id && empty($table->get('marketplace_sku')))
			{
				$tbl = $this->getTable();
				$tbl->load($product_id);
				$tbl->save(array('marketplace_sku' => $this->helper->product->generateUniqueSerial($product_id)));
			}

			// Different db table and different approach for variant fields. They are added via ajax already.
			if ($canDo->get('product.edit.related') || ($isOwner && $canDo->get('product.edit.related.own')))
			{
				// Assign child products to related product groups
				$groups = (array) $registry->get('related.groups');

				foreach ($groups as $groupId => $productIds)
				{
					if (!is_array($productIds))
					{
						$productIds = array_filter(explode(',', $productIds));
					}

					$batch = new RelatedGroupBatch($groupId, $product_id);
					$batch->setChildren($productIds);
				}
			}

			// Add seller specific attributes
			if ($seller_uid = $registry->get('seller_uid'))
			{
				/*
				 * If the listing is free in the settings, auto-renew the listing for next 1 year
				 * We've set up a link in product list view to facilitate this. User needs to click manually now.
				 */
				if ($config->get('free_listing'))
				{
					$active = $this->helper->listing->getActive($product_id, $seller_uid, 0);

					// Require renewal in the last 15 days of year for now, this is to avoid renewal on every save action.
					if ($active->state == 0 || (strtotime($active->publish_down) - strtotime('now') <= 15 * 24 * 60 * 60))
					{
						$this->helper->listing->extend($product_id, $seller_uid, 0, 365, true);
					}
				}

				/*
				 * Shipping data is in sellers table itself, don't need to worry about other values as they'll be
				 * filtered out in the **validation** process automatically.
				 */
				$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
				$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
				$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

				$sellerEdit = $canLA || ($canLPO && $isOwner) || ($canLO && $seller_uid == $me->id);
				$psx_id     = 0;

				if ($sellerEdit && ($attributes = $registry->extract('seller')))
				{
					// Stock handling is checked internally, so not needed here
					$psx_id = $this->helper->product->setSellerAttributesByType($attributes->toArray(), $product_id, $seller_uid, $type);

					// Seller specific attachments?
					try
					{
						$form       = new UploaderForm;
						$_options   = (array) $attributes->get('attachments', array());
						$extensions = array('jpg', 'png', 'jpeg', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pdf', 'txt');

						$form->setControl('jform.seller.attachments')
							->setTableName('product_sellers')
							->setContext('attachments')
							->setRecordId($psx_id)
							->setExtensions($extensions)
							->setOptions($_options);

						$form->upload();
					}
					catch (Exception $e)
					{
						$this->app->enqueueMessage($e->getMessage(), 'warning');
					}
				}

				if ($sellerEdit)
				{
					$priceHandler = PriceHelper::getPsxHandler($product_id, $seller_uid);

					$priceHandler->saveProduct($product_id, $seller_uid, $registry);
				}

				// Save product seller barcodes
				$barcodes = $registry->extract('seller.barcodes');

				if ($barcodes)
				{
					$this->helper->product->saveBarcodes($barcodes->toArray(), $product_id, 0, $seller_uid);
				}

				if ($sellerEdit && $psx_id)
				{
					// Save extra information
					$extras = $registry->extract('psx_extras');

					PsxExtras::save($psx_id, $extras->toObject());
				}
			}

			//Add Language Association
			$assocId = $this->app->getUserState('com_sellacious.edit.product.assoc_id');

			if ($isNew && $assocId)
			{
				$this->helper->product->saveAssociation($assocId, $table->get('id'), 'com_sellacious.product', $data['language']);

				$this->app->setUserState('com_sellacious.edit.product.assoc_id', null);
			}

			$this->app->setUserState('product.id', $table->get('id'));
			$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product', $table, $isNew, $data));
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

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
	 * @since   2.4.0
	 */
	public function batch($commands, $pks, $contexts)
	{
		$vars   = $commands;
		$action = ArrayHelper::getValue($vars, 'action', 0, 'cmd');
		$owner  = ArrayHelper::getValue($vars, 'owner_type', 0, 'int');
		$uid    = ArrayHelper::getValue($vars, 'user_id', 0, 'int');

		switch ($action)
		{
			case 'set_owner':
				if (!AccessHelper::allow('product.edit', 'com_sellacious'))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_NOT_ALLOWED'));
				}
				break;
			default:
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_INVALID_ACTION'));
		}

		if (count($pks) === 0)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_SELECT_ITEMS'));
		}

		if ($owner == 1)
		{
			$vars['user_id'] = $uid = 0;
		}
		elseif ($uid)
		{
			if (!$this->helper->user->loadObject(array('list.select' => 'a.id, a.name', 'id' => $uid)))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_SELECT_USER'));
			}
		}
		else
		{
			throw new Exception(JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_SELECT_USER'));
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->update('#__sellacious_products')->set('owned_by = ' . (int) $uid)->where('id IN (' . implode(', ', $pks) . ')');

		$db->setQuery($query)->execute();

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger($this->event_change_state, array('com_sellacious.product.batch.' . $action, $pks, $uid));

		return true;
	}

	/**
	 * Method to save the basic/fallback price and stock for the given product-seller
	 *
	 * @param   array[]  $items  The form data
	 *
	 * @return  bool
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function savePriceAndStock($items)
	{
		$me         = JFactory::getUser();
		$canDo      = AccessHelper::getAllowed('com_sellacious');
		$dispatcher = $this->helper->core->loadPlugins();

		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

		foreach ($items as $item)
		{
			$productId = ArrayHelper::getValue($item, 'product_id');
			$sellerUid = ArrayHelper::getValue($item, 'seller_uid');
			$price     = ArrayHelper::getValue($item, 'price');
			$stock     = ArrayHelper::getValue($item, 'stock');

			$isOwner = $this->helper->product->isOwner($me->id, $productId);

			if ($canLA || ($canLPO && $isOwner) || ($canLO && $sellerUid == $me->id))
			{
				$table = $this->getTable('ProductPrices');
				$table->load(array('product_id' => $productId, 'seller_uid' => $sellerUid, 'is_fallback' => 1));

				// Ids must match even if zero
				if ($table->get('id') == $price['id'])
				{
					$price['product_id']  = $productId;
					$price['seller_uid']  = $sellerUid;
					$price['is_fallback'] = 1;
					$price['margin_type'] = isset($price['margin_type']) ? $price['margin_type'] : 0;
					$price['state']       = 1;

					$table->save($price);

					$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product.price', $table, false));
				}

				$table = $this->getTable('ProductSeller');
				$table->load(array('product_id' => $productId, 'seller_uid' => $sellerUid));

				$table->set('seller_uid', $sellerUid);
				$table->set('product_id', $productId);
				$table->set('stock', $stock);

				$table->check();
				$table->store();

				$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product.psx', $table, false));
			}
		}

		return true;
	}

	/**
	 * Method to create a full clone of a product including all variants, images, attachments etc.
	 *
	 * @param   int  $productId  The selected product id
	 *
	 * @return  bool
	 *
	 * @throws  \Exception
	 *
	 * @since   1.5.0
	 */
	public function duplicate($productId)
	{
		$product = $this->helper->product->getTable();

		$product->load($productId);

		if (!$product->get('id'))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_NOT_FOUND'));
		}

		$me = JFactory::getUser();

		$product->set('id', 0);

		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$config = ConfigHelper::getInstance('com_sellacious');

		if (!$canDo->get('product.create'))
		{
			// Assign ownership if the creator cannot add/modify shop (global) owned products
			$product->set('owned_by', $me->id);

			// Check Required Approval for seller product
			if ($config->get('seller_product_approve'))
			{
				$product->set('state', -1);
			}
		}

		$product->features        = json_encode($product->features);
		$product->tags            = json_encode($product->tags);
		$product->params          = json_encode($product->params);
		$product->marketplace_sku = $this->helper->product->generateUniqueSerial($product->get('id'));

		if ($config->inList('basic.local_sku', 'product_unique_fields'))
		{
			$product->local_sku = '';
		}

		if ($config->inList('basic.manufacturer_sku', 'product_unique_fields'))
		{
			$product->manufacturer_sku = '';
		}

		$product->check();
		$product->store();

		if (!$product->get('id'))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_CLONE_FAILED'));
		}

		if ($mfrUserId = $product->get('manufacturer_id'))
		{
			ManufacturerRole::refreshProductCount($mfrUserId);
		}

		$this->setState('product.id', $product->get('id'));

		$this->copyMedia('products', $productId, $product->get('id'));
		$this->copyFields('products', $productId, $product->get('id'));

		// Copy references
		$filter      = array('list.from' => '#__sellacious_product_categories', 'product_id' => $productId);
		$items       = $this->helper->product->loadObjectList($filter);
		$categoryIds = [];

		foreach ($items as $item)
		{
			$categoryIds[]    = $item->category_id;
			$item->product_id = $product->get('id');

			$this->_db->insertObject('#__sellacious_product_categories', $item);
		}

		// Update counts for product categories
		if ($categoryIds)
		{
			$categoryIds = $this->helper->category->getParents($categoryIds, true);

			ProductCategoryNestedList::refreshItemCount($categoryIds);
			ProductCategoryNestedList::rebuildItemCountOrdering();
		}

		$filter = array('list.from' => '#__sellacious_product_physical', 'product_id' => $productId);
		$items  = $this->helper->product->loadObjectList($filter);

		foreach ($items as $item)
		{
			$item->id         = null;
			$item->product_id = $product->get('id');
			$this->_db->insertObject('#__sellacious_product_physical', $item, 'id');
		}

		$filter = array('list.from' => '#__sellacious_eproduct_media', 'product_id' => $productId);
		$items  = $this->helper->product->loadObjectList($filter);

		foreach ($items as $item)
		{
			$emId = $item->id;

			$item->id         = null;
			$item->product_id = $product->get('id');
			$this->_db->insertObject('#__sellacious_eproduct_media', $item, 'id');

			$this->copyMedia('eproduct_media', $emId, $item->id);
		}

		$filter = array('list.from' => '#__sellacious_variants', 'product_id' => $productId);
		$items  = $this->helper->product->loadObjectList($filter);

		foreach ($items as $item)
		{
			$vId = $item->id;

			$item->id         = null;
			$item->product_id = $product->get('id');
			$this->_db->insertObject('#__sellacious_variants', $item, 'id');

			$this->copyMedia('variants', $vId, $item->id);
			$this->copyFields('variants', $vId, $item->id);

			$filter = array('list.from' => '#__sellacious_variant_sellers', 'variant_id' => $vId);

			if (!$canDo->some(array('listing.create', 'listing.edit')))
			{
				$filter['seller_uid'] = [$me->id, 0];
			}

			$variantSellers = $this->helper->product->loadObjectList($filter);

			foreach ($variantSellers as $variantSeller)
			{
				$variantSeller->id         = null;
				$variantSeller->variant_id = $item->id;
				$this->_db->insertObject('#__sellacious_variant_sellers', $variantSeller, 'id');
			}
		}

		$filter = array(
			'list.from'  => '#__sellacious_relatedproducts_xref',
			'list.where' => sprintf('parent_product_id = %d OR child_product_id = %d', $productId, $productId)
		);

		$items = $this->helper->product->loadObjectList($filter);

		foreach ($items as $item)
		{
			if ($item->parent_product_id == 0)
			{
				$item->child_product_id  = $product->get('id');
			}
			else
			{
				$item->parent_product_id = $product->get('id');
			}

			$this->_db->insertObject('#__sellacious_relatedproducts_xref', $item);
		}

		$filter = array('list.from' => '#__sellacious_package_items', 'package_id' => $productId);
		$items  = $this->helper->product->loadObjectList($filter);

		foreach ($items as $item)
		{
			$item->id         = null;
			$item->package_id = $product->get('id');
			$this->_db->insertObject('#__sellacious_package_items', $item, 'id');
		}

		$filter          = array('list.from' => '#__sellacious_product_package', 'product_id' => $productId);
		$productPackages = $this->helper->product->loadObjectList($filter);

		foreach ($productPackages as $productPackage)
		{
			$productPackage->id         = null;
			$productPackage->product_id = $product->get('id');
			$this->_db->insertObject('#__sellacious_product_package', $productPackage, 'id');
		}

		$filter   = array('list.from' => '#__sellacious_pvs_barcodes', 'product_id' => $productId);
		$barcodes = $this->helper->product->loadObjectList($filter);

		foreach ($barcodes as $barcode)
		{
			$barcode->id         = null;
			$barcode->product_id = $product->get('id');

			foreach ($barcode as $key => $value)
			{
				$context = ($barcode->seller_uid > 0 ? 'seller.' : 'basic.') . 'barcodes.' . $key;

				if ($config->inList($context, 'product_unique_fields'))
				{
					$barcode->$key = '';
				}
			}

			$this->_db->insertObject('#__sellacious_pvs_barcodes', $barcode, 'id');
		}

		// Copy seller inventory/listings
		$filter  = array('list.from' => '#__sellacious_product_sellers', 'product_id' => $productId);
		$isOwner = $this->helper->product->isOwner($me->id, $productId);

		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

		if (!$canLA && !($canLPO && $isOwner))
		{
			$filter['seller_uid'] = $canLO ? $me->id : 0;
		}

		$items = $this->helper->product->loadObjectList($filter);

		foreach ($items as $psx)
		{
			$psxId = $psx->id;

			$psx->id         = null;
			$psx->product_id = $product->get('id');
			$this->_db->insertObject('#__sellacious_product_sellers', $psx, 'id');

			$psxTables = array(
				'#__sellacious_physical_sellers',
				'#__sellacious_eproduct_sellers',
				'#__sellacious_package_sellers',
			);

			foreach ($psxTables as $psxTable)
			{
				$filter  = array('list.from' => $psxTable, 'psx_id' => $psxId);
				$subRows = $this->helper->product->loadObjectList($filter);

				foreach ($subRows as $subRow)
				{
					$subRow->id     = null;
					$subRow->psx_id = $psx->id;
					$this->_db->insertObject($psxTable, $subRow, 'id');
				}
			}
		}

		// Copy seller prices
		$filter = array('list.from' => '#__sellacious_product_prices', 'product_id' => $productId);

		$prices = $this->helper->product->loadObjectList($filter);

		unset($filter);

		foreach ($prices as $price)
		{
			$price->id         = null;
			$price->product_id = $product->get('id');

			$this->_db->insertObject('#__sellacious_product_prices', $price, 'id');

			$filter  = array('list.from' => '#__sellacious_productprices_clientcategory_xref', 'product_price_id' => $price->id);
			$subRows = $this->helper->product->loadObjectList($filter);

			foreach ($subRows as $subRow)
			{
				$subRow->id               = null;
				$subRow->product_price_id = $price->id;
				$this->_db->insertObject('#__sellacious_productprices_clientcategory_xref', $subRow, 'id');
			}
		}

		// Copy listing records (ignore old expired ones)
		if ($config->get('free_listing'))
		{
			$filter = array('list.from' => '#__sellacious_seller_listing', 'product_id' => $productId, 'state' => 1);

			if (!$canLA && !($canLPO && $isOwner))
			{
				$filter['seller_uid'] = $canLO ? $me->id : 0;
			}

			$items = $this->helper->product->loadObjectList($filter);

			foreach ($items as $item)
			{
				$item->id         = null;
				$item->product_id = $product->get('id');

				$this->_db->insertObject('#__sellacious_seller_listing', $item, 'id');
			}
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product', $product, true, array(), $productId));

		return $product->get('id');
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
	 * @since   1.5.0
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
	 * Method to copy field values from one record to another
	 *
	 * @param   string  $tableName
	 * @param   int     $recordId
	 * @param   int     $newId
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	protected function copyFields($tableName, $recordId, $newId)
	{
		$filter = array(
			'list.from'  => '#__sellacious_field_values',
			'table_name' => $tableName,
			'record_id'  => $recordId,
		);
		$items  = $this->helper->field->loadObjectList($filter);

		foreach ($items as $item)
		{
			$item->id        = null;
			$item->record_id = $newId;

			$this->_db->insertObject('#__sellacious_field_values', $item, 'id');
		}
	}

	/**
	 * Method to delete one or more records.
	 *
	 * @param   array    $pks              An array of record primary keys.
	 * @param   boolean  $afterDeleteOnly  Only perform tasks after delete, skipping deletion itself!
	 *
	 * @return  boolean  True if successful, false if an error occurs.
	 *
	 * @throws  Exception
	 *
	 * @since   12.2
	 */
	public function delete(&$pks, $afterDeleteOnly = false)
	{
		array_walk($pks, 'intval');

		$this->helper->core->loadPlugins();

		$deleted     = $afterDeleteOnly || (count($pks) && parent::delete($pks));
		$categoryIds = $this->helper->product->getCategories($pks, true);

		if ($deleted)
		{
			// Direct references to products
			$db      = $this->_db;
			$query   = $db->getQuery(true);
			$queries = array();

			$products = $db->getQuery(true)->select('id')->from('#__sellacious_products');

			$queries[] = (string) $query->clear()->delete('#__sellacious_cart')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_media')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_package_items')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_package_items')->where('package_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_product_categories')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_product_physical')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_product_prices')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_product_queries')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_product_sellers')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_ratings')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_relatedproducts')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_seller_listing')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_variants')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_wishlist')->where('product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_pvs_barcodes')->where('product_id > 0 AND product_id NOT IN (' . $products . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_field_values')->where('table_name = '. $db->q('products'))->where('record_id NOT IN (' . $products . ')');

			// Seller references for products
			$psx = $db->getQuery(true)->select('id')->from('#__sellacious_product_sellers')->where('state IN (0, 1)');

			$queries[] = (string) $query->clear()->delete('#__sellacious_physical_sellers')->where('psx_id NOT IN (' . $psx . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_sellers')->where('psx_id NOT IN (' . $psx . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_package_sellers')->where('psx_id NOT IN (' . $psx . ')');

			// Variant references
			$variants = $db->getQuery(true)->select('id')->from('#__sellacious_variants');

			$queries[] = (string) $query->clear()->delete('#__sellacious_variant_sellers')->where('variant_id NOT IN (' . $variants . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_pvs_barcodes')->where('variant_id > 0 AND variant_id NOT IN (' . $variants . ')');
			$queries[] = (string) $query->clear()->delete('#__sellacious_field_values')->where('table_name = '. $db->q('variants'))->where('record_id NOT IN (' . $variants . ')');

			// Related products references
			$queries[] = (string) $query->clear()->delete('#__sellacious_relatedproducts_xref')->where('parent_product_id NOT IN (' . $products . ') AND child_product_id NOT IN (' . $products . ')');

			// Multilanguage: if associated, delete the item in the _associations table
			if (JLanguageAssociations::isEnabled())
			{
				$queries[] = (string) $query->clear()->delete('#__sellacious_associations')
					->where('context = ' . $db->quote('com_sellacious.product'))
					->where('id NOT IN (' . $products . ')');
			}

			// TODO: Images or other media from db as well as filesystem, BUT SHOULD WE?

			// Execute all queries
			foreach ($queries as $query)
			{
				try
				{
					$db->setQuery($query)->execute();
				}
				catch (Exception $e)
				{
				}
			}

			$cleanup = new MediaCleanup;

			$cleanup->execute();

			ManufacturerRole::refreshProductCount();
			SellerRole::refreshProductCount();

			// Update total count only (active + inactive) for product categories
			if ($categoryIds)
			{
				ProductCategoryNestedList::refreshItemCount($categoryIds, true);
			}
		}

		return $deleted;
	}

	/**
	 * Method to delete one or more products listing
	 *
	 * @param   array  $records  An array of record primary keys
	 *
	 * @return  array  Array of successfully deleted records, false if an error occurs
	 *
	 * @since   2.4.0
	 */
	public function deleteListing($records)
	{
		$db      = $this->getDbo();
		$query   = $db->getQuery(true);
		$deletes = array();

		foreach ($records as $ps)
		{
			try
			{
				$queries = array();

				list($pid, $sid) = $ps;

				$condPS = sprintf('product_id = %d AND seller_uid = %d', $pid, $sid);
				$condVS = sprintf('variant_id IN (SELECT id FROM #__sellacious_variants WHERE product_id = %d) AND seller_uid = %d', $pid, $sid);

				$queries[] = (string) $query->clear()->delete('#__sellacious_variant_sellers')->where($condVS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_product_sellers')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_product_prices')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_seller_listing')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_media')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_product_queries')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_ratings')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_wishlist')->where($condPS);
				$queries[] = (string) $query->clear()->delete('#__sellacious_cart')->where($condPS);

				foreach ($queries as $sql)
				{
					$db->setQuery($sql)->execute();
				}

				$deletes[] = $ps;
			}
			catch (Exception $e)
			{
				$this->app->enqueueMessage($e->getMessage(), 'warning');
			}
		}

		try
		{
			$queries = array();
			$condPSX = 'psx_id NOT IN (SELECT id FROM #__sellacious_product_sellers WHERE state IN (0, 1))';

			$queries[] = (string) $query->clear()->delete('#__sellacious_physical_sellers')->where($condPSX);
			$queries[] = (string) $query->clear()->delete('#__sellacious_eproduct_sellers')->where($condPSX);
			$queries[] = (string) $query->clear()->delete('#__sellacious_package_sellers')->where($condPSX);

			foreach ($queries as $sql)
			{
				$db->setQuery($sql)->execute();
			}

			$cleanup = new MediaCleanup;

			$cleanup->execute();
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage($e->getMessage(), 'warning');
		}

		return $deletes;
	}

	/**
	 * Get a product item including all prices details from given keys
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 *
	 * @return  object
	 *
	 * @since   1.0.0
	 */
	public function getProduct($product_id, $variant_id, $seller_uid)
	{
		return (object) compact(get_defined_vars());
	}

	/**
	 * Set selling state for product - seller
	 *
	 * @param   int[]  $productIds
	 * @param   int[]  $sellerUids
	 * @param   int    $value
	 *
	 * @return  int[]
	 *
	 * @since   1.0.0
	 */
	public function setSelling($productIds, $sellerUids, $value)
	{
		$pks = array();

		foreach ($productIds as $i => $productId)
		{
			$sellerUid = $sellerUids[$i];

			try
			{
				if (!$this->helper->product->count(array('id' => $productId)))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_NOT_FOUND'));
				}

				$table = $this->getTable('ProductSeller');
				$data  = array('product_id' => $productId, 'seller_uid' => $sellerUid);

				$table->load($data);
				$table->bind($data);
				$table->set('state', $value);

				// If the listing is free extend it automatically for a year
				$this->helper->listing->extend($productId, $sellerUid, 0, 365, true);

				$table->store();

				$pks[] = $table->get('id');
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger($this->event_change_state, array('com_sellacious.product.selling', $productIds, $value));

		return $pks;
	}

	/**
	 * Method to save the form data
	 *
	 * @param   array  $data  The form data
	 *
	 * @return  mixed
	 *
	 * @since   1.6.0
	 *
	 * @throws  Exception
	 */
	public function setLanguage($data)
	{
		$productId  = $data['id'];
		$lang       = $data['language'];
		$redirectTo = 0;

		if ($productId)
		{
			$redirectTo = $productId;

			$associations = $this->helper->product->getAssociations(
				'com_sellacious',
				'#__sellacious_products',
				'com_sellacious.product',
				$productId,
				'id',
				'alias',
				true
			);

			if (!empty($associations))
			{
				$association = array_values(array_filter($associations, function ($item) use ($lang) {
					return ($item->language == $lang);
				}));

				if (!empty($association))
				{
					$id = explode(':', $association[0]->id);
					$redirectTo = $id[0];
					return $redirectTo;
				}
			}

			$table = $this->getTable('Product');
			$table->load($productId);

			$oldLang = $table->get('language');

			if (empty($oldLang) || $oldLang == '*')
			{
				$table->bind(array('language' => $lang));

				$table->check();
				$table->store();

				$cache = new ProductsCacheBuilder;

				$cache->rebuild($productId);
			}
			else
			{
				$redirectTo = 0;
			}
		}

		return $redirectTo;
	}

	/**
	 * Remove the selected e-product media record and its referenced media files. With (optionally) extra check for the product_id.
	 *
	 * @param   int  $id
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function removeEProductMedia($id)
	{
		$table = $this->getTable('EProductMedia');

		// Since deletion is only allowed when editing a certain product for a seller so session match is optimum for security.
		$product_id = $this->app->getUserState('com_sellacious.edit.product.id');
		$seller_uid = $this->app->getUserState('com_sellacious.edit.product.seller_uid');

		$table->load($id);

		if (!$table->get('id'))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_EPRODUCT_MEDIA_NOT_FOUND'));
		}

		if ($table->get('product_id') != $product_id || $table->get('seller_uid') != $seller_uid)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_EPRODUCT_MEDIA_NOT_AUTHORISED'));
		}

		$filter = array(
			'list.select' => 'a.id',
			'table_name'  => 'eproduct_media',
			'context'     => array('media', 'sample'),
			'record_id'   => $table->get('id'),
		);

		$files = $this->helper->media->loadColumn($filter);

		// Attempt to remove linked files
		$this->helper->media->remove($files);

		return $table->delete();
	}

	/**
	 * Method to change the published state of one or more records.
	 *
	 * @param   array    $pks    A list of the primary keys to change.
	 * @param   integer  $value  The value of the published state.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function publish(&$pks, $value = 1)
	{
		if (!parent::publish($pks, $value))
		{
			return false;
		}

		// Check if any products were affected or not
		if (!$pks)
		{
			return true;
		}

		ManufacturerRole::refreshProductCount();
		SellerRole::refreshProductCount();

		$toUpdate = $this->helper->product->getCategories($pks, true);

		ProductCategoryNestedList::refreshItemCount($toUpdate);
		ProductCategoryNestedList::rebuildItemCountOrdering();

		return true;
	}

	/**
	 * Unlink deleted/trashed categories from products
	 *
	 * @param   int[]     $pks    Product ids
	 * @param   int|null  $value  Whether to unlink deleted (NULL) or trashed (-2) categories
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function unlinkCategories($pks, $value = null)
	{
		if ($pks)
		{
			$dispatcher = $this->helper->core->loadPlugins();

			$db    = $this->_db;
			$query = 'DELETE a FROM ' . $db->qn('#__sellacious_product_categories', 'a')
					. ' LEFT JOIN ' . $db->qn('#__sellacious_categories', 'b') . ' ON b.id = a.category_id'
					. ' WHERE b.state ' . ($value ? '= ' . (int) $value : 'IS NULL')
					. ' AND ' . sprintf('a.product_id IN (%s)', implode(',', $pks));

			$db->setQuery($query)->execute();

			$dispatcher->trigger('onUnlinkCategories', array('com_sellacious.product', $pks));
		}

		return true;
	}
}
