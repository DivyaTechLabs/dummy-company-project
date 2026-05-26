<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Event\EventHelper;
use Sellacious\Price\PriceHelper;
use Sellacious\Product as ProductItem;
use Sellacious\Seller;
use Sellacious\Template\ProductDescriptionsTemplate;

/**
 * Sellacious product model
 *
 * @since   1.0.0
 */
class SellaciousModelProduct extends SellaciousModelItem
{
	/**
	 * Stock method to auto-populate the model state.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   12.2
	 */
	protected function populateState()
	{
		parent::populateState();

		$code  = $this->app->input->get('p');
		$valid = $this->helper->product->parseCode($code, $productId, $variantId, $sellerUid);

		if ($valid)
		{
			$this->app->input->set('id', $productId);
			$this->app->input->set('variant_id', $variantId);
			$this->app->input->set('seller_uid', $sellerUid);

			$this->state->set($this->name . '.id', $productId);
			$this->state->set($this->name . '.variant_id', $variantId);
			$this->state->set($this->name . '.seller_uid', $sellerUid);
			$this->state->set($this->name . '.code', $code);
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		$this->state->set($this->name . '.multi_variant', $config->get('multi_variant'));
		$this->state->set($this->name . '.multi_seller', $config->get('multi_seller'));
		$this->state->set($this->name . '.default_seller', $config->get('default_seller'));

		$arguments = array(
			'context' => 'com_sellacious.product',
			'state'   => &$this->state,
		);

		EventHelper::trigger('onPopulateState', $arguments);
	}

	/**
	 * Return a product item
	 *
	 * @param   int  $pk  The id of the primary key.
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getItem($pk = null)
	{
		static $cache;

		$cache_key = md5(serialize($this->state));

		if (empty($cache[$cache_key]))
		{
			$config       = ConfigHelper::getInstance('com_sellacious');
			$skipVariants = !$config->get('show_variants', true) && !$config->get('show_variant_switcher', true);
			$product_id   = $this->state->get($this->name . '.id', $pk);
			$seller_oid   = $this->state->get($this->name . '.seller_uid');
			$cacheRecord  = $this->switchItem();

			if (!$cacheRecord || !$cacheRecord->seller_uid)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_NO_SELLER_SELLING'));
			}

			$categories = json_decode($cacheRecord->category_id);

			if (count($categories) === 0)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_PRODUCT_NO_CATEGORY'), 404);
			}

			$variant_id = $cacheRecord->variant_id;
			$seller_uid = $cacheRecord->seller_uid;

			$this->state->set($this->name . '.variant_id', $variant_id);
			$this->state->set($this->name . '.seller_uid', $seller_uid);
			$this->state->set($this->name . '.code', $cacheRecord->code);

			if ($seller_oid && $seller_oid != $seller_uid)
			{
				JLog::add(JText::_('COM_SELLACIOUS_PRODUCT_SPECIFIED_SELLER_NOT_SELLING_ITEM_SWITCHED'), JLog::NOTICE, 'jerror');
			}

			$product = new ProductItem($product_id, $variant_id, $seller_uid);
			$seller  = new Seller($seller_uid);

			$sellerProp    = $seller->getAttributes();
			$sellerAttribs = $product->getSellerAttributes($seller_uid);

			$product->bind($sellerProp, 'seller');
			$product->bind($sellerAttribs);

			$object = (object) $product->getAttributes();

			$multiVariant    = $this->state->get($this->name . '.multi_variant');
			$variantSeparate = $multiVariant == 2;

			$showVariant = $config->get('show_variant_specifications', true);
			$specTypes   = $showVariant ? array('core', 'variant') : array('core');

			$object->code             = $product->getCode($seller_uid);
			$object->categories       = $product->getCategories(false);
			$object->specifications   = $product->getSpecifications(false, $specTypes);
			$object->images           = $product->getImages(true, true);
			$object->attachments      = $this->helper->product->getAttachments($product_id, $variant_id, $seller_uid);
			$object->datasheet        = $this->helper->media->loadObject(array('record_id' => $product_id,'context' => 'datasheet', 'table_name' => 'products', 'state' => 1));
			$object->special_listings = $product->getSpecialListings($seller_uid);
			$object->seller_rating    = $this->helper->rating->getSellerRating($seller_uid);
			$object->rating           = $this->helper->rating->getProductRating($product_id, ($variantSeparate ? $variant_id : null));

			if ($object->type == 'package')
			{
				$object->package_items = $this->helper->package->getProducts($product_id, true);
			}

			$this->helper->product->setReturnExchange($object);

			$variantIds = $product->getVariants();
			$sellerUids = $product->getSellers();

			$object->sellers  = $this->getItemSellers($sellerUids, $variantIds);
			$object->variants = !$skipVariants ? $this->getItemVariants($sellerUids) : array();

			// Organize price attributes
			$object->prices    = $product->getPrices($seller_uid);
			$object->price     = (object) $product->getPrice($seller_uid, $object->quantity_min ?: 1);
			$object->shoprules = $this->helper->shopRule->toProduct($object->price, true, true);

			$object->listings_by_type = $this->getListingsByType($cacheRecord);

			if (abs($object->price->list_price) >= CURRENCY_PRECISION)
			{
				$object->price->list_price = $object->price->list_price_final;
			}

			foreach ($object->prices as &$alt_price)
			{
				$alt_price->basic_price = $alt_price->sales_price;

				$this->helper->shopRule->toProduct($alt_price);
			}

			$offers = array();
			$taxes  = array();

			foreach ($object->shoprules as &$rule)
			{
				if ($rule->type == 'discount')
				{
					$offers[] = &$rule;
				}
				elseif ($rule->type == 'tax')
				{
					$taxes[] = &$rule;
				}
			}

			$object->offers = $offers;
			$object->taxes  = $taxes;

			$object->qty_title = $this->helper->product->getQuantityTitle($object->product_id, $object->categories, $object->params, JText::_('COM_SELLACIOUS_PRODUCT_BUY_QUANTITY_INPUT_LABEL'));
			$object->barcodes  = $this->getBarcodes($object);

			$object->stock_capacity = $this->helper->product->generateRandomStockIfZero($object);

			$groupedAttachments = [];

			foreach ($object->attachments as $attachment)
			{
				if (!isset($groupedAttachments[$attachment->group]))
				{
					$groupedAttachments[$attachment->group] = [];
				}

				$groupedAttachments[$attachment->group][] = $attachment;
			}

			uksort($groupedAttachments,
				function($group1, $group2)
				{
					if (is_null($group1) || $group1 == '')
					{
						return 1;
					}
					elseif (is_null($group2) || $group2 == '')
					{
						return -1;
					}
					else
					{
						return $group1 <=> $group2;
					}
				}
			);

			$object->grouped_attachments = $groupedAttachments;

			$template   = new ProductDescriptionsTemplate($object);
			$descConfig = ConfigHelper::getInstance('com_sellacious', 'descriptions');

			if (strlen(trim(strip_tags($object->introtext))) < 1)
			{
				$object->introtext = $template->parse($descConfig->get('introtext', ''));
			}
			else
			{
				$object->introtext = $template->parse($object->introtext);
			}

			if (strlen(trim(strip_tags($object->description))) < 1)
			{
				$object->description = $template->parse($descConfig->get('description', ''));
			}
			else
			{
				$object->description = $template->parse($object->description);
			}

			if (strlen(trim(strip_tags($object->variant_description))) < 1)
			{
				$object->variant_description = $template->parse($descConfig->get('variant_description', ''));
			}
			else
			{
				$object->variant_description = $template->parse($object->variant_description);
			}

			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onProcessProduct', array('com_sellacious.product', $object));

			$cache[$cache_key] = $object;
		}

		return $cache[$cache_key];
	}

	/**
	 * Return a product item
	 *
	 * @return  stdClass  An array containing
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function switchItem()
	{
		$productId = $this->state->get($this->name . '.id');
		$variantId = $this->state->get($this->name . '.variant_id');
		$sellerUid = $this->state->get($this->name . '.seller_uid');

		// If someone feels that cache in not reliable enough, they may opt to use {ProductCacheRecord} instead
		$loader  = new ProductsCacheReader;

		$loader->filterValue('product_id', (int) $productId, '=');
		$loader->filterValue('is_visible', 0, '>');

		if (!$variantId)
		{
			$loader->filterValue('variant_id', 0, '=');
		}

		$records = (array) $loader->getItems();
		$records = ArrayHelper::sortObjects($records, 'is_visible', -1);

		foreach ($records as $record)
		{
			if ((!$sellerUid || $sellerUid == $record->seller_uid) && (!$variantId || $variantId == $record->variant_id))
			{
				return $record;
			}
		}

		return $records ? reset($records) : null;
	}

	/**
	 * Save the submitted query for the selected product item
	 *
	 * @param   array   $query
	 * @param   string  $code
	 *
	 * @return  int  Record id of the query
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 */
	public function saveQuery($query, $code)
	{
		// Todo: May be check (in controller) if query is permitted for this seller/product as of global config
		$this->helper->product->parseCode($code, $product_id, $variant_id, $seller_uid);

		$array = array(
			'query'      => $this->helper->productQuery->prepare($query),
			'product_id' => $product_id,
			'variant_id' => $variant_id,
			'seller_uid' => $seller_uid,
		);

		$table = $this->getTable('ProductQuery');
		$table->bind($array);
		$table->check();

		$dispatcher = $this->helper->core->loadPlugins('content');
		$dispatcher->trigger('onContentBeforeSave', array('com_sellacious.product.query', &$table, true));

		$table->store();

		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product.query', &$table, true));

		return $table->get('id');
	}

	/**
	 * Get the query form for the selected product/variant/seller
	 *
	 * @return  JForm|bool
	 *
	 * @since   1.1.0
	 */
	public function getQueryForm()
	{
		try
		{
			$product_id = (int) $this->getState($this->name . '.id');
			$seller_uid = (int) $this->getState($this->name . '.seller_uid');
			$field_ids  = $this->getQueryFields($product_id, $seller_uid);
			$source     = $this->helper->field->createFormXml($field_ids, 'basic', 'query');

			if (empty($source))
			{
				$form = false;
			}
			else
			{
				$path = JPATH_SELLACIOUS . '/components/com_sellacious/models/fields';
				JFormHelper::addFieldPath($path);

				$name    = strtolower($this->option . '.' . $this->name);
				$options = array('control' => 'jform', 'load_data' => true);
				$form    = JForm::getInstance($name, $source->asXML(), $options, false, false);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return $form;
	}

	/**
	 * Get the checkout question form for the selected product/variant/seller
	 *
	 * @return  JForm|bool
	 *
	 * @since   2.4.0
	 */
	public function getCheckoutQuestionForm()
	{
		try
		{
			$form = $this->helper->cart->getCheckoutForm(true, 'products', $this->state->get('product.code', ''));
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return $form;
	}

	/**
	 * Get list of fields in given categories including hierarchical parents
	 *
	 * @param   int  $product_id  Product Id
	 * @param   int  $seller_uid  Seller's User Id
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 */
	protected function getQueryFields($product_id, $seller_uid)
	{
		static $cache = array();

		if (empty($cache))
		{
			$seller       = $this->helper->product->getSeller($product_id, $seller_uid);
			$queryForm    = explode(',', $seller->query_form);
			$globalFields = $this->helper->field->getGlobalFields('queryform');

			if ($globalFields)
			{
				foreach ($globalFields as $globalField)
				{
					array_unshift($queryForm, $globalField);
				}
			}

			if (is_array($queryForm) && count($queryForm))
			{
				$cache = $this->helper->field->getListWithGroup($queryForm);
			}
		}

		return $cache;
	}

	/**
	 * Save the asked question for the product item
	 *
	 * @param   array  $data
	 *
	 * @return  int  Record id of the query
	 *
	 * @since   1.6.0
	 */
	public function saveQuestion($data)
	{
		$db = JFactory::getDbo();

		$record                   = new stdClass;
		$record->id               = null;
		$record->product_id       = $data['p_id'];
		$record->variant_id       = $data['v_id'];
		$record->seller_uid       = $data['s_uid'];
		$record->questioner_name  = $data['questioner_name'];
		$record->questioner_email = $data['questioner_email'];
		$record->question         = $data['question'];
		$record->created          = JFactory::getDate()->toSql();
		$record->created_by       = $data['created_by'];

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentBeforeSave', array('com_sellacious.question', $record, true));

		$db->insertObject('#__sellacious_product_questions', $record, 'id');

		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.question', $record, true));

		return $record->id;
	}

	/**
	 * Find the variant having stock for a given seller
	 *
	 * @param   int[]  $variants
	 * @param   int    $productId
	 * @param   int    $variantId
	 * @param   int    $sellerUid
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	protected function findSellerVariant(array $variants, $productId, $variantId, $sellerUid)
	{
		$filter = array(
			'list.select' => 'stock + over_stock AS stock_capacity',
			'list.from'   => '#__sellacious_product_sellers',
			'product_id'  => $productId,
			'seller_uid'  => $sellerUid,
			'state'       => 1,
		);
		$productStock = $this->helper->product->loadResult($filter);

		// If main variant selected and has stock, nada!
		if ($variantId == 0 && $this->checkStockAndPrice($productId, $variantId, $sellerUid, $productStock))
		{
			return $variantId;
		}

		$filter = array(
			'list.select' => 'variant_id, stock + over_stock AS stock_capacity',
			'list.from'   => '#__sellacious_variant_sellers',
			'seller_uid'  => $sellerUid,
			'variant_id'  => $variants,
			'state'       => 1,
		);

		$records = $this->helper->variant->loadObjectList($filter);
		$stocks  = ArrayHelper::getColumn($records, 'stock_capacity', 'variant_id');

		// If variant is selected and selected seller has stock, voila!
		if ($variantId)
		{
			$stock = ArrayHelper::getValue($stocks, $variantId);

			if ($this->checkStockAndPrice($productId, $variantId, $sellerUid, $stock))
			{
				return $variantId;
			}
		}

		// Find a variant with stock, switch!
		foreach ($stocks as $vid => $stock)
		{
			if ($this->checkStockAndPrice($productId, $vid, $sellerUid, $stock))
			{
				return $vid;
			}
		}

		// See if we can fallback to main product
		if ($this->checkStockAndPrice($productId, 0, $sellerUid, $productStock))
		{
			return 0;
		}

		return null;
	}

	/**
	 * Find the variant having stock for a given seller
	 *
	 * @param   int[]  $sellerUids
	 * @param   int    $productId
	 * @param   int    $variantId
	 * @param   int    $sellerUid
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	protected function findVariantSeller(array $sellerUids, $productId, $variantId, $sellerUid)
	{
		if ($variantId)
		{
			$filter  = array(
				'list.select' => 'seller_uid, stock + over_stock AS stock_capacity',
				'list.from'   => '#__sellacious_variant_sellers',
				'variant_id'  => $variantId,
				'seller_uid'  => $sellerUids,
				'state'       => 1,
			);
		}
		else
		{
			$filter  = array(
				'list.select' => 'seller_uid, stock + over_stock AS stock_capacity',
				'list.from'   => '#__sellacious_product_sellers',
				'product_id'  => $productId,
				'seller_uid'  => $sellerUids,
				'state'       => 1,
			);
		}

		$records = $this->helper->variant->loadObjectList($filter);
		$stocks  = ArrayHelper::getColumn($records, 'stock_capacity', 'seller_uid');

		// If seller is selected and has stock, voila!
		if (array_key_exists($sellerUid, $stocks))
		{
			$stock = ArrayHelper::getValue($stocks, $sellerUid);

			if ($this->checkStockAndPrice($productId, $variantId, $sellerUid, $stock))
			{
				return $sellerUid;
			}
		}

		// Find a seller who has stock, switch!
		foreach ($stocks as $uid => $stock)
		{
			if ($uid != $sellerUid && $this->checkStockAndPrice($productId, $variantId, $uid, $stock))
			{
				return $uid;
			}
		}

		return null;
	}

	/**
	 * Check the given product-variant-seller combination for a valid price and stock
	 *
	 * @param   int  $productId
	 * @param   int  $variantId
	 * @param   int  $sellerUid
	 * @param   int  $stock
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	protected function checkStockAndPrice($productId, $variantId, $sellerUid, $stock)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('hide_out_of_stock') && $stock <= 0)
		{
			return false;
		}

		if (!$config->get('hide_zero_priced'))
		{
			return true;
		}

		$handler = PriceHelper::getPsxHandler($productId, $sellerUid);

		return $handler->isValidPrice($productId, $variantId, $sellerUid);
	}

	/**
	 * Get product variants excluding the active variant
	 *
	 * @param   array  $sellerUids
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getItemVariants(array $sellerUids)
	{
		$multiVariant = $this->state->get($this->name . '.multi_variant');

		if (!$multiVariant)
		{
			return array();
		}

		$variantSeparate = $multiVariant == 2;

		$productId = $this->state->get($this->name . '.id');
		$variantId = $this->state->get($this->name . '.variant_id');
		$sellerUid = $this->state->get($this->name . '.seller_uid');

		$records    = array();
		$filter     = array('list.select' => 'a.id', 'product_id' => $productId, 'state' => 1);
		$variantIds = $this->helper->variant->loadColumn($filter);
		$variantIds = array_unique(array_diff(array_merge($variantIds, array(0)), array($variantId)));

		foreach ($variantIds as $varId)
		{
			$vSUid = $this->findVariantSeller($sellerUids, $productId, $varId, $sellerUid);

			if ($vSUid)
			{
				$vProduct = new ProductItem($productId, $varId, $vSUid);
				$oVariant = (object) $vProduct->getAttributes();

				$oVariant->code      = $vProduct->getCode($vSUid);
				$oVariant->images    = $vProduct->getImages(true, true);
				$oVariant->price     = $vProduct->getPrice($vSUid, 1);
				$oVariant->seller    = $vProduct->getSellerAttributes($vSUid);
				$oVariant->rating    = $this->helper->rating->getProductRating($productId, $variantSeparate ? $varId : null);
				$oVariant->shoprules = $this->helper->shopRule->toProduct($oVariant->price, true, true);

				$records[] = $oVariant;
			}
		}

		return $records;
	}

	/**
	 * Get product sellers excluding the active seller
	 *
	 * @param   int[]  $sellerUids
	 * @param   int[]  $variantIds
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getItemSellers(array $sellerUids, array $variantIds)
	{
		$sellers = array();

		$productId = $this->state->get($this->name . '.id');
		$variantId = $this->state->get($this->name . '.variant_id');
		$sellerUid = $this->state->get($this->name . '.seller_uid');

		$sellerUids = array_diff($sellerUids, array($sellerUid));

		foreach ($sellerUids as $oSellerUid)
		{
			$varId = $this->findSellerVariant($variantIds, $productId, $variantId, $oSellerUid);

			if ($varId !== null)
			{
				$sProduct    = new ProductItem($productId, $varId);
				$sAttributes = $sProduct->getSellerAttributes($oSellerUid);

				// Temporary workaround
				$seller   = new Seller($oSellerUid);
				$registry = new Registry($sAttributes);
				$registry->set('seller', $seller->getAttributes());

				$obj = (object) $registry->flatten('_');

				unset($registry);

				// Product type and product code (not to be confused with seller_type, seller_code)
				$obj->type          = $sProduct->get('type');
				$obj->code          = $sProduct->getCode($oSellerUid);
				$obj->price         = $sProduct->getPrice($oSellerUid, 1);
				$obj->shoprules     = $this->helper->shopRule->toProduct($obj->price, true, true);
				$obj->seller_rating = $this->helper->rating->getSellerRating($oSellerUid);

				$this->helper->product->setReturnExchange($obj, true);

				$sellers[] = $obj;
			}
		}

		return $sellers;
	}

	/**
	 * Method to get product record from cache
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getProductCacheRecord($product_id, $variant_id, $seller_uid)
	{
		$loader = new ProductsCacheReader;

		$loader->filterValue('product_id', (int) $product_id, '=');
		$loader->filterValue('variant_id', (int) $variant_id, '=');
		$loader->filterValue('seller_uid', (int) $seller_uid, '=');

		return $loader->getItem();
	}

	/**
	 * Method to get listings by listing type
	 *
	 * @param   stdClass  $product
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getListingsByType($product)
	{
		$results = array();

		if (!$product->listings_by_type)
		{
			return array();
		}

		$listings = (array) (is_string($product->listings_by_type) ? json_decode($product->listings_by_type, true) : $product->listings_by_type);

		$singleListing = count($listings) == 1;

		// Preloading the items will slow down the page unnecessarily, may be we should add a URL-Modal instead of inline-modal
		foreach ($listings as $li => &$listing)
		{
			if (!$this->helper->listingtype->loadResult(array('list.select' => 'a.id', 'id' => $li, 'state' => 1)))
			{
				continue;
			}

			// If there are counts for only 1 listing and that count is only 1, then we don't need to show them
			if ($singleListing && $listing['count'] == 1)
			{
				return array();
			}

			$items = array();

			foreach ($listing['item_uids'] as $itemUid)
			{
				$this->helper->product->parseCode($itemUid, $product_id, $variant_id, $seller_uid);

				$productItem  = new ProductItem($product_id, $variant_id, $seller_uid);
				$item         = $this->getProductCacheRecord($product_id, $variant_id, $seller_uid);
				$item->price  = $productItem->getPrice($seller_uid, 1);
				$item->images = $this->helper->product->getImages($product_id, $variant_id);

				$items[] = $item;
			}

			$listing['items'] = $items;

			$results[$li] = $listing;
		}

		return $results;
	}

	/**
	 * Method to extract barcodes from product object
	 *
	 * @param   stdClass  $product  The product object
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getBarcodes($product)
	{
		$item         = new Registry($product);
		$categories   = (array) $item->get('categories', array());
		$barcodeTypes = $this->helper->product->getAllowedBarcodeTypes($categories, true);
		$barcodes     = array();

		foreach ($barcodeTypes as $barcodeType)
		{
			$parts = explode('_', $barcodeType);

			if (count($parts) > 1)
			{
				$barcodes[$parts[1]][$parts[0]] = ($parts[0] == 'seller') ? $item->get($barcodeType) : $item->get('variant_' . $parts[1], $item->get($barcodeType));;
			}
			else
			{
				$barcodes[$barcodeType]['product'] = $item->get('seller_' . $barcodeType, $item->get('variant_' . $barcodeType, $item->get('product_' . $barcodeType)));
			}
		}

		return $barcodes;
	}

	/**
	 * Ajax query suggestion list
	 *
	 * @param   string  $context     What item type is searched - product-sku, product or manufacturer
	 * @param   string  $key         Searched key
	 * @param   array   $ids         The preselected Ids
	 * @param   int     $sellerUid   Product Seller User Id
	 * @param   bool    $separate    Whether to include product for each seller separately also
	 * @param   array   $types       Product Types
	 * @param   int[]   $excludeIds  Ids to exclude in the results
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function suggest($context, $key, $ids = null, $sellerUid = 0, $separate = false, $types = array(), $excludeIds = array())
	{
		if ($context === 'manufacturer')
		{
			$filters = array('list.select' => 'id, title', 'state' => 1);

			if ($ids)
			{
				$filters['id'] = $ids;
			}

			if ($key)
			{
				$filters['list.where'] = sprintf('title LIKE %1$s', $this->_db->q('%' . $this->_db->escape($key) . '%', false));
			}

			return $this->helper->manufacturer->loadObjectList($filters);
		}
		elseif (!$separate)
		{
			$filters = array('list.select' => 'id, title', 'state' => 1);

			if ($key)
			{
				$kw = $this->_db->q('%' . $this->_db->escape($key) . '%', false);

				$filters['list.where'][] = sprintf($context == 'product' ? 'title LIKE %1$s' : '(title LIKE %1$s OR local_sku LIKE %1$s)', $kw);
			}

			if ($ids)
			{
				$filters['id'] = $ids;
			}

			if ($excludeIds)
			{
				$filters['list.where'][] = 'a.id NOT IN (' . implode(',', array_map('intval', $excludeIds)) . ')';
			}

			return $this->helper->product->loadObjectList($filters);
		}
		else
		{
			$loader = new ProductsCacheReader;

			$loader->filterValue('product_active', 1);
			$loader->filterValue('variant_id', 0);

			if (!empty($types))
			{
				$loader->filterValue('product_type', $types, 'IN');
			}

			if ($key)
			{
				if ($context === 'product')
				{
					$loader->addFilter(new FilterElement('str_contains', 'product_title', $key));
				}
				else
				{
					$or = new FilterSet('or');

					$or->addElement(new FilterElement('str_contains', 'product_title', $key));
					$or->addElement(new FilterElement('str_contains', 'product_sku', $key));
					$or->addElement(new FilterElement('str_contains', 'code', $key));

					$loader->addFilter($or);
				}
			}

			if (is_array($ids) && count($ids))
			{
				$wOrId = new FilterSet('or');

				foreach ($ids as $id)
				{
					if (is_numeric($id))
					{
						$wAnd = new FilterSet('and');

						$wAnd->addElement(new FilterElement('=', 'product_id', (int) $id));
						$wAnd->addElement(new FilterElement('=', 'variant_id', 0));

						$wOrId->addElement($wAnd);
					}
					elseif ($this->helper->product->parseCode($id))
					{
						$wOrId->addElement(new FilterElement('=', 'code', $id));
					}
				}

				$loader->addFilter($wOrId);
			}

			if ($sellerUid)
			{
				$loader->addSelect(new SelectField('code', 'record_id'));

				$loader->addFilter(new FilterElement('=', 'seller_uid', (int) $sellerUid));
			}
			else
			{
				$loader->addSelect(new SelectField('product_uid', 'record_id'));
			}

			if ($excludeIds)
			{
				$not = new FilterSet('not');
				$not->addElement(new FilterElement('in', 'product_id', $excludeIds));
				$loader->addFilter($not);
			}

			$loader->addSelect(new SelectField('product_title'));
			$loader->addSelect(new SelectField('product_id'));
			$loader->addSelect(new SelectField('product_type'));

			$options = array();
			$items   = $loader->getItems(0, 1000);

			foreach ($items as $item)
			{
				if ($item->product_type == 'package')
				{
					$products = $this->helper->package->getProducts($item->product_id, true);
					$types    = array_unique(ArrayHelper::getColumn($products, 'type'));

					// Exclude package products which only have electronic products
					if (!in_array('physical', $types))
					{
						continue;
					}
				}

				$options[] = array('id' => $item->record_id, 'title' => $item->product_title);
			}

			return $options;
		}
	}
}
