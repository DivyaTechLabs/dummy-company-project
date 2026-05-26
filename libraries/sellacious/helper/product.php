<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Barcode\BarcodeHelper;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigForm\Security as SecurityForm;
use Sellacious\Config\ConfigHelper;
use Sellacious\CustomField\CustomField;
use Sellacious\CustomField\Product\ProductCustomFieldCollection;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Media\Image\ImageHelper;
use Sellacious\Product;
use Sellacious\Seller;
use Sellacious\UOM\UnitCompat;

/**
 * Sellacious product helper
 *
 * @since   1.0.0
 */
class SellaciousHelperProduct extends SellaciousHelperBase
{
	/**
	 * Retrieve a list of all category ids that a given product belongs to
	 *
	 * @param   int|int[]  $productIds      Product id
	 * @param   bool       $includeParents  Include the parent categories
	 *
	 * @return  int[]
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.0.0
	 */
	public function getCategories($productIds, $includeParents = false)
	{
		$productIds = is_array($productIds) ? array_filter($productIds) : array_filter([$productIds]);

		if (!$productIds)
		{
			return [];
		}

		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->select('DISTINCT c.category_id')
			->from($db->qn('#__sellacious_product_categories', 'c'))
			->where(sprintf('product_id IN (%s)', implode(',', array_map('intval', $productIds))));

		$db->setQuery($query);

		$categories = $db->loadColumn();

		if ($includeParents)
		{
			$categories = $this->helper->category->getParents($categories, true);
		}

		return (array) $categories;
	}

	/**
	 * Extract the category hierarchy path from the product id
	 *
	 * @param   int   $product_id  Product id
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	public function getCategoriesLevels($product_id)
	{
		$categories   = array();
		$category_ids = (array) $this->getCategories($product_id);

		if (count($category_ids) > 0)
		{
			$categories = $this->helper->category->getTreeLevels($category_ids);
		}

		return $categories;
	}

	/**
	 * Assign selected product to given categories un-assign from others
	 *
	 * @param   int        $productId   Product Id of the product to be added
	 * @param   int|int[]  $categories  Target categories, other associations will be removed
	 *
	 * @return  int[]  Array of categories which were removed or added to the product
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function setCategories($productId, $categories)
	{
		$current    = $this->getCategories($productId);
		$categories = (array) $categories;

		$remove = array_diff($current, $categories);
		$addNew = array_diff($categories, $current);

		$this->removeCategories($productId, $remove);
		$this->addCategories($productId, $addNew);

		return array_merge($remove, $addNew);
	}

	/**
	 * Method to remove category(ies) from a product
	 *
	 * @param   int        $product_id  Product id in concern
	 * @param   int|int[]  $categories  Category id or array of it to be removed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function removeCategories($product_id, $categories)
	{
		$categories = ArrayHelper::toInteger((array) $categories);

		if (count($categories) == 0)
		{
			return;
		}

		$query = $this->db->getQuery(true);

		$query->delete('#__sellacious_product_categories')
			->where('product_id = ' . $this->db->q($product_id))
			->where($this->db->qn('category_id') . ' IN (' . implode(',', $this->db->q($categories)) . ')');

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to add category(ies) to a product, in addition to any existing categories
	 *
	 * @param   int        $product_id  Product id in concern
	 * @param   int|int[]  $categories  Category id or array of it to be removed
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function addCategories($product_id, $categories)
	{
		$categories = ArrayHelper::toInteger((array) $categories);

		if (count($categories) == 0)
		{
			return;
		}

		if ($this->count(array('id' => $product_id)) == 0)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCT_NOT_FOUND'));
		}

		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->insert('#__sellacious_product_categories')
			->columns(array('product_id', 'category_id'));

		foreach ($categories as $category_id)
		{
			$filters = array(
				'list.from'   => '#__sellacious_product_categories',
				'product_id'  => $product_id,
				'category_id' => $category_id,
			);

			if (!$this->count($filters))
			{
				$query->values($db->q($product_id) . ', ' . $db->q($category_id));
			}
		}

		$db->setQuery($query)->execute();
	}

	/**
	 * Save the spec attributes of a product
	 *
	 * @param   int    $product_id  Product id in concern
	 * @param   array  $attributes  Associative array of spec field id and field value
	 * @param   bool   $reset       Remove current values before inserting
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function setSpecifications($product_id, array $attributes, $reset = true)
	{
		if ($reset)
		{
			$this->helper->field->clearValue('products', $product_id, array_keys($attributes), true);
		}

		foreach ($attributes as $field_id => $value)
		{
			$this->helper->field->setValue('products', $product_id, $field_id, $value);
		}
	}

	/**
	 * Get seller specific information for combination of a product and a seller
	 *
	 * @param   int  $product_id  Product Id in concern
	 * @param   int  $seller_uid  Selected seller
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getSeller($product_id, $seller_uid)
	{
		/** @var  SellaciousTableProductSeller  $table */
		$query = $this->db->getQuery(true);
		$table = $this->getTable('ProductSeller');

		$query->select('a.*')
			->from($this->db->qn($table->getTableName(), 'a'))
			->where('a.product_id = ' . (int) $product_id)
			->where('a.seller_uid = ' . (int) $seller_uid);

		$query->select('u.name, u.username, u.email')
			->join('inner', '#__users u ON u.id = a.seller_uid');

		$query->select('s.category_id, s.title AS company, s.code AS seller_code')
			->join('inner', '#__sellacious_sellers s ON u.id = s.user_id');

		try
		{
			$seller = $this->db->setQuery($query)->loadObject();
		}
		catch (Exception $e)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCTS_LOAD_SELLER_FAILED', $e->getMessage()));
		}

		if (!$seller)
		{
			$seller = (object) $table->getProperties();

			$seller->name        = '';
			$seller->username    = '';
			$seller->email       = '';
			$seller->category_id = '';
			$seller->company     = '';
			$seller->seller_code = '';
		}

		return $seller;
	}

	/**
	 * Get a list of all sellers for a given product
	 *
	 * @param   int   $product_id    Product id in concern
	 * @param   bool  $only_enabled  Whether to load published only records
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getSellers($product_id, $only_enabled = true)
	{
		$query = $this->db->getQuery(true);
		$table = $this->getTable('ProductSeller');

		$query->select('a.*')
			->from($this->db->qn('#__sellacious_product_sellers', 'a'))
			->where('a.product_id = ' . $this->db->q($product_id))
			->select('u.name, u.username, u.email')
			->join('inner', '#__users u ON u.id = a.seller_uid')
			->select('s.category_id, s.title AS company, s.code AS seller_code, s.store_name')
			->join('inner', '#__sellacious_sellers s ON u.id = s.user_id')
			->select('sp.currency, sp.mobile')
			->join('left', '#__sellacious_profiles sp ON sp.user_id = s.user_id');

		// Load desired properties from product table
		$query->select('p.type')
			->join('left', '#__sellacious_products AS p ON p.id = a.product_id')
			->group(array('a.product_id', 'a.seller_uid'));

		if ($only_enabled)
		{
			$query->where('a.state = 1');
			$query->where('s.state = 1');
			$query->where('u.block = 0');

			$nullDt = $this->db->getNullDate();
			$now    = JFactory::getDate()->toSql();
			$config = ConfigHelper::getInstance('com_sellacious');

			if (!$config->get('free_listing'))
			{
				$query->join('INNER', $this->db->qn('#__sellacious_seller_listing', 'l') . ' ON l.product_id = a.product_id AND l.seller_uid = a.seller_uid')
					->where('l.category_id = 0')
					->where('l.publish_up != ' . $this->db->q($nullDt))
					->where('l.publish_down != ' . $this->db->q($nullDt))
					->where('l.publish_up < ' . $this->db->q($now))
					->where('l.publish_down > ' . $this->db->q($now))
					->where('l.state = 1');
			}
		}

		try
		{
			$this->db->setQuery($query);

			$objects = $this->db->loadObjectList();

			if (is_array($objects))
			{
				array_walk($objects, array($table, 'parseJson'));
			}
		}
		catch (Exception $e)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCTS_LOAD_SELLERS_FAILED', $e->getMessage()));
		}

		return (array) $objects;
	}

	/**
	 * Get a list of user ids of all sellers for a given product
	 *
	 * @param   int   $product_id    Product id in concern
	 * @param   bool  $only_enabled  Whether to load published only records
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getSellerUids($product_id, $only_enabled = true)
	{
		$query = $this->db->getQuery(true);
		$table = $this->getTable('ProductSeller');

		$query->select('a.seller_uid')
			->from($this->db->qn($table->getTableName(), 'a'))
			->where('a.product_id = ' . $this->db->q($product_id))
			->join('inner', '#__users u ON u.id = a.seller_uid');

		if ($only_enabled)
		{
			$query->where('a.state = 1');
			$query->where('u.block = 0');

			$nullDt = $this->db->getNullDate();
			$now    = JFactory::getDate()->toSql();

			$config = ConfigHelper::getInstance('com_sellacious');

			if (!$config->get('free_listing'))
			{
				$query->join('INNER', $this->db->qn('#__sellacious_seller_listing', 'l') . ' ON l.product_id = a.product_id AND l.seller_uid = a.seller_uid')
					->where('l.category_id = 0')
					->where('l.publish_up != ' . $this->db->q($nullDt))
					->where('l.publish_down != ' . $this->db->q($nullDt))
					->where('l.publish_up < ' . $this->db->q($now))
					->where('l.publish_down > ' . $this->db->q($now))
					->where('l.state = 1');
			}
		}

		try
		{
			$this->db->setQuery($query);

			$results = $this->db->loadColumn();
		}
		catch (Exception $e)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCTS_LOAD_SELLERS_FAILED', $e->getMessage()));
		}

		return $results;
	}

	/**
	 * Get a list of all variants of a product along with their custom attributes
	 *
	 * @param   int     $productId     Product id for which variants are required
	 * @param   bool    $full_field    Whether to list full field info along with the values or just id => value pair
	 * @param   bool    $enabled_only  Only get published variants
	 * @param   string  $language      Language to which variant fields need to be translated to
	 * @param   int     $offset        Row offset from which variants need to be fetched
	 * @param   int     $limit         Number of variants to be fetched (0 means no limit)
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getVariants($productId, $full_field = false, $enabled_only = false, $language = null, $offset = 0, $limit = 0)
	{
		$filters = array('product_id' => $productId, 'list.start' => $offset, 'list.limit' => $limit);

		if ($enabled_only)
		{
			$filters['state'] = 1;
		}

		$variants = $this->helper->variant->loadObjectList($filters);

		// Preload product fields for the getSpecifications call to save repetitive evaluating inside it.
		$fields = $this->helper->product->getFields($productId, array('variant'));

		foreach ($variants as $variant)
		{
			$variant->fields = $this->helper->variant->getSpecifications($variant->id, $fields, $full_field, $language);
		}

		return $variants;
	}

	/**
	 * Get List of attachments for a given product
	 *
	 * @param   int  $productId  Product id of the item
	 * @param   int  $variantId  Variant id of the item
	 * @param   int  $sellerUid  Seller user id of the item
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.1
	 */
	public function getAttachments($productId, $variantId = 0, $sellerUid = null)
	{
		$itemsS    = array();
		$tableName = 'products';
		$context   = 'attachments';

		if ($sellerUid)
		{
			$filter = array(
				'list.select' => 'a.id, a.table_name, a.record_id, a.context, a.path, a.original_name, a.doc_type, a.doc_reference, a.is_external, a.label, a.group',
				'list.join'   => array(
					array('inner', '#__sellacious_product_sellers AS psx ON psx.id = a.record_id'),
				),
				'list.where'  => array(
					'psx.product_id = ' . (int) $productId,
					'psx.seller_uid = ' . (int) $sellerUid,
				),
				'table_name'  => 'product_sellers',
				'context'     => $context,
				'state'       => 1,
			);
			$itemsS = (array) $this->helper->media->loadObjectList($filter);
		}

		$filter = array(
			'list.select' => 'a.id, a.table_name, a.record_id, a.context, a.path, a.original_name, a.doc_type, a.doc_reference, a.is_external, a.label, a.group',
			'record_id'   => $productId,
			'table_name'  => $tableName,
			'context'     => $context,
			'state'       => 1,
		);
		$itemsB = (array) $this->helper->media->loadObjectList($filter);

		$args   = array($productId, $variantId, $sellerUid);
		$pFiles = $this->helper->media->getFilesFromPattern($tableName, $context, array($this, 'replaceCode'), $args);

		$items  = array_merge($itemsB, $pFiles, $itemsS);

		return $items;
	}

	/**
	 * Replace code from path.
	 *
	 * @param   string  $path       Attachment path
	 * @param   int     $productId  Product id of the item
	 * @param   int     $variantId  Variant id of the item
	 * @param   int     $sellerUid  Seller user id of the item
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.1
	 */
	public function replaceCode($path, $productId, $variantId, $sellerUid)
	{
		$productCols = array(
			'product_id'            => 'product_id',
			'variant_id'            => 'variant_id',
			'seller_uid'            => 'seller_uid',
			'code'                  => 'code',
			'title'                 => 'product_title',
			'type'                  => 'product_type',
			'product_sku'           => 'product_sku',
			'product_full_title'    => 'variant_title',
			'variant_alias'         => 'variant_alias',
			'product_full_sku'      => 'variant_sku',
			'manufacturer_sku'      => 'manufacturer_sku',
			'mf_id'                 => 'manufacturer_id',
			'manufacturer_name'     => 'manufacturer_name',
			'manufacturer_username' => 'manufacturer_username',
			'manufacturer_company'  => 'manufacturer_company',
			'manufacturer_code'     => 'manufacturer_code'
		);

		$sellerCols = [
			'seller_name'     => 'seller_name',
			'seller_username' => 'seller_username',
			'seller_company'  => 'seller_company',
			'seller_code'     => 'seller_code',
		];

		preg_match_all('#%(.*?)%#i', strtolower($path), $matches, PREG_SET_ORDER);

		$usedCodes            = ArrayHelper::getColumn($matches, 1);
		$flatCols             = array_merge($productCols, $sellerCols);
		$usedFlatCols         = array_intersect($flatCols, $usedCodes);
		$usedOthers           = array_diff($usedCodes, $flatCols);
		$usedSellerCols       = array_intersect($sellerCols, $usedCodes);
		$shouldSellerLoad     = count($usedSellerCols) > 0;
		$otherShortcodesCount = count($usedOthers);
		$hasRandomShortcode   = in_array('%RANDOM%', $usedOthers);
		$shouldSpecsLoad      = ($otherShortcodesCount > 0 && !$hasRandomShortcode) || ($otherShortcodesCount > 1 && $hasRandomShortcode);

		$specifications = array();

		try
		{
			$product       = new Product($productId, $variantId, $sellerUid);
			$sellerAttribs = $product->getSellerAttributes($sellerUid);

			$product->getAttributes();
			$product->bind($sellerAttribs);

			if ($shouldSellerLoad)
			{
				$seller     = new Seller($sellerUid);
				$sellerProp = $seller->getAttributes();

				$product->bind($sellerProp, 'seller');
			}

			if ($shouldSpecsLoad)
			{
				$specifications = $product->getSpecifications(false, ['core', 'variant'], true);
			}

			$item       = (object) $product->getAttributes();
			$item->code = $product->getCode();
		}
		catch (Exception $e)
		{
			$item = new stdClass();
		}

		if (count($usedFlatCols))
		{
			foreach ($usedFlatCols as $column => $shortcode)
			{
				$path = str_ireplace('%' . $shortcode . '%', isset($item, $item->$column) && $item->$column ? $item->$column : '(?!.*)', $path);
			}
		}

		if ($shouldSpecsLoad)
		{
			// Try to support spec fields, this is slow - we'd implement speedy later
			foreach ($usedOthers as $rKey)
			{
				if (substr($rKey, 0, 5) == 'spec_' && is_numeric($fid = str_replace('spec_', '', $rKey)))
				{
					$value = ArrayHelper::getValue($specifications, $fid);

					$path  = str_ireplace('%' . $rKey . '%', is_scalar($value) && $value ? $value : '(?!.*)', $path);
				}
			}
		}

		// Sure? if (strtoupper(JFile::stripExt(basename($path))) != '%RANDOM%')
		$path = str_ireplace('%RANDOM%', '*', $path);

		if (substr($path, -1) != '*' && strpos($path, '(?!.*)') === false && !JFile::getExt($path))
		{
			$path .= '.*';
		}

		return $path;
	}

	/**
	 * Get List of images for a given product, if no images are set an array containing one blank image is returned
	 *
	 * @param   int   $product_id  Product id of the item
	 * @param   int   $variant_id  Variant id of the item if it is not the main product
	 * @param   bool  $blank       Whether to return a blank (placeholder) image in case no matching images are found.
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getImages($product_id, $variant_id = null, $blank = true)
	{
		if ($variant_id)
		{
			$images = ImageHelper::getImages('variants', $variant_id);
		}

		if (empty($images))
		{
			$images = ImageHelper::getImages('products', $product_id);
		}

		if (!$variant_id)
		{
			$primary = ImageHelper::getImage('products', $product_id, 'primary_image');

			if ($primary)
			{
				array_unshift($images, $primary);
			}
		}

		$paths = [];

		foreach ($images as $image)
		{
			if (file_exists($image->getPath(true)))
			{
				$paths[] = $image->getPath();
			}
		}

		$pFiles = $this->helper->media->getFilesFromPattern('products', 'images', array($this, 'replaceCode'), array($product_id, $variant_id, 0));

		foreach ($pFiles as $file)
		{
			$path = $this->helper->media->getURL($file->path);

			if ($path != '')
			{
				$paths[] = $path;
			}
		}

		if (count($paths) == 0 && $blank)
		{
			$paths[] = $this->helper->media->getBlankImage(true);
		}

		return $paths;
	}

	/**
	 * Get List of images for a given product, if no images are set an array containing one blank image is returned
	 *
	 * @param   int   $product_id  Product id of the item
	 * @param   int   $variant_id  Variant id of the item if it is not the main product
	 * @param   bool  $blank       Whether to return a blank (placeholder) image in case no matching images are found.
	 * @param   bool  $url         Whether to convert the paths into urls routes.
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getImage($product_id, $variant_id = null, $blank = true, $url = true)
	{
		if ($variant_id)
		{
			$image = $this->helper->media->getImage('variants', $variant_id, false, $url);
		}
		else
		{
			$image = $this->helper->media->getImage('products.primary_image', $product_id, false, $url);
		}

		if (empty($image))
		{
			$image = $this->helper->media->getImage('products', $product_id, false, $url);
		}

		if (empty($image))
		{
			$pFiles = $this->helper->media->getFilesFromPattern('products', 'images', array($this, 'replaceCode'), array($product_id, $variant_id, 0));

			if (isset($pFiles[0]->path))
			{
				$image = $this->helper->media->getURL($pFiles[0]->path);
			}
		}

		if ($blank && strlen($image) == 0)
		{
			$image = $this->helper->media->getBlankImage(true);
		}

		return $image;
	}

	/**
	 * Get the fields for a selected product
	 *
	 * @param  int    $product_id  Product id in concern
	 * @param  array  $types       Type of fields viz 'core' or 'variant' or both to be loaded     *
	 *
	 * @return  CustomField[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getFields($product_id, $types = array('core', 'variant'))
	{
		$fields = new ProductCustomFieldCollection($product_id);

		return $fields->setScopes($types)->includeGlobal('product')->getList();
	}

	/**
	 * Update stock for a product for the given seller
	 *
	 * @param   int  $productId
	 * @param   int  $sellerUid
	 * @param   int  $stock
	 * @param   int  $overStock
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function setStock($productId, $sellerUid, $stock = null, $overStock = null)
	{
		$table = $this->getTable('ProductSeller');
		$keys  = array('product_id' => $productId, 'seller_uid' => $sellerUid);

		$table->load($keys);

		if (!$table->get('id'))
		{
			$table->bind($keys);
			$table->set('state', 1);
		}

		// Category must have been saved already otherwise this will break
		list($hStock, $dStock, $doStock) = $this->helper->product->getStockHandling($productId, $sellerUid);

		if ($hStock)
		{
			// Its ok, we have the value from input to be saved
		}
		elseif ($table->get('id'))
		{
			// If super stock management, do not change existing stock
			return true;
		}
		else
		{
			$stock     = $dStock;
			$overStock = $doStock;
		}

		$table->set('stock', $stock);
		$table->set('over_stock', $overStock);

		return $table->store();
	}

	/**
	 * Get stock for a product for the given seller
	 *
	 * @param   int  $productId
	 * @param   int  $variantId
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function getStock($productId, $variantId, $sellerUid)
	{
		if ($variantId)
		{
			if ($sellerUid)
			{
				$keys = array(
					'list.select' => 'a.stock, stock + over_stock AS stock_capacity, a.stock_sold, a.stock_reserved',
					'list.from'   => '#__sellacious_variant_sellers',
					'variant_id'  => $variantId,
					'seller_uid'  => $sellerUid,
					'state'       => 1,
				);
			}
			else
			{
				$keys = array(
					'list.select' => 'SUM(a.stock) AS stock, SUM(stock + over_stock) AS stock_capacity, SUM(a.stock_sold) AS stock_sold, SUM(a.stock_reserved) AS stock_reserved',
					'list.from'   => '#__sellacious_variant_sellers',
					'variant_id'  => $variantId,
					'state'       => 1,
				);
			}
		}
		else
		{
			if ($sellerUid)
			{
				$keys = array(
					'list.select' => 'a.stock, stock + over_stock AS stock_capacity, a.stock_sold, a.stock_reserved',
					'list.from'   => '#__sellacious_product_sellers',
					'product_id'  => $productId,
					'seller_uid'  => $sellerUid,
					'state'       => 1,
				);
			}
			else
			{
				$keys = array(
					'list.select' => 'SUM(a.stock) AS stock, SUM(stock + over_stock) AS stock_capacity, SUM(a.stock_sold) AS stock_sold, SUM(a.stock_reserved) AS stock_reserved',
					'list.from'   => '#__sellacious_product_sellers',
					'product_id'  => $productId,
					'state'       => 1,
				);
			}
		}

		$obj  = $this->loadObject($keys);

		return $obj;
	}

	/**
	 * Update price for a product for the given seller
	 *
	 * @param   int  $product_id
	 * @param   int  $seller_uid
	 * @param   int  $price_ovr
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function setPrice($product_id, $seller_uid, $price_ovr)
	{
		$table = $this->getTable('ProductSeller');
		$keys  = array('product_id' => $product_id, 'seller_uid' => $seller_uid);

		$table->load($keys);

		if ($table->get('id') == 0)
		{
			$table->bind($keys);
			$table->set('state', 1);
		}
		elseif (abs($table->get('product_price') - $price_ovr) < CURRENCY_PRECISION)
		{
			// If its not modified then exit early...
			return true;
		}

		$table->set('ovr_price', $price_ovr);

		// Detect removal of override price, and if so restore the calculated_price as final, else override
		$table->set('product_price', ($price_ovr < CURRENCY_PRECISION) ? $table->get('calculated_price') : $price_ovr);

		return $table->store();
	}

	/**
	 * Set the return and exchange settings to the product item
	 *
	 * @param   stdClass  $item
	 * @param   bool      $ignore_global  Whether to hide this info if coming from global
	 *
	 * @return  void
	 *
	 * @since   1.4.0
	 */
	public function setReturnExchange($item, $ignore_global = false)
	{
		$productId = isset($item->product_id) ? $item->product_id : $item->id;

		if ($item->type == 'electronic' || $this->helper->package->hasElectronicItemsOnly($productId))
		{
			$item->return_days   = 0;
			$item->return_icon   = '';
			$item->return_tnc    = '';

			$item->exchange_days = 0;
			$item->exchange_icon = '';
			$item->exchange_tnc  = '';

			return;
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		$allow_return   = $config->get('purchase_return', 0);
		$allow_exchange = $config->get('purchase_exchange', 0);

		$fk                 = array(
			'table_name'    => 'config',
			'context'       => 'purchase_return_icon',
			'record_id'     => 2,
			'doc_reference' => $item->return_days,
		);
		$global_return_icon = $this->helper->media->getFieldValue($fk, 'path');

		$fk                  = array(
			'table_name'    => 'config',
			'context'       => 'purchase_return_icon',
			'record_id'     => 2,
			'doc_reference' => $item->exchange_days,
		);
		$global_exchange_icon = $this->helper->media->getFieldValue($fk, 'path');

		switch ($allow_return)
		{
			case 3:
				if (isset($item->seller_uid) && $item->seller_uid)
				{
					$item->return_days = $this->helper->seller->getParam($item->seller_uid, 'return_days', 0);
					$item->return_icon = $global_return_icon;
					$item->return_tnc  = $this->helper->seller->getParam($item->seller_uid, 'return_tnc', '');
				}
				break;
			case 2:
				if ($item->return_days > 0)
				{
					$item->return_icon = $global_return_icon;

					if ($item->return_tnc == '')
					{
						$item->return_tnc = $config->get('purchase_return_tnc');
					}
				}
				break;
			case 1:
				if ($ignore_global)
				{
					$item->return_days = 0;
					$item->return_icon = '';
					$item->return_tnc  = '';
				}
				else
				{
					$fk     = array(
						'table_name' => 'config',
						'context'    => 'purchase_return_icon',
						'record_id'  => 1,
					);
					$return = $this->helper->media->getItem($fk);

					$item->return_days = (int) $return->doc_reference;
					$item->return_icon = $return->path;
					$item->return_tnc  = $config->get('purchase_return_tnc');
				}
				break;
			default:
				$item->return_days = 0;
				$item->return_tnc  = '';
				$item->return_icon = '';
		}

		switch ($allow_exchange)
		{
			case 3:
				if (isset($item->seller_uid) && $item->seller_uid)
				{
					$item->exchange_days = $this->helper->seller->getParam($item->seller_uid, 'exchange_days', 0);
					$item->exchange_icon = $global_exchange_icon;
					$item->exchange_tnc  = $this->helper->seller->getParam($item->seller_uid, 'exchange_tnc', '');
				}
				break;
			case 2:
				if ($item->exchange_days > 0)
				{
					$item->exchange_icon = $global_exchange_icon;

					if ($item->exchange_tnc == '')
					{
						$item->exchange_tnc = $config->get('purchase_exchange_tnc');
					}
				}
				break;
			case 1:
				if ($ignore_global)
				{
					$item->exchange_days = 0;
					$item->exchange_icon = '';
					$item->exchange_tnc  = '';
				}
				else
				{
					$fk       = array(
						'table_name' => 'config',
						'context'    => 'purchase_exchange_icon',
						'record_id'  => 1,
					);
					$exchange = $this->helper->media->getItem($fk);

					$item->exchange_days = (int) $exchange->doc_reference;
					$item->exchange_icon = $exchange->path;
					$item->exchange_tnc  = $config->get('purchase_exchange_tnc');
				}
				break;
			default:
				$item->exchange_days = 0;
				$item->exchange_icon = '';
				$item->exchange_tnc  = '';
		}
	}

	/**
	 * Get single valued code for a given product, variant and seller combination.
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 *
	 * @return  string  The item code
	 *
	 * @since   1.4.0
	 */
	public function getCode($product_id, $variant_id, $seller_uid)
	{
		// We allow no variant selection
		$pattern = $variant_id === '' ? 'P%dV%sS%d' : 'P%dV%dS%d';

		return sprintf($pattern, $product_id, $variant_id, $seller_uid);
	}

	/**
	 * Parse the single valued code for a given product, variant and seller combination and extract these fields.
	 *
	 * @param   string  $code
	 * @param   int     $product_id
	 * @param   int     $variant_id
	 * @param   int     $seller_uid
	 *
	 * @return  boolean  False, if the pattern does not match. True otherwise
	 *
	 * @since   1.4.0
	 */
	public function parseCode($code, &$product_id = null, &$variant_id = null, &$seller_uid = null)
	{
		// Regex is not wrapped inside ^ and $ intentionally.
		if (preg_match('/P([\d]+)V([\d]*)S(-1|[\d]+)/i', strtoupper($code), $matches))
		{
			list (, $product_id, $variant_id, $seller_uid) = $matches;

			// At least the product id must be greater than zero
			return $product_id > 0;
		}

		return false;
	}

	/**
	 * Whether the given product can be compared against other product/variants
	 *
	 * @param   int  $product_id  Product Id
	 *
	 * @return  boolean
	 *
	 * @since   1.4.0
	 */
	public function isComparable($product_id)
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$result = $config->get('product_compare');

		if (!$result)
		{
			return false;
		}

		try
		{
			$categories = $this->getCategories($product_id);

			if (count($categories) == 0)
			{
				return true;
			}
		}
		catch (Exception $e)
		{
			return true;
		}

		try
		{
			$query = $this->db->getQuery(true);
			$query->select('c.id, b.compare')
				->from('#__sellacious_categories AS c')
				->join('inner', '#__sellacious_categories AS b ON b.lft <= c.lft && c.rgt <= b.rgt')
				->where('c.id = ' . implode(' OR c.id = ', array_map('intval', $categories)))
				->order(('c.id ASC, b.lft DESC'));

			$objects = $this->db->setQuery($query)->loadObjectList();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::ALERT);

			return false;
		}

		$default = true;
		$ok      = true;
		$prev    = 0;

		foreach ($objects as $object)
		{
			if ($ok || $prev != $object->id)
			{
				// Reset iteration variable to awesome
				$ok   = true;
				$prev = $object->id;

				if ($object->compare == 1)
				{
					// If enabled, announce eureka!
					return true;
				}
				elseif ($object->compare == -1)
				{
					// If disabled, ditch this castle and now we default to false
					$ok      = false;
					$default = false;
				}
			}
		}

		// If at the last iteration we had awesome, then assume default 'yes', else it is a 'no'
		return $default;
	}

	/**
	 * Method to watermark e-product images with configured watermark overlay
	 *
	 * @param   int  $product_id
	 *
	 * @return  void
	 *
	 * @since   1.3.1
	 *
	 * @throws  Exception
	 *
	 * @deprecated
	 */
	public function watermark($product_id)
	{
		$filter    = array('table_name' => 'products', 'context' => 'eproduct', 'record_id' => $product_id);
		$eProducts = $this->helper->media->loadObjectList($filter);
		$eProducts = array_filter($eProducts, function ($eproduct) {
			$helper = SellaciousHelper::getInstance();

			return $helper->media->isImage(JPATH_ROOT . '/' . $eproduct->path);
		});

		list($watermark) = $this->helper->media->getImages('config.eproduct_image_watermark', 1, false, false);

		if (empty($eProducts) || !$watermark)
		{
			return;
		}

		foreach ($eProducts as $eproduct)
		{
			if (is_file(JPATH_SITE . '/' . $eproduct->path))
			{
				$folder   = $this->helper->media->getBaseDir('products/eproduct_sample/' . $product_id);
				$filename = ltrim($folder, '/\\ ') . '/' . sha1($eproduct->path) . '-' . $product_id . '.jpg';

				if (!is_file(JPATH_ROOT . '/' . $filename))
				{
					if ($this->helper->media->watermark($eproduct->path, $watermark, null, $filename))
					{
						$data = array(
							'table_name'    => 'products',
							'context'       => 'eproduct_sample',
							'record_id'     => $product_id,
							'path'          => $filename,
							'original_name' => '[w] ' . $eproduct->original_name,
							'type'          => 'image/jpeg',
							'state'         => 1,
						);

						$table = $this->getTable('Media');
						$table->save($data);
					}
				}
			}
		}
	}

	/**
	 * Calculate estimated shipping cost per unit for the given product
	 *
	 * @param   int  $productId
	 * @param   int  $variantId
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass
	 *
	 * @since   1.4.0
	 */
	public function getShippingDimensions($productId, $variantId, $sellerUid)
	{
		$dim = new stdClass;

		$table  = $this->getTable('PhysicalSeller');
		$filter = array(
			'list.select' => 'a.id',
			'list.from'   => '#__sellacious_product_sellers',
			'product_id'  => $productId,
			'seller_uid'  => $sellerUid,
		);

		$psxId = $this->helper->product->loadResult($filter);

		$table->load(array('psx_id' => $psxId));

		$dim->length = UnitCompat::value($table->get('length'));
		$dim->width  = UnitCompat::value($table->get('width'));
		$dim->height = UnitCompat::value($table->get('height'));
		$dim->weight = UnitCompat::value($table->get('weight'));

		$table = $this->getTable('ProductPhysical');
		$table->load(array('product_id' => $productId));

		if ($dim->length === '' || $dim->width === '' || $dim->height === '')
		{
			// If LxWxH not found in seller dimension, get from physical dimension
			$dim->length = UnitCompat::value($table->get('length'));
			$dim->width  = UnitCompat::value($table->get('width'));
			$dim->height = UnitCompat::value($table->get('height'));
		}

		if ($dim->weight === '')
		{
			// If weight not found in seller dimension, get from physical dimension
			$dim->weight = UnitCompat::value($table->get('weight'));
		}

		return $dim;
	}

	/**
	 * Create a placeholder record for the e-product
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 * @param   int  $state
	 *
	 * @return  stdClass
	 *
	 * @since   1.4.0
	 *
	 * @deprecated   We do not create draft eproductmedia now
	 */
	public function createEProductMedia($product_id, $variant_id, $seller_uid, $state = 1)
	{
		$table = $this->getTable('EProductMedia');

		$table->set('product_id', $product_id);
		$table->set('variant_id', $variant_id);
		$table->set('seller_uid', $seller_uid);
		$table->set('state', $state);

		$table->check();
		$table->store();

		$media = (object) $table->getProperties();

		$media->media  = null;
		$media->sample = null;

		return $media;
	}

	/**
	 * Get the list of e-product media records and its referenced media files for the selected product_id / variant_id / seller_uid.
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 * @param   int  $state
	 * @param   int  $is_latest
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	public function getEProductMedia($product_id, $variant_id, $seller_uid, $state = null, $is_latest = null)
	{
		$filter = array(
			'list.from'  => '#__sellacious_eproduct_media',
			'product_id' => $product_id,
			'variant_id' => $variant_id,
			'seller_uid' => $seller_uid,
			'list.order' => 'is_latest DESC'
		);

		if (isset($state))
		{
			$filter['state'] = (int) $state;
		}

		if (isset($is_latest))
		{
			$filter['is_latest'] = (int) $is_latest;
		}

		$items = $this->loadObjectList($filter);

		if (is_array($items))
		{
			$filter = array(
				'list.select' => 'a.id, a.path, a.state, a.original_name',
				'table_name'  => 'eproduct_media',
				'context'     => null,
				'record_id'   => null,
			);

			if (isset($state))
			{
				$filter['state'] = $state;
			}

			foreach ($items as &$item)
			{
				$filter['record_id'] = $item->id;

				$filter['context'] = 'media';
				$item->media       = $this->helper->media->loadObject($filter);

				$filter['context'] = 'sample';
				$item->sample      = $this->helper->media->loadObject($filter);
			}
		}
		else
		{
			$items = array();
		}

		return $items;
	}

	/**
	 * Get the product basic attribute that are specific to the product type but not dependent on the seller/variant
	 *
	 * @param   int     $product_id
	 * @param   string  $type
	 *
	 * @return  stdClass
	 *
	 * @since   1.4.0
	 */
	public function getAttributesByType($product_id, $type)
	{
		$result = new stdClass;

		if ($type == 'physical')
		{
			$table  = $this->getTable('ProductPhysical');
			$table->load(array('product_id' => $product_id));

			$result = (object) $table->getProperties();
		}
		elseif ($type == 'electronic')
		{
			// Nothing yet.
		}
		elseif ($type == 'package')
		{
			$table  = $this->getTable('ProductPackage');
			$table->load(array('product_id' => $product_id));

			$result = (object) $table->getProperties();
		}

		return $result;
	}

	/**
	 * Get the product seller attribute that are specific to the product type for the given seller
	 *
	 * @param   int     $product_id
	 * @param   int     $seller_uid
	 * @param   string  $type
	 *
	 * @return  stdClass
	 * @throws  Exception
	 *
	 * @since   1.4.0
	 */
	public function getSellerAttributesByType($product_id, $seller_uid, $type)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		/** @var  \SellaciousTableProductSeller  $table */
		$table = $this->getTable('ProductSeller');
		$query->select('a.*')
			->from($db->qn('#__sellacious_product_sellers', 'a'))
			->where('a.product_id = ' . (int) $product_id)
			->where('a.seller_uid = ' . (int) $seller_uid);

		if ($type == 'physical')
		{
			$query->select('psp.*')
				->join('left', $db->qn('#__sellacious_physical_sellers', 'psp') . ' ON psp.psx_id = a.id');
		}
		elseif ($type == 'electronic')
		{
			$query->select('pse.*')
				->join('left', $db->qn('#__sellacious_eproduct_sellers', 'pse') . ' ON pse.psx_id = a.id');
		}
		elseif ($type == 'package')
		{
			$query->select('psk.*')
				->join('left', $db->qn('#__sellacious_package_sellers', 'psk') . ' ON psk.psx_id = a.id');
		}
		else
		{
			return new stdClass;
		}

		$query->select('u.name, u.username, u.email')
			->join('inner', '#__users u ON u.id = a.seller_uid');

		$query->select('s.category_id, s.title AS company, s.code AS seller_code')
			->join('inner', '#__sellacious_sellers s ON u.id = s.user_id');

		$query->select('r.mobile')
			->join('left', '#__sellacious_profiles r ON r.user_id = a.seller_uid');

		try
		{
			$seller = $db->setQuery($query)->loadObject();

			if ($seller)
			{
				$table->parseJson($seller);
			}
		}
		catch (Exception $e)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_PRODUCTS_LOAD_SELLER_FAILED', $e->getMessage()));
		}

		if (!$seller)
		{
			$seller = (object) $table->getProperties();

			$seller->name        = '';
			$seller->username    = '';
			$seller->email       = '';
			$seller->mobile      = '';
			$seller->category_id = '';
			$seller->company     = '';
			$seller->seller_code = '';
		}

		return $seller;
	}

	/**
	 * Set the product basic attribute that are specific to the product type but not dependent on the seller/variant
	 *
	 * @param   array   $attributes
	 * @param   int     $product_id
	 * @param   string  $type
	 *
	 * @return  void
	 * @throws  Exception
	 *
	 * @since   1.4.0
	 */
	public function setAttributesByType($attributes, $product_id, $type)
	{
		if ($type == 'physical')
		{
			$table = $this->getTable('ProductPhysical');

			$table->load(array('product_id' => $product_id));

			$table->bind($attributes);
			$table->set('product_id', $product_id);

			$table->check();
			$table->store();
		}
		elseif ($type == 'electronic')
		{
			// Nothing yet.
		}
		elseif ($type == 'package')
		{
			$codes = ArrayHelper::getValue($attributes, 'products', '', 'string');
			$codes = explode(',', $codes);

			unset($attributes['products']);

			foreach ($codes as $i => $code)
			{
				$codes[$i] = $this->helper->product->parseCode($code, $pid, $vid) ? array('product_id' => $pid, 'variant_id' => $vid) : null;
			}

			$codes = array_filter($codes);

			$this->helper->package->setProducts($product_id, $codes);
			$this->helper->package->savePackage($attributes, $product_id);

			// Dimension attributes to save yet, see if they are required.
		}
	}

	/**
	 * Set the product seller attribute that are specific to the product type for the given seller
	 *
	 * @param   array   $attribs
	 * @param   int     $product_id
	 * @param   int     $seller_uid
	 * @param   string  $type
	 *
	 * @return  integer  The PSX_ID, viz. product seller x-reference key
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.0
	 */
	public function setSellerAttributesByType($attribs, $product_id, $seller_uid, $type)
	{
		// Todo: Create product type classes extended from base product class to handle each type of products
		// Extract the common properties for common table
		$table  = $this->getTable('ProductSeller');
		$table->load(array('product_id' => $product_id, 'seller_uid' => $seller_uid));

		$disableStock = ArrayHelper::getValue($attribs, 'disable_stock');

		// Category must have been saved already otherwise this will break
		list($hStock, $dStock, $doStock) = $this->helper->product->getStockHandling($product_id, $seller_uid);

		if ($hStock || (!is_null($disableStock) && $disableStock == 0))
		{
			// Its ok, we have the value from input to be saved
		}
		elseif ($table->get('id'))
		{
			// If super stock management, do not change existing stock
			unset($attribs['stock'], $attribs['over_stock']);
		}
		else
		{
			$attribs['stock']      = $dStock;
			$attribs['over_stock'] = $doStock;
		}

		unset($attribs['id']);

		// We need to modify array in loop
		$values = $attribs;

		foreach ($values as $key => $value)
		{
			if (property_exists($table, $key))
			{
				$table->set($key, is_scalar($value) ? $value : json_encode($value));

				// Remove common attributes from main array
				unset($attribs[$key]);
			}
		}

		$table->set('product_id', $product_id);
		$table->set('seller_uid', $seller_uid);

		$table->check();
		$table->store();

		if (!($psx_id = $table->get('id')))
		{
			throw new Exception($table->getError());
		}

		// Now save type specific seller attributes
		switch ($type)
		{
			case 'physical':
				$table = $this->getTable('PhysicalSeller');
				$table->load(array('psx_id' => $psx_id));

				$config = ConfigHelper::getInstance('com_sellacious');

				$allow_return   = $config->get('purchase_return', 0);
				$allow_exchange = $config->get('purchase_exchange', 0);

				if ($allow_return != 2)
				{
					$attribs['return_days'] = 0;
					$attribs['return_tnc']  = '';
				}

				if ($allow_exchange != 2)
				{
					$attribs['exchange_days'] = 0;
					$attribs['exchange_tnc']  = '';
				}

				// Set listing type as item condition if not set (assuming the listing type has no children)
				// Done for future purpose where we might remove listing_type field and keep item_condition only
				if (isset($attribs['listing_type']) && !isset($attribs['item_condition']))
				{
					$attribs['item_condition'] = $attribs['listing_type'];
				}

				$table->bind($attribs);
				$table->set('psx_id', $psx_id);
				$table->check();
				$table->store();
				break;

			case 'package':
				$table = $this->getTable('PackageSeller');
				$table->load(array('psx_id' => $psx_id));

				// Set listing type as item condition if not set (assuming the listing type has no children)
				// Done for future purpose where we might remove listing_type field and keep item_condition only
				if (isset($attribs['listing_type']) && !isset($attribs['item_condition']))
				{
					$attribs['item_condition'] = $attribs['listing_type'];
				}

				$table->bind($attribs);
				$table->set('psx_id', $psx_id);
				$table->check();
				$table->store();
				break;

			case 'electronic':
				if (count($attribs))
				{
					$table = $this->getTable('EProductSeller');
					$table->load(array('psx_id' => $psx_id));

					$table->bind($attribs);
					$table->set('psx_id', $psx_id);
					$table->check();
					$table->store();
				}
				break;
		}

		return $psx_id;
	}

	/**
	 * Save the media information (actual media has already been uploaded and assigned)
	 *
	 * @param   array  $eproducts
	 *
	 * @return  boolean
	 *
	 * @since   1.4.0
	 */
	protected function saveEProductMedia(array $eproducts)
	{
		foreach ($eproducts as $eproduct)
		{
			// Product Id is already bound to each of these as the rows are created beforehand.
			// Maybe we should unset those to prevent changes?
			$table = $this->getTable('EProductMedia');

			$eproduct['is_latest'] = isset($eproduct['is_latest']) ? $eproduct['is_latest'] : 0;
			$eproduct['state']     = isset($eproduct['state']) ? $eproduct['state'] : 0;
			$eproduct['hotlink']   = isset($eproduct['hotlink']) ? $eproduct['hotlink'] : 0;

			$table->load($eproduct['id']);
			$table->bind($eproduct);
			$table->check();
			$table->store();

			// Mark related media as protected to prevent direct downloads
			$this->helper->media->protect('eproduct_media', $eproduct['id']);
		}

		return true;
	}

	/**
	 * Get the applicable stock handling for this product
	 *
	 * @param   int  $productId
	 * @param   int  $sellerUid
	 *
	 * @return  array  An ordered array [bool $allow, int $stock, int $overStock]
	 *
	 * @since   1.5.2
	 */
	public function getStockHandling($productId = null, $sellerUid = null)
	{
		static $cache = array();

		$keyP = sprintf('%d:%d', $productId, 0);
		$keyS = sprintf('%d:%d', $productId, $sellerUid);

		if (!isset($cache[$keyP]))
		{
			$allow     = null;
			$stock     = null;
			$overStock = null;
			$config    = ConfigHelper::getInstance('com_sellacious');
			$handling  = $config->get('stock_management', 'product');

			if ($handling == 'global')
			{
				// No change
			}
			elseif ($handling == 'category')
			{
				try
				{
					$categories = $this->getCategories($productId);

					list($allow, $stock, $overStock) = $this->helper->category->getStockHandling($categories);
				}
				catch (Exception $e)
				{
				}
			}
			else
			{
				$allow = $handling == 'product' ? true : false;
			}

			if ($allow === null)
			{
				$allow     = false;
				$stock     = $config->get('stock_default', 1);
				$overStock = $config->get('stock_over_default', 0);
			}
			elseif ($allow === true)
			{
				$stock     = $stock ?: $config->get('stock_default', 10);
				$overStock = $overStock ?: $config->get('stock_over_default', 0);
			}

			$cache[$keyP] = array($allow, $stock, $overStock);
		}

		if (!$sellerUid)
		{
			return $cache[$keyP];
		}

		// If allowed in product level, we need to check the seller's setting
		if (!isset($cache[$keyS]))
		{
			list($allow, $stock, $overStock) = $cache[$keyP];

			if ($allow === true)
			{
				$filters = array(
					'list.select' => 'a.disable_stock',
					'list.from'   => '#__sellacious_product_sellers',
					'product_id'  => $productId,
					'seller_uid'  => $sellerUid,
				);
				$disable = $this->loadResult($filters);

				if ($disable)
				{
					// Random high stock to allow Backward compatibility to other extensions and functions.
					$allow     = false;
					$stock     = 9936854;
					$overStock = 0;
				}
			}

			$cache[$keyS] = array($allow, $stock, $overStock);
		}

		return $cache[$keyS];
	}

	/**
	 * Get the applicable Question form
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 * @param   int  $user_id
	 *
	 * @return  JForm
	 *
	 * @since   1.6.0
	 */
	public function getQuestionForm($product_id, $variant_id, $seller_uid, $user_id = null)
	{
		$user   = JFactory::getUser($user_id);
		$config = ConfigHelper::getInstance('com_sellacious');

		// Guest questions
		if ($user->guest && !$config->get('allow_guest_questions'))
		{
			return null;
		}

		// Get the form
		$form = JForm::getInstance('com_sellacious.question', 'question', array('control' => 'jform'));

		// Author info
		if (!$user->guest)
		{
			$form->removeField('questioner_name');
			$form->removeField('questioner_email');

			if ($config->get('hide_questions_captcha_registered'))
			{
				$form->removeField('captcha');
			}
		}
		else
		{
			// Captcha guest
			if ($config->get('hide_questions_captcha_guest'))
			{
				$form->removeField('captcha');
			}
		}

		SecurityForm::processCaptchaField($form, 'question', 'question_captcha');

		$data          = array();
		$data['p_id']  = $product_id;
		$data['v_id']  = $variant_id;
		$data['s_uid'] = $seller_uid;

		$form->bind($data);

		return $form;
	}

	/**
	 * Get the List of questions replied by respective seller
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.6.0
	 */
	public function getQuestions($product_id, $variant_id, $seller_uid)
	{
		$query = $this->db->getQuery(true);
		$query->select('q.*')
			->from('#__sellacious_product_questions AS q')
			->where('q.product_id = ' . (int) $product_id)
			->where('q.variant_id = ' . (int) $variant_id)
			->where('q.seller_uid = ' . (int) $seller_uid)
			->where('q.state = 1')
			->where('q.answer  <> ' . $this->db->quote(''))
			->where('q.replied_by > 0')
			->order('q.created DESC');

		try
		{
			$questions = $this->db->setQuery($query)->loadObjectList();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::ALERT);

			return array();
		}

		foreach ($questions as $question)
		{
			if ($question->replied_by > 0)
			{
				$query = $this->db->getQuery(true);
				$query->select('a.*, u.name, u.username, u.email')
					->from($this->db->quoteName('#__sellacious_sellers') . ' AS a')
					->join('LEFT', '#__users AS u ON a.user_id = u.id');

				$query->where($this->db->quoteName('a.user_id') . ' = ' . (int) $question->replied_by);

				$this->db->setQuery($query);

				$seller           = $this->db->loadObject();
				$question->seller = $seller;
			}
		}

		return $questions;
	}

	/**
	 * Get questions unanswered by a particular seller
	 *
	 * @param   int  $product_id
	 * @param   int  $variant_id
	 * @param   int  $seller_uid
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.6.0
	 */
	public function getUnansweredQuestions($sellerId)
	{
		$query = $this->db->getQuery(true);

		$query->select('*')
			->from('#__sellacious_product_questions')
			->where('seller_uid = ' . $sellerId)
			->where('state = 0');

		try
		{
			$questions = $this->db->setQuery($query)->loadObjectList();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::ALERT);

			return array();
		}

		return $questions;
	}

	/**
	 * Get the product languages
	 *
	 * @param   string  $code  Language Code
	 *
	 * @return  array
	 *
	 * @since   1.6.0
	 */
	public function getLanguage($code = '')
	{
		$contentLang = JLanguageHelper::getContentLanguages();
		$languages   = array();

		foreach ($contentLang as $item)
		{
			if (empty($code))
			{
				$languages[$item->lang_code] = $item->title;
			}
			elseif ($code == $item->lang_code)
			{
				$languages[$item->lang_code] = '<img src="' . JUri::root() . 'media/mod_languages/images/'. $item->image . '.gif" alt="'. $item->image . '"> ' . $item->title;
			}
		}

		if ($code && !isset($contentLang[$code]))
		{
			// If language with code doesn't exist
			$languages[$code] = JText::_('COM_SELLACIOUS_OPTION_PRODUCT_LISTING_SELECT_LANGUAGE_ALL');
		}

		return $languages;
	}

	/**
	 * Get the associations.
	 *
	 * @param   string   $extension   The name of the component.
	 * @param   string   $tableName   The name of the table.
	 * @param   string   $context     The context
	 * @param   integer  $id          The primary key value.
	 * @param   string   $pk          The name of the primary key in the given $table.
	 * @param   string   $aliasField  If the table has an alias field set it here. Null to not use it
	 * @param   bool     $includeAll  Whether to Include all(*)
	 *
	 * @return  array  The associated items
	 *
	 * @throws  Exception
	 *
	 * @since   3.1
	 */
	public function getAssociations($extension, $tableName, $context, $id, $pk = 'id', $aliasField = 'alias', $includeAll = false)
	{
		$multiLanguageAssociations = array();

		// MultiLanguage association array key. If the key is already in the array we don't need to run the query again, just return it.
		$queryKey = implode('|', func_get_args());

		if (!isset($multiLanguageAssociations[$queryKey]))
		{
			$multiLanguageAssociations[$queryKey] = array();

			$db = JFactory::getDbo();
			$query = $db->getQuery(true)
				->select($db->quoteName('c2.language'))
				->from($db->quoteName($tableName, 'c'))
				->join('INNER', $db->quoteName('#__sellacious_associations', 'a') . ' ON a.id = c.' . $db->quoteName($pk) . ' AND a.context=' . $db->quote($context))
				->join('INNER', $db->quoteName('#__sellacious_associations', 'a2') . ' ON a.assoc_key = a2.assoc_key')
				->join('INNER', $db->quoteName($tableName, 'c2') . ' ON a2.id = c2.' . $db->quoteName($pk));

			// Use alias field ?
			if (!empty($aliasField))
			{
				$query->select(
					$query->concatenate(
						array(
							$db->quoteName('c2.' . $pk),
							$db->quoteName('c2.' . $aliasField),
						),
						':'
					) . ' AS ' . $db->quoteName($pk)
				);
			}
			else
			{
				$query->select($db->quoteName('c2.' . $pk));
			}

			$query->where('c.' . $pk . ' = ' . (int) $id);

			if(!$includeAll)
			{
				$query->where('c2.language != ' . $db->quote('*'));
			}

			$db->setQuery($query);

			try
			{
				$items = $db->loadObjectList('language');
			}
			catch (RuntimeException $e)
			{
				throw new Exception($e->getMessage(), 500, $e);
			}

			if ($items)
			{
				foreach ($items as $tag => $item)
				{
					$multiLanguageAssociations[$queryKey][$tag] = $item;
				}
			}
		}

		return $multiLanguageAssociations[$queryKey];
	}

	/**
	 * Save the product associations
	 *
	 * @param   int     $id       Product Id
	 * @param   int     $assocId  Associating Product Id
	 * @param   string  $context  Context to identify the association
	 * @param   string  $lang     Language Code
	 *
	 * @return  boolean
	 *
	 * @since   1.6.0
	 */
	public function saveAssociation($id, $assocId, $context, $lang)
	{
		$db = $this->db;

		$query = $db->getQuery(true)
			->select('id, assoc_key')
			->from('#__sellacious_associations')
			->where('id = ' . $id . ' AND context = ' . $db->q($context));
		$db->setQuery($query);
		$assoc = $db->loadObject();

		if (empty($assoc))
		{
			$data = array();
			$associations = array();

			$product = $this->loadObject(array('id' => $id));

			$associations[$product->language] = $id;
			$associations[$lang] = $assocId;
			$key   = md5(json_encode($associations));

			$data['id'] = $id;
			$data['context'] = $db->quote($context);
			$data['assoc_key'] = $db->quote($key);

			$query = $db->getQuery(true)
				->insert(('#__sellacious_associations'))
				->values(implode(',', $data));

			$db->setQuery($query);
			$db->execute();
		}
		else
		{
			$key = $assoc->assoc_key;
		}

		$query = $db->getQuery(true)
			->select('id')
			->from('#__sellacious_associations')
			->where('id = ' . $assocId . ' AND context = ' . $db->q($context));
		$db->setQuery($query);
		$assoc2 = $db->loadObject();

		if (empty($assoc2))
		{
			$data = array();
			$data['id'] = $assocId;
			$data['context'] = $db->quote($context);
			$data['assoc_key'] = $db->quote($key);

			$query = $db->getQuery(true)
				->insert('#__sellacious_associations');

			$query->values(implode(',', $data));

			$db->setQuery($query);
			$db->execute();
		}

		return true;
	}

	/**
	 * Retrieve a list of all products belonging to the rule
	 *
	 * @param   int     $ruleId   Shop Rule id
	 * @param   string  $context  The rule context
	 * @param   int     $classId  Class Id
	 * @param   string  $key      Column name to fetch from products
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.1
	 */
	public function getRuleProducts($ruleId, $context = 'shoprule', $classId = 0, $key = '')
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		if (!empty($key))
		{
			$query->select('c.' . $key);
		}
		else
		{
			$query->select('c.product_id, c.assignment');
		}

		$query->from($db->qn('#__sellacious_rule_products', 'c'));
		$query->where('c.rule_id = ' . $db->q($ruleId));

		if (!empty($context))
		{
			$query->where('c.context = ' . $this->db->q($context));
		}

		$query->where('c.class_id = ' . (int) $classId);

		$db->setQuery($query);

		if (!empty($key))
		{
			$products = $db->loadColumn();
		}
		else
		{
			$products = $db->loadObjectList();
		}

		return (array) $products;
	}

	/**
	 * Assign selected products to given rules, un-assign from others
	 *
	 * @param   int           $ruleId      Rule Id
	 * @param   string        $context     Rule context
	 * @param   string|array  $products    Target products, other associations will be removed
	 * @param   int           $classId     Class Id
	 * @param   string|int    $assignment  Assignment
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.1
	 */
	public function setRuleProducts($ruleId, $context = 'shoprule', $products = array(), $classId = 0, $assignment = 1)
	{
		if (empty($products) && !in_array($assignment, array(1, -1)))
		{
			return;
		}

		$current  = $this->getRuleProducts($ruleId, $context, $classId, 'product_id');
		$products = (array) $products;

		$remove = array_diff($current, $products);
		$addNew = array_diff($products, $current);

		$this->delRuleProducts($ruleId, $remove, $classId, $context);

		if (in_array($assignment, array(1, -1)))
		{
			$this->addRuleProducts($ruleId, $addNew, $classId, $context, $assignment);
		}
		else
		{
			$query = $this->db->getQuery(true);

			$query->insert('#__sellacious_rule_products')
				->columns(array('context', 'rule_id', 'class_id', 'product_id', 'assignment'));
			$query->values($this->db->q($context) . ', ' . $this->db->q($ruleId) . ', ' . $this->db->q($classId) . ', ' . $this->db->q('') . ', ' . $this->db->q($assignment));

			$this->db->setQuery($query)->execute();
		}
	}

	/**
	 * Method to add products to a rule, in addition to any existing products
	 *
	 * @param   int           $shopRuleId  Rule id in concern
	 * @param   string|array  $products    Product id/code or array of it to be removed
	 * @param   int           $classId     Class Id
	 * @param   string        $context     Rule context
	 * @param   string|int    $assignment  Assignment
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.1
	 */
	public function addRuleProducts($shopRuleId, $products, $classId, $context = 'shoprule', $assignment = 1)
	{
		$products = (array) $products;

		if (count($products) == 0)
		{
			return;
		}

		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->insert('#__sellacious_rule_products')
			->columns(array('context', 'rule_id', 'class_id', 'product_id', 'assignment'));

		foreach ($products as $product)
		{
			$filters = array(
				'list.from'  => '#__sellacious_rule_products',
				'context'    => $context,
				'rule_id'    => $shopRuleId,
				'class_id'   => $classId,
				'product_id' => $product,
			);

			if ($this->count($filters))
			{
				return;
			}

			$query->values(implode(', ', $this->db->q([$context, $shopRuleId, $classId, $product, $assignment])));
		}

		$db->setQuery($query)->execute();
	}

	/**
	 * Method to remove products from a rule
	 *
	 * @param   int     $ruleId    Rule id in concern
	 * @param   array   $products  Products to remove
	 * @param   int     $classId   Class Id
	 * @param   string  $context   Rule context
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.1
	 */
	public function delRuleProducts($ruleId, $products, $classId, $context = 'shoprule')
	{
		$products = (array) $products;

		if (count($products) == 0)
		{
			return;
		}

		$query = $this->db->getQuery(true);

		$query->delete('#__sellacious_rule_products')
			->where($this->db->qn('product_id') . ' IN (' . implode(',', $this->db->q($products)) . ')');

		$query->where('context = ' . $this->db->q($context));

		if ($classId > 0)
		{
			$query->where('class_id = ' . (int) $classId);
		}

		if ($ruleId > 0)
		{
			$query->where('rule_id = ' . (int) $ruleId);
		}
		else
		{
			$query->where('rule_id = 0');
		}

		$this->db->setQuery($query)->execute();
	}

	/**
	 * Method to check if a user is allowed to create a product
	 *
	 * @param   int     $productId  Id of the product
	 * @param   string  $check      Option to check either all or own permissions or both
	 * @param   int     $userId     Id of the user for which permissions have to be checked
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 *
	 * @deprecated  Do not use
	 */
	public function canCreate($productId = null, $check = null, $userId = null)
	{
		// For creating product, basic info permission is enough to allow it
		$canDo = AccessHelper::getAllowed('com_sellacious', $userId);

		if ($check == 'all')
		{
			return $canDo->get('product.create');
		}
		elseif ($check == 'own')
		{
			return $canDo->get('product.create.own');
		}
		else
		{
			return $canDo->some(array('product.create', 'product.create.own'));
		}
	}

	/**
	 * Method to check if a user is allowed to edit a product in different sections
	 *
	 * @param   int     $productId  Id of the product
	 * @param   string  $check      Option to check either all or own permissions or both
	 * @param   int     $userId     Id of the user for which permissions have to be checked
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 *
	 * @deprecated  Do not use
	 */
	public function canEdit($productId = null, $check = null, $userId = null)
	{
		if ($check == 'all')
		{
			$actions = array(
				'product.edit',
				'product.edit.related',
				'product.edit.seo',
				'listing.edit',
			);
		}
		elseif ($check == 'own')
		{
			$actions = array(
				'product.edit.own',
				'product.edit.related.own',
				'product.edit.seo.own',
				'listing.edit.own',
				'listing.edit.product.own',
			);
		}
		else
		{
			$actions = array(
				'product.edit',
				'product.edit.related',
				'product.edit.seo',

				'product.edit.own',
				'product.edit.related.own',
				'product.edit.seo.own',

				'listing.edit',
				'listing.edit.own',
				'listing.edit.product.own',
			);
		}

		$canDo = AccessHelper::getAllowed('com_sellacious', $userId);

		return $canDo->some($actions);
	}

	/**
	 * Method to get custom title for product quantity labels
	 *
	 * @param   int     $productId      Id of the product
	 * @param   int[]   $categoryIds    The category ids
	 * @param   mixed   $productParams  Product Parameters
	 * @param   string  $default        Default Title for Quantity label
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getQuantityTitle($productId, $categoryIds = array(), $productParams = null, $default = '')
	{
		static $quantityTitles = array();

		if (!isset($quantityTitles[$productId]))
		{
			if (!$categoryIds)
			{
				$categoryIds = $this->getCategories($productId);
			}

			// If there are multiple categories in product, global setting will be used
			$categoryId = count($categoryIds) == 1 ? $categoryIds[0] : 0;

			if (!$productParams)
			{
				$product       = $this->getItem($productId);
				$productParams = new Registry($product->params);
			}
			elseif (!$productParams instanceof Registry)
			{
				$productParams = new Registry($productParams);
			}

			// Global setting
			$config = ConfigHelper::getInstance('com_sellacious');

			$quantityTitle = $config->get('product_qty_title', 'default');
			$quantityTitle = $quantityTitle == 'Other' ? $config->get('product_qty_title_other', 'Qty') : ($quantityTitle == 'default' ? $default : $quantityTitle);

			// Product override
			$productOverride = $config->get('product_qty_product_override', 1);
			$productOverride = $categoryId ? $this->helper->category->getCategoryParam($categoryId, 'product_qty_product_override', $productOverride, true) : $productOverride;

			if ($productOverride)
			{
				$quantityTitle = $productParams->get('product_qty_title', $default);
				$quantityTitle = $quantityTitle == 'Other' ? $productParams->get('product_qty_title_other', 'Qty') : ($quantityTitle == 'default' ? $default : $quantityTitle);

				$quantityTitles[$productId] = $quantityTitle;

				return $quantityTitles[$productId];
			}

			// Category override
			$catOverride = $config->get('product_qty_category_override', 1);

			if ($catOverride && $categoryId)
			{
				$catQtyTitle = $this->helper->category->getCategoryParam($categoryId, 'product_qty_title', $default, true);

				if ($catQtyTitle == 'global')
				{
					$quantityTitles[$productId] = $quantityTitle;

					return $quantityTitles[$productId];
				}

				$quantityTitle = $catQtyTitle == 'Other' ? $this->helper->category->getCategoryParam($categoryId, 'product_qty_title_other', 'Qty', true) : ($catQtyTitle == 'default' ? $default : $catQtyTitle);
			}

			$quantityTitles[$productId] = $quantityTitle;
		}

		return $quantityTitles[$productId];
	}

	/**
	 * Method to check whether SKU for the product listing is unique or not
	 *
	 * @param   int  $productId  Id of the product which will excluded to check the sku in other products
	 * @param   int  $sellerUid  Seller user id
	 * @param   int  $sellerSku  Seller SKU
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isSkuUnique($productId, $sellerUid, $sellerSku)
	{
		$filters = array(
			'list.from'  => '#__sellacious_product_sellers',
			'list.where' => array(
				'a.product_id != ' . (int) $productId,
				'a.seller_uid = ' . (int) $sellerUid,
				'a.seller_sku = ' . $this->db->q($sellerSku),
			)
		);
		$listing = $this->helper->product->loadObject($filters);

		return !$listing;
	}

	/**
	 * Method to generate unique alphanumerical serial number for product
	 *
	 * @param   int  $productId  Id of the product for which unique serial is generated
	 * @param   int  $length     Length of the serial number
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function generateUniqueSerial($productId = 0, $length = 15)
	{
		// If Product Id provided, then get consistent serial otherwise random
		$id     = $productId > 0 ? $productId : uniqid(rand(), true);
		$serial = strtoupper(substr(md5($id), 0, $length));

		// Keep generating until we find a unique serial
		if (!$this->isSerialUnique($serial, $productId))
		{
			return $this->generateUniqueSerial($productId, $length);
		}

		return $serial;
	}

	/**
	 * Method to check if product serial number is unique
	 *
	 * @param   string  $serial             The serial number to check
	 * @param   int     $excludeProductId   Product Id to exclude while checking
	 *
	 * @return  boolean
	 *
	 * @since    2.4.0
	 */
	public function isSerialUnique($serial, $excludeProductId = 0)
	{
		if (empty($serial))
		{
			return true;
		}

		$filters = array(
			'list.select'     => 'a.id',
			'marketplace_sku' => $serial
		);

		if ($excludeProductId)
		{
			$filters['list.where'] = array('a.id != ' . (int) $excludeProductId);
		}

		return !$this->loadResult($filters);
	}

	/**
	 * Method to get types of unique fields for product
	 *
	 * @return  array  Array of field name and title
	 *
	 * @since   2.4.0
	 */
	public function getUniqueFieldTypes()
	{
		$types = array(
			'basic.local_sku'        => JText::_('COM_SELLACIOUS_CONFIG_PRODUCT_UNIQUE_FIELDS_OPTION_LOCAL_SKU'),
			'basic.manufacturer_sku' => JText::_('COM_SELLACIOUS_CONFIG_PRODUCT_UNIQUE_FIELDS_OPTION_MANUFACTURER_SKU'),
		);

		$barcodeTypes = $this->getBarcodeTypes(false);

		foreach ($barcodeTypes as $barcodeType => $scopes)
		{
			if (in_array('product', $scopes))
			{
				$types['basic.barcodes.' . $barcodeType] = JText::_('COM_SELLACIOUS_CONFIG_PRODUCT_UNIQUE_FIELDS_OPTION_PRODUCT_BARCODES_' . strtoupper($barcodeType));
			}

			if (in_array('seller', $scopes))
			{
				$types['seller.barcodes.' . $barcodeType] = JText::_('COM_SELLACIOUS_CONFIG_PRODUCT_UNIQUE_FIELDS_OPTION_SELLER_BARCODES_' . strtoupper($barcodeType));
			}
		}

		return $types;
	}

	/**
	 * Method to get allowed unique fields
	 *
	 * @param   bool  $columnNames  Whether to get unique fields only or unique field column names used in product cache
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getAllowedUniqueFields($columnNames = false)
	{
		static $cache = null;
		$key = md5(serialize(func_get_args()));

		if (isset($cache[$key]))
		{
			return $cache[$key];
		}

		$config       = ConfigHelper::getInstance('com_sellacious');
		$uniqueFields = (array) $config->get('product_unique_fields', array());

		if ($columnNames)
		{
			$columns = array();

			foreach ($uniqueFields as $uniqueField)
			{
				$parts = explode('.', $uniqueField);

				if (isset($parts[1]) && $parts[1] == 'barcodes')
				{
					$prefix          = $parts[0] == 'seller' ? $parts[0] : 'product';
					$field           = $prefix . '_' . $parts[2];
					$columns[$field] = 'x_unique_' . $field;
				}
				elseif ($parts[0] == 'basic')
				{
					$columns[$parts[1]] = 'x_unique_' . $parts[1];
				}
			}

			return $cache[$key] = $columns;
		}

		return $cache[$key] = $uniqueFields;
	}

	/**
	 * Method to get defined barcode types
	 *
	 * @param   bool   $typesOnly  Whether to return types only, without scope info
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getBarcodeTypes($typesOnly = true)
	{
		// Array of barcode types and their scopes
		$types = array(
			'barcode' => array('product', 'seller'),
			'ean13'   => array('product'),
			'ean8'    => array('product'),
			'jan13'   => array('product'),
			'isbn'    => array('product'),
			'issn'    => array('product'),
			'upca'    => array('product'),
			'upce'    => array('product'),
			'itf14'   => array('product')
		);

		return $typesOnly ? array_keys($types) : $types;
	}

	/**
	 * Method to get allowed barcode types
	 *
	 * @param   int[]   $categoryIds    Array of product category ids
	 * @param   bool    $includeParent  Whether to inherit from parent category
	 * @param   string  $scope          Whether to include only product or seller barcodes
	 *
	 * @return  string[]
	 *
	 * @deprecated  Use {@see  BarcodeHelper} methods directly
	 *
	 * @since   2.4.0
	 */
	public function getAllowedBarcodeTypes($categoryIds = array(), $includeParent = false, $scope = null)
	{
		if ($categoryIds)
		{
			$fields = BarcodeHelper::getUsedFields($scope, $categoryIds, $includeParent);
		}
		else
		{
			$fields = BarcodeHelper::getGlobalFields($scope);
		}

		return array_keys($fields);
	}

	/**
	 * Method to get product barcodes
	 *
	 * @param   int  $productId
	 * @param   int  $variantId
	 * @param   int  $sellerUid
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getBarcodes($productId = 0, $variantId = 0, $sellerUid = 0)
	{
		if (!$productId && !$variantId && !$sellerUid)
		{
			return array();
		}

		$table = SellaciousTable::getInstance('PvsBarcodes');
		$query = $this->db->getQuery(true);
		$types = $this->getBarcodeTypes();

		$query->select($types)
			->from($table->getTableName())
			->where('product_id = ' . (int) $productId)
			->where('variant_id = ' . (int) $variantId)
			->where('seller_uid = ' . (int) $sellerUid);

		$this->db->setQuery($query);

		$barcodes = $this->db->loadAssoc();
		$barcodes = !empty($barcodes) ? array_filter($barcodes) : $barcodes;

		return $barcodes;
	}

	/**
	 * Method to search for barcode which already exists
	 *
	 * @param   string  $fieldName   Name of the barcode field to search for
	 * @param   mixed   $fieldValue  Value of the barcode field
	 * @param   int     $productId   Id of the product
	 * @param   int     $variantId   Id of the variant
	 * @param   int     $sellerUid   User Id of the seller
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function searchBarcode($fieldName, $fieldValue, $productId = 0, $variantId = 0, $sellerUid = 0)
	{
		$table  = SellaciousTable::getInstance('PvsBarcodes');

		$query = $this->db->getQuery(true);
		$query->select('a.*')
			->from($this->db->qn($table->getTableName(), 'a'))
			->where('a.'  . $fieldName . ' = ' . $this->db->q($fieldValue));

		if ($productId > 0 && !$variantId)
		{
			if (!$sellerUid)
			{
				$where = '((a.product_id != ' . (int) $productId . ' AND a.variant_id = 0)';
				$where .= ' OR (a.variant_id > 0 AND a.product_id = 0)) AND a.seller_uid = 0';
			}
			else
			{
				$where = 'a.product_id != ' . (int) $productId . ' AND a.seller_uid = ' . (int) $sellerUid;
			}

			$query->where($where);
		}
		elseif (!$productId && $variantId > 0)
		{
			if (!$sellerUid)
			{
				$where = '((a.variant_id != ' . (int) $variantId . ' AND a.product_id = 0)';
				$where .= ' OR (a.product_id > 0 AND a.variant_id = 0)) AND a.seller_uid = 0';
			}
			else
			{
				$where = 'a.variant_id != ' . (int) $variantId . ' AND a.seller_uid = ' . (int) $sellerUid;
			}

			$query->where($where);
		}

		$this->db->setQuery($query);

		return $this->db->loadObject();
	}

	/**
	 * Method to save product barcodes
	 *
	 * @param   string[]  $barcodes     Array of barcodes
	 * @param   int       $productId    Product id
	 * @param   int       $variantId    Variant id
	 * @param   int       $sellerUid    Seller user id
	 * @param   bool      $checkUnique  Whether to check for uniqueness before saving
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveBarcodes($barcodes, $productId = 0, $variantId = 0, $sellerUid = 0, $checkUnique = false)
	{
		if (!$productId && !$variantId && !$sellerUid)
		{
			return false;
		}

		// Check for uniqueness
		if ($checkUnique)
		{
			$config       = ConfigHelper::getInstance('com_sellacious');
			$uniqueFields = $config->getArray('product_unique_fields');

			foreach ($barcodes as $fieldName => $fieldValue)
			{
				$context = ($productId > 0 ? 'basic.' : ($sellerUid > 0 ? 'seller' : '')) . 'barcodes.' . $fieldName;

				// Whether the barcode field is configured to be unique
				if (!in_array($context, $uniqueFields))
				{
					continue;
				}

				if ($record = $this->searchBarcode($fieldName, $fieldValue, $productId, $variantId, $sellerUid))
				{
					unset($barcodes[$fieldName]);
				}
			}
		}

		$table = SellaciousTable::getInstance('PvsBarcodes');
		$data  = array(
			'product_id' => $productId,
			'variant_id' => $variantId,
			'seller_uid' => $sellerUid,
		);

		$table->load($data);

		$data = array_merge($data, $barcodes);

		$table->bind($data);
		$table->check();
		$table->store();

		return true;
	}

	/**
	 * Get the owner user id for the given product
	 *
	 * @param   int  $productId
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	public function getOwner($productId)
	{
		$query = $this->db->getQuery(true);

		$query->select('owned_by')->from('#__sellacious_products')->where('id = ' . (int) $productId);

		return $this->db->setQuery($query)->loadResult();
	}

	/**
	 * Check if the given user is has valid owner/managed-by privilege to a product
	 *
	 * @param   int  $userId     The user id to check against
	 * @param   int  $productId  The product id to check for, this will be optional if owner id and mfr id is explicitly given
	 * @param   int  $ownedBy    The product owner id, if not given - it will be read from db using product id above
	 * @param   int  $mfrId      The product mfr id, if not given - it will be read from db using product id above
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isOwner($userId, $productId = null, $ownedBy = null, $mfrId = null)
	{
		// Matched owner uid, ok
		if ($ownedBy && $userId == $ownedBy)
		{
			return true;
		}

		$config = ConfigHelper::getInstance('com_sellacious');
		$mam    = $config->getBool('manufacturer_allow_manage');

		// Matched mfr id and is acceptable, ok
		if ($mam && $mfrId && $userId == $mfrId)
		{
			return true;
		}

		// See if we need to fetch values to match
		if ($productId && (!isset($ownedBy) || (!isset($mfrId) && $mam)))
		{
			$query = $this->db->getQuery(true);

			$query->select('manufacturer_id, owned_by')->from('#__sellacious_products')->where('id = ' . (int) $productId);

			$obj = $this->db->setQuery($query)->loadObject();

			if ($obj)
			{
				// Match pending and now matched owner uid, ok
				if (!isset($ownedBy) && $obj->owned_by && $userId == $obj->owned_by)
				{
					return true;
				}

				// Match pending and now matched mfr id and is acceptable, ok
				if (!isset($mfrId) && $mam && $obj->manufacturer_id && $userId == $obj->manufacturer_id)
				{
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Filter Search result according to search config (Search Results Will Show)
	 *
	 * @param   array  $items  Products from search which needs to be filtered according to config
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getFilteredSearchResults($items)
	{
		$config       = ConfigHelper::getInstance('com_sellacious');
		$searchFilter = $config->get('search_keyword_result', 'both');

		if ($searchFilter === 'product_only')
		{
			$items = $this->getMainProducts($items);
		}
		elseif ($searchFilter === 'variant_only')
		{
			$items = $this->getMatchingVariants($items);
		}
		elseif ($searchFilter === 'both')
		{
			$items = $this->getProductsAndVariants($items);
		}
		elseif ($searchFilter === 'best_match')
		{
			$items = $this->getBestMatches($items);
		}

		return $items;
	}

	/**
	 * Get only matching products
	 *
	 * @param   array  $items  Products
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getMainProducts($items)
	{
		$loader     = new ProductsCacheReader;
		$variantIds = ArrayHelper::getColumn(
			array_filter($items,
				function ($item)
				{
					return $item->variant_id > 0;
				}
			),
			'variant_id'
		);

		if (count($variantIds) === 0)
		{
			return $items;
		}

		$productIds = ArrayHelper::getColumn($items, 'product_id');

		$loader->addFilter(new FilterElement('in', 'product_id', array_unique($productIds)));
		$loader->addFilter(new FilterElement('=', 'variant_id', 0));

		return $loader->getItems();
	}

	/**
	 * Get only matching variants
	 *
	 * @param   array  $items  Products
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getMatchingVariants($items)
	{
		$loader         = new ProductsCacheReader;
		$mainProductIds = ArrayHelper::getColumn(
			array_filter($items,
				function ($item)
				{
					return $item->variant_id == 0;
				}
			),
			'product_id'
		);

		if (count($mainProductIds) === 0)
		{
			return $items;
		}

		$loader->addFilter(new FilterElement('in', 'product_id', array_unique($mainProductIds)));
		$loader->addFilter(new FilterElement('>', 'variant_id', 0));

		$variants       = $loader->getItems();
		$searchVariants = array_filter($items,
			function ($item) use ($mainProductIds)
			{
				return !in_array($item->product_id, $mainProductIds);
			}
		);

		return array_merge($searchVariants, $variants);
	}

	/**
	 * Get matching products and variants
	 *
	 * @param   array  $items  Products
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getProductsAndVariants($items)
	{
		$loader         = new ProductsCacheReader;
		$mainProductIds = ArrayHelper::getColumn(
			array_filter($items,
				function ($item)
				{
					return $item->variant_id == 0;
				}
			),
			'product_id'
		);
		$productIds     = array_unique(ArrayHelper::getColumn($items, 'product_id'));

		// If no variants in result, fetch all variants and merge into search result
		if (count($mainProductIds) === count($items))
		{
			$loader->addFilter(new FilterElement('in', 'product_id', array_unique($mainProductIds)));
			$loader->addFilter(new FilterElement('>', 'variant_id', 0));

			$variants = $loader->getItems();

			return array_merge($items, $variants);
		}
		elseif (count($mainProductIds) === 0)
		{
			// If no main product in result, Fetch all main products and merge into search result
			$loader->addFilter(new FilterElement('in', 'product_id', $productIds));
			$loader->addFilter(new FilterElement('=', 'variant_id', 0));

			$products = $loader->getItems();

			return array_merge($items, $products);
		}

		return $items;
	}

	/**
	 * Get best matching products/variants
	 *
	 * @param   array  $items  Products
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getBestMatches($items)
	{
		$loader            = new ProductsCacheReader;
		$productIds        = array_unique(ArrayHelper::getColumn($items, 'product_id'));
		$preferredProducts = array_filter($items,
			function ($item)
			{
				return $item->is_preferred;
			}
		);

		if (count($preferredProducts) !== count($items))
		{
			$loader->addFilter(new FilterElement('in', 'product_id', $productIds));
			$loader->addFilter(new FilterElement('=', 'is_preferred', 1));

			return $loader->getItems();
		}

		return $items;
	}

	/**
	 * Get random price based on category settings when amount is zero for given product
	 *
	 * @param  int       $amount   The amount for which to compare against for whether to generate random
	 * @param  stdClass  $product  The product item
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.7
	 */
	public function generateRandomPriceIfZero($amount, $product)
	{
		$helper         = SellaciousHelper::getInstance();
		$decimal_places = $helper->currency->current('decimal_places');

		if (round($amount, $decimal_places) >= pow(10, -$decimal_places))
		{
			return $amount;
		}

		$categories = $helper->product->getCategories($product->product_id);
		$params     = new Registry($helper->category->loadObject(array('id' => $categories[0]))->params);

		if (!$params->get('enable_random_pricing'))
		{
			return $amount;
		}

		$min = $params->get('random_price_min', 1);
		$max = $params->get('random_price_max', 1000);

		return $this->generateRandomPriceForProduct(sprintf('P%dV%dS%d', $product->product_id, $product->variant_id, $product->seller_uid) . 'price', $min, $max);
	}

	/**
	 * Get random price of today for given hash
	 *
	 * @param  string  $hash  The hash for which to generate random price
	 * @param  int     $min   The minimum possible number which can be generated
	 * @param  int     $max   The maximum possible number which can be generated
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.3
	 */
	public function generateRandomPriceForProduct($hash, $min, $max)
	{
		$helper        = SellaciousHelper::getInstance();
		$currency      = $helper->currency->current();
		$fixDecimalMin = number_format($min, $currency->decimal_places);
		$fixDecimalMax = number_format($max, $currency->decimal_places);
		$newMin        = str_replace(array('.', ','), array('', ''), $fixDecimalMin);
		$newMax        = str_replace(array('.', ','), array('', ''), $fixDecimalMax);
		$digits        = floor(-log($newMax, 16));
		$random        = hexdec(substr(md5($hash . JFactory::getDate()->format('Y-m-d')), $digits));

		return (($random % ($newMax - $newMin)) + $newMin) / pow(10, $currency->decimal_places);
	}

	/**
	 * Get random stock based on category/global settings when stock is zero for given product
	 *
	 * @param  stdClass  $item  The product item
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.7
	 */
	public function generateRandomStockIfZero($item)
	{
		if ($item->stock_capacity >= $item->quantity_min)
		{
			return $item->stock_capacity;
		}

		$helper      = SellaciousHelper::getInstance();
		$categories  = $helper->product->getCategories($item->product_id);
		$params      = new Registry($helper->category->loadObject(array('id' => $categories[0]))->params);
		$randomStock = $params->get('enable_random_stock', '');

		if ($randomStock != '' && !$randomStock)
		{
			return $item->stock_capacity;
		}

		$min = $params->get('random_stock_min', 1);
		$max = $params->get('random_stock_max', 1000);

		if ($randomStock == '')
		{
			$config      = ConfigHelper::getInstance('com_sellacious');
			$randomStock = $config->get('enable_random_stock', 0);
			$min         = $config->get('random_stock_min', 1);
			$max         = $config->get('random_stock_max', 1000);
		}

		if (!$randomStock)
		{
			return $item->stock_capacity;
		}

		return $this->generateRandomStockForProduct(sprintf('P%dV%dS%d', $item->product_id, $item->variant_id, $item->seller_uid) . 'stock', $min, $max);
	}

	/**
	 * Get random stock of today for given hash
	 *
	 * @param  string  $hash  The hash for which to generate random value
	 * @param  int     $min   The minimum possible number which can be generated
	 * @param  int     $max   The maximum possible number which can be generated
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.7
	 */
	public function generateRandomStockForProduct($hash, $min, $max)
	{
		$random = hexdec(substr(md5($hash . JFactory::getDate()->format('Y-m-d')), floor(-log($max, 16))));

		return ($random % ($max - $min)) + $min;
	}

	/**
	 * Get list of all counts that can be displayed on products list
	 *
	 * @param   bool  $refresh
	 *
	 * @return  array
	 *
	 * @since   2.6.2
	 */
	public function getCachedCounts(bool $refresh = false): array
	{
		$caching = JFactory::getConfig()->get('caching') >= 1;
		$jCache  = JCache::getInstance('output', array('caching' => true));

		if ($caching && !$refresh)
		{
			$totals = $jCache->get('product_cache_totals', 'product_cache');

			if ($totals !== false)
			{
				return $totals;
			}
		}

		$counts = [];

		$counts['total_products']     = $this->getProductsCount(null, true);
		$counts['trashed']            = $this->getProductsCount(new FilterElement('=', 'product_active', -2), true);
		$counts['non_listed']         = $this->getProductsCount(new FilterElement('!=', 'is_listed', 1));
		$counts['out_of_stock']       = $this->getProductsCount(new FilterElement('=', 'no_stock', 2));
		$counts['insufficient_stock'] = $this->getProductsCount(new FilterElement('=', 'no_stock', 1));
		$counts['accessible']         = $this->getProductsCount(new FilterElement('>', 'is_visible', 0));
		$counts['not_accessible']     = $this->getProductsCount(new FilterElement('=', 'is_visible', 0), true);

		$or = new FilterSet('or');
		$or->addElement(new FilterElement('=', 'manufacturer_id', 0));
		$or->addElement(new FilterElement('=', 'manufacturer_state', 0));

		$counts['without_mfr'] = $this->getProductsCount($or);

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('multi_variant', 0))
		{
			$counts['total_variants']              = $this->getVariantsCount(null, true);
			$counts['trashed_variants']            = $this->getVariantsCount(new FilterElement('=', 'product_active', -2), true);
			$counts['non_listed_variants']         = $this->getVariantsCount(new FilterElement('!=', 'is_listed', 1));
			$counts['out_of_stock_variants']       = $this->getVariantsCount(new FilterElement('=', 'no_stock', 2));
			$counts['insufficient_stock_variants'] = $this->getVariantsCount(new FilterElement('=', 'no_stock', 1));
			$counts['accessible_variants']         = $this->getVariantsCount(new FilterElement('>', 'is_visible', 0));
			$counts['not_accessible_variants']     = $this->getVariantsCount(new FilterElement('=', 'is_visible', 0), true);
		}

		if (count($config->getArray('product_unique_fields')) > 0)
		{
			$counts['duplicates'] = $this->getProductsCount(new FilterElement('>', 'duplicate_product_id', 0));
		}

		if ($caching)
		{
			$jCache->store($counts, 'product_cache_totals', 'product_cache');
		}

		return $counts;
	}

	/**
	 * Get products count based on filter you passed
	 *
	 * @param   AbstractFilter|null  $filter          Total count after filtering products based on this
	 * @param   bool                 $includeTrashed  Whether to include trashed items
	 *
	 * @return  int
	 *
	 * @since   2.5.2
	 */
	public function getProductsCount(?AbstractFilter $filter = null, bool $includeTrashed = false): int
	{
		try
		{
			$loader = new ProductsCacheReader;

			$loader->addSelect(new SelectField('DISTINCT product_id'));

			if (!is_null($filter))
			{
				$loader->addFilter($filter);
			}

			$loader->addFilter(new FilterElement('=', 'variant_id', 0));

			if (!$includeTrashed)
			{
				$loader->addFilter(new FilterElement('in', 'product_active', [-1, 0, 1]));
			}

			return $loader->getTotal();
		}
		catch (Exception $e)
		{
			return 0;
		}
	}

	/**
	 * Get variants count based on filter you passed
	 *
	 * @param   AbstractFilter|null  $filter          Total count after filtering variants based on this
	 * @param   bool                 $includeTrashed  Whether to include trashed items
	 *
	 * @return  int
	 *
	 * @since   2.5.2
	 */
	public function getVariantsCount(?AbstractFilter $filter = null, bool $includeTrashed = false): int
	{
		try
		{
			$loader = new ProductsCacheReader;

			$loader->addSelect(new SelectField('DISTINCT variant_id'));

			if (!is_null($filter))
			{
				$loader->addFilter($filter);
			}

			$loader->addFilter(new FilterElement('!=', 'variant_id', 0));

			if (!$includeTrashed)
			{
				$loader->addFilter(new FilterElement('in', 'product_active', [-1, 0, 1]));
			}

			return $loader->getTotal();
		}
		catch (Exception $e)
		{
			return 0;
		}
	}

	/**
	 * Format stock to display using thousand separator
	 *
	 * @param   int|string|float  $stock
	 *
	 * @return  string
	 *
	 * @since   2.5.3
	 */
	public function formatStock($stock): string
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$sep    = $config->get('stock_thousand_sep', '');

		return number_format((int) $stock, 0, '.', $sep);
	}
}
