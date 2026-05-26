<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

/**
 * Methods supporting a list of variants
 *
 * @since   1.2.0
 */
class SellaciousModelVariants extends SellaciousModelList
{
	/**
	 * Stock method to auto-populate the model state.
	 *
	 * @param   string  $ordering
	 * @param   string  $direction
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		/** @var  array  $keys */
		$keys = $this->app->getUserStateFromRequest('com_sellacious.variants.products', 'cid', array(), 'array');

		// No default selection for Admin, but a must for sellers
		$pks    = array();
		$me     = JFactory::getUser();
		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

		foreach ($keys as $key)
		{
			if (preg_match('/\d+:\d+/', $key))
			{
				list($product_id, $seller_uid) = explode(':', $key);

				if ($canLA || ($canLPO && $this->helper->product->isOwner($me->id, $product_id)) || ($canLO && $seller_uid == $me->id))
				{
					$pks[] = array($product_id, $seller_uid);
				}
			}
		}

		$this->state->set('variants.products', $pks);
	}

	/**
	 * Method to get a list of selected products.
	 *
	 * @param   bool  $loadData  Load form usable data from db
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function getItems($loadData = true)
	{
		/** @var  array $pks */
		$items = array();
		$pks   = $this->getState('variants.products', array());

		foreach ($pks as $pk_array)
		{
			list($product_id, $seller_uid) = $pk_array;

			if ($item = $this->getProduct($product_id))
			{
				$item->product_id = $product_id;
				$item->seller_uid = $seller_uid;
				$item->seller     = $this->helper->product->getSeller($product_id, $seller_uid);
				$item->variants   = $this->getVariants($product_id, $seller_uid, $loadData);
				$item->price      = $this->getPrice($product_id, $seller_uid);

				$items[] = $item;
			}
		}

		return $items;
	}

	/**
	 * Method to save the price and stock information for product and variants.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function savePriceAndStock($data)
	{
		$sellerUid = ArrayHelper::getValue($data, 'seller_uid', 0, 'uint');
		$productId = ArrayHelper::getValue($data, 'product_id', 0, 'uint');
		$stock     = ArrayHelper::getValue($data, 'stock', 0, 'int');
		$overStock = ArrayHelper::getValue($data, 'over_stock', 0, 'int');
		$price     = ArrayHelper::getValue($data, 'product_price', 0, 'float');
		$variants  = ArrayHelper::getValue($data, 'variants', array(), 'array');

		$this->helper->product->setStock($productId, $sellerUid, $stock, $overStock);
		$this->helper->product->setPrice($productId, $sellerUid, $price);

		$config = ConfigHelper::getInstance('com_sellacious');

		if (count($variants) && $config->get('multi_variant', 0))
		{
			foreach ($variants as $variant)
			{
				if ($variantId = ArrayHelper::getValue($variant, 'variant_id', 0, 'int'))
				{
					$stock        = ArrayHelper::getValue($variant, 'stock', 0, 'int');
					$overStock    = ArrayHelper::getValue($variant, 'over_stock', 0, 'int');
					$priceMod     = ArrayHelper::getValue($variant, 'price_mod', 0, 'float');
					$priceModPerc = ArrayHelper::getValue($variant, 'price_mod_perc', 0, 'int');

					$this->helper->variant->setPriceAndStock($productId, $variantId, $sellerUid, $stock, $overStock, $priceMod, $priceModPerc);
				}
			}
		}

		$table = SellaciousTable::getInstance('Product');
		$table->load($productId);

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product', $table, false));

		return true;
	}

	/**
	 * Load a product item for the given seller
	 *
	 * @param   int  $product_id
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function getProduct($product_id)
	{
		$filters = array(
			'id'          => $product_id,
			'list.select' => 'a.id, a.title, a.type, a.local_sku, a.manufacturer_sku, a.manufacturer_id, a.features, a.state, a.owned_by',
		);
		$product = $this->helper->product->loadObject($filters);

		if ($product)
		{
			$db    = $this->getDbo();
			$query = $db->getQuery(true);

			$query->select('c.title')
				->from($db->qn('#__sellacious_product_categories', 'pc'))
				->where('pc.product_id = ' . (int) $product_id)
				->join('left', $db->qn('#__sellacious_categories', 'c') . ' ON c.id = pc.category_id')
				->order('c.lft');

			$product->categories = $db->setQuery($query)->loadColumn();
		}

		return $product;
	}

	/**
	 * Get the basic price of the given product for selected seller
	 *
	 * @param   int  $product_id
	 * @param   int  $seller_uid
	 *
	 * @return  stdClass
	 *
	 * @since   1.2.0
	 */
	protected function getPrice($product_id, $seller_uid)
	{
		$query = $this->_db->getQuery(true);

		$query->select('psx.stock, psx.over_stock')
			->select('psx.cost_price, psx.margin, psx.margin_type, psx.list_price, psx.calculated_price, psx.ovr_price, psx.product_price')
			->from($this->_db->qn('#__sellacious_product_sellers', 'psx'))
			->where('psx.product_id = ' . (int) $product_id)
			->where('psx.seller_uid = ' . (int) $seller_uid)
			->where('psx.state = 1');

		try
		{
			$price = $this->getDbo()->setQuery($query)->loadObject();
		}
		catch (Exception $e)
		{
			$price = (object) array(
				'cost_price'       => 0,
				'margin'           => 0,
				'margin_type'      => 0,
				'list_price'       => 0,
				'calculated_price' => 0,
				'ovr_price'        => 0,
				'product_price'    => 0,
				'stock'            => 0,
				'over_stock'       => 0,
			);

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return $price;
	}

	/**
	 * Get a list of all variants of a product along with their price and stock info
	 *
	 * @param   int   $product_id  Product id for which variants are required
	 * @param   int   $seller_uid  Seller uid for which variants data is required
	 * @param   bool  $loadData    Whether to load the price and stock info or not
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function getVariants($product_id, $seller_uid, $loadData)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		if (!$config->get('multi_variant', 0))
		{
			return array();
		}

		$filter = array('product_id' => $product_id, 'list.select' => array('a.id, a.title, a.local_sku'));

		if ($loadData)
		{
			$filter['list.select'][] = 'vp.price_mod, vp.price_mod_perc, vp.stock, vp.over_stock';
			$filter['list.join'][]   = array('left', '#__sellacious_variant_sellers vp ON vp.variant_id = a.id AND vp.seller_uid = ' . (int) $seller_uid . ' AND vp.state IN (0, 1)');
		}

		try
		{
			$variants = $this->helper->variant->loadObjectList($filter, 'id');
		}
		catch (Exception $e)
		{
			$variants = array();

			JLog::add(JText::_('COM_SELLACIOUS_VARIANTS_LOAD_VARIANTS_FAILED'), JLog::WARNING, 'jerror');
		}

		return $variants;
	}

	/**
	 * Ajax query suggestion list
	 *
	 * @param   string  $key  Searched key
	 * @param   int     $sellerUid
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	public function suggest($key, $sellerUid = 0)
	{
		$db      = $this->getDbo();
		$vQuery  = $db->getQuery(true);
		$keyword = $db->q('%' . $db->escape($key) . '%', false);

		// Main Products
		$pQuery = $db->getQuery(true);

		$pQuery->select($db->qn(array('a.id', 'a.title' , 'a.local_sku'), array('product_id', 'product_title', 'product_sku')))
			->select(array('null AS variant_id', 'null AS variant_title', 'null AS variant_sku'))
			->select(array('a.title AS item_title', 'a.local_sku AS item_sku'))
			->from('#__sellacious_products a')
			->where('(a.title LIKE ' . $keyword . ' OR a.local_sku LIKE ' . $keyword . ')')
			->where('a.state = 1')
			->where('a.type <> ' . $db->q('package'));

		if ($sellerUid)
		{
			$pQuery->select('ps.stock + ps.over_stock AS stock_capacity')
				->select($db->qn('ps.disable_stock'))
				->join('inner', '#__sellacious_product_sellers ps ON ps.product_id = a.id')
				->where('ps.seller_uid = ' . $sellerUid);
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('multi_variant'))
		{
			// Variants
			$vQuery->select($db->qn(array('a.id', 'a.title' , 'a.local_sku'), array('product_id', 'product_title', 'product_sku')))
				->from('#__sellacious_products a')
				->where('a.state = 1')
				->where('a.type <> ' . $db->q('package'));

			$vQuery->select($db->qn(array('v.id', 'v.title' , 'v.local_sku'), array('variant_id', 'variant_title', 'variant_sku')))
				->join('left', '#__sellacious_variants v ON v.product_id = a.id');

			$vQuery->select($vQuery->concatenate(array('a.title', 'v.title'), ' ') . 'AS item_title')
				->select($vQuery->concatenate(array('a.local_sku', 'v.local_sku'), ' ') . ' AS item_sku');

			$cond[] = $vQuery->concatenate(array('a.title', 'v.title'), ' ') . ' LIKE ' . $keyword;
			$cond[] = $vQuery->concatenate(array('a.local_sku', 'v.local_sku'), ' ') . ' LIKE ' . $keyword;

			$vQuery->where('(' . implode(' OR ', $cond) . ')');

			if ($sellerUid)
			{
				$vQuery->join('inner', '#__sellacious_product_sellers ps ON ps.product_id = a.id')
					->where('ps.seller_uid = ' . $sellerUid);

				$vQuery->select('vs.stock + vs.over_stock AS stock_capacity')
					->select('null AS disable_stock')
					->join('inner', '#__sellacious_variant_sellers vs ON vs.variant_id = v.id');
			}

			$pQuery->union($vQuery);
		}

		try
		{
			$items = $db->setQuery($pQuery)->loadObjectList();

			if ($items)
			{
				foreach ($items as $item)
				{
					$item->code = $this->helper->product->getCode($item->product_id, $item->variant_id, 0);
				}
			}
		}
		catch (Exception $e)
		{
			$items = array();
		}

		return $items;
	}

	/**
	 * Ajax query suggestion list
	 *
	 * @param   array  $keys  Saved keys
	 * @param   int    $sellerUid
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	public function getSuggested($keys, $sellerUid = 0)
	{
		$where = array();

		foreach ($keys as $key)
		{
			$this->helper->product->parseCode($key, $product_id, $variant_id);

			if ($variant_id)
			{
				$where[] = '(s.product_id = ' . (int) $product_id . ' AND s.variant_id = ' . (int) $variant_id . ')';
			}
			else
			{
				$where[] = '(s.product_id = ' . (int) $product_id . ' AND s.variant_id IS NULL)';
			}
		}

		if (count($where) == 0)
		{
			return array();
		}

		$db     = $this->getDbo();
		$pQuery = $db->getQuery(true);

		$pQuery->select($db->qn(array('a.id', 'a.title' , 'a.local_sku'), array('product_id', 'product_title', 'product_sku')))
			->select(array('null AS variant_id', 'null AS variant_title', 'null AS variant_sku'))
			->select(array('a.title AS item_title', 'a.local_sku AS item_sku'))
			->from('#__sellacious_products a');

		if ($sellerUid)
		{
			$pQuery->select('ps.stock + ps.over_stock AS stock_capacity')
				->select($db->qn('ps.disable_stock'))
				->join('inner', '#__sellacious_product_sellers ps ON ps.product_id = a.id')
				->where('ps.seller_uid = ' . $sellerUid);
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('multi_variant'))
		{
			// Variants
			$vQuery = $db->getQuery(true);

			$vQuery->select($db->qn(array('a.id', 'a.title' , 'a.local_sku'), array('product_id', 'product_title', 'product_sku')))
				->from('#__sellacious_products a')
				->where('a.state = 1');

			$vQuery->select($db->qn(array('v.id', 'v.title' , 'v.local_sku'), array('variant_id', 'variant_title', 'variant_sku')))
				->join('left', '#__sellacious_variants v ON v.product_id = a.id');

			$vQuery->select($vQuery->concatenate(array('a.title', 'v.title'), ' ') . 'AS item_title')
				->select($vQuery->concatenate(array('a.local_sku', 'v.local_sku'), ' ') . ' AS item_sku');

			if ($sellerUid)
			{
				$vQuery->join('inner', '#__sellacious_product_sellers ps ON ps.product_id = a.id')
					->where('ps.seller_uid = ' . $sellerUid);

				$vQuery->select('vs.stock + vs.over_stock AS stock_capacity')
					->select('null AS disable_stock')
					->join('inner', '#__sellacious_variant_sellers vs ON vs.variant_id = v.id');
			}

			$pQuery->union($vQuery);
		}

		$query = $db->getQuery(true);
		$query->select('s.*')->from($pQuery, 's')->where($where, 'OR');

		try
		{
			if ($items = $db->setQuery($query)->loadObjectList())
			{
				foreach ($items as $item)
				{
					$item->code = $this->helper->product->getCode($item->product_id, $item->variant_id, 0);
				}
			}
		}
		catch (Exception $e)
		{
			$items = array();
		}

		return $items;
	}
}
