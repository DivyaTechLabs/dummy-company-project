<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Cache\Builder\Adapter\Product\ManufacturerAdapter;
use Sellacious\Cache\Builder\Adapter\Product\SellerAdapter;
use Sellacious\Cache\Builder\ProductsCacheBuilder;
use Sellacious\Cart;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Marketplace\CrossReference\RelatedGroup;
use Sellacious\Marketplace\CrossReference\RelatedGroups;
use Sellacious\Search\SearchHelper;
use Sellacious\User\UserRole\SellerRole;

JLoader::import('sellacious.loader');

if (class_exists('SellaciousHelper')):

/**
 * The Cache management plugin for products and prices
 *
 * @since   1.4.0
 */
class PlgSystemSellaciousCache extends SellaciousPlugin
{
	/**
	 * @var    bool
	 *
	 * @since  1.4.0
	 */
	protected $hasConfig = true;

	/**
	 * @var    int[]
	 *
	 * @since  2.4.0
	 */
	protected $related_to_be_removed = array();

	/**
	 * Method is called right before an item is saved
	 *
	 * @param   string  $context  The calling context
	 * @param   JTable  $table    A JTable object
	 * @param   bool    $isNew    If the content is just about to be created
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onContentBeforeSave($context, $table, $isNew)
	{
		try
		{
			if ($context == 'com_sellacious.product' && !$isNew)
			{
				$data      = $this->app->input->get('jform', array(), 'Array');
				$productId = $table->get('id');
				$registry  = new Registry($data);
				$groups    = (array) $registry->get('related.groups');

				// Collect related products for groups that are being removed
				// Cache will be rebuilt for these products later
				foreach ($groups as $groupId => $childProductIds)
				{
					if (!is_array($childProductIds))
					{
						$childProductIds = array_filter(explode(',', $childProductIds));
					}

					$group   = RelatedGroup::getInstance($groupId);
					$current = $group->getChildrenOf($productId);
					$remove  = array_diff($current, $childProductIds);

					$this->related_to_be_removed[] = $remove;
				}

				if ($this->related_to_be_removed)
				{
					$this->related_to_be_removed = array_reduce($this->related_to_be_removed, 'array_merge', array());
				}

				$this->app->setUserState('products.' . $table->get('id') . '.old_categories', $this->helper->product->getCategories($table->get('id'), true));
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after an item is saved
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $table    A JTable object
	 * @param   bool    $isNew    If the content is just about to be created
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onContentAfterSave($context, $table, $isNew)
	{
		try
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			if ($context == 'com_sellacious.product' && !$this->app->getUserState('quickSave', false))
			{
				$this->rebuildCache($table->id);
				$this->rebuildRelatedCache($table->id);
			}
			elseif ($context == 'com_sellacious.user' && !$isNew)
			{
				$batch  = array();
				$record = ManufacturerAdapter::getRecord($table->id);

				if ($record)
				{
					$filter  = new FilterElement('=', 'manufacturer_id', (int) $table->id);
					$batch[] = array('values' => (array) $record, 'conditions' => $filter);
				}

				$record = SellerAdapter::getRecord($table->id);

				if ($record)
				{
					$filter  = new FilterElement('=', 'seller_uid', (int) $table->id);
					$batch[] = array('values' => (array) $record, 'conditions' => $filter);
				}

				if ($batch)
				{
					$this->updateCache($batch);
				}
			}
			elseif (
				($context == 'com_sellacious.variant' && !$this->app->getUserState('quickSave', false)) ||
				$context == 'com_sellacious.product.price' ||
				$context == 'com_sellacious.product.psx'
			)
			{
				$this->rebuildCache($table->product_id);
			}
			elseif ($context == 'com_sellacious.productlisting')
			{
				if ($table->product_ids)
				{
					$this->rebuildCache($table->product_ids);
				}
			}
			elseif ($context == 'com_sellacious.rating' && $table->get('type') == 'product')
			{
				if ($config->get('product_rating'))
				{
					$multiVariant    = $config->get('multi_variant');
					$variantSeparate = $multiVariant == 2;

					if ($variantSeparate)
					{
						$filter = new FilterSet('and');

						$filter->addElement(new FilterElement('=', 'product_id', (int) $table->product_id));
						$filter->addElement(new FilterElement('=', 'variant_id', (int) $table->variant_id));
					}
					else
					{
						$filter = new FilterElement('=', 'product_id', (int) $table->product_id);
					}

					$rating = $this->helper->rating->getProductRating($table->product_id, $table->variant_id);
					$batch  = array(
						array('values' => array('product_rating' => json_encode($rating)), 'conditions' => $filter)
					);

					$this->updateCache($batch);
				}
			}
			elseif ($context == 'com_sellacious.rating' && $table->get('type') == 'seller')
			{
				if ($config->get('seller_rating'))
				{
					$filter = new FilterElement('=', 'seller_id', (int) $table->seller_id);
					$rating = $this->helper->rating->getSellerRating($table->seller_id);
					$batch  = array(
						array('values' => array('seller_rating' => json_encode($rating)), 'conditions' => $filter)
					);

					$this->updateCache($batch);
				}
			}
			elseif ($context == 'com_sellacious.setup')
			{
				// Todo: cache rebuild on sellacious install/upgrade
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after an item is deleted
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $table    A JTable object
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function onContentAfterDelete($context, $table)
	{
		try
		{
			if ($context == 'com_sellacious.product')
			{
				$builder    = new ProductsCacheBuilder;
				$filter     = new FilterElement('=', 'product_id', (int) $table->get('id'));
				$categories = $this->helper->product->getCategories($table->get('id'), true);

				$builder->remove($filter, $categories ?: [1]);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after deleted categories are unlinked from products
	 *
	 * @param   string  $context  The calling context
	 * @param   int[]   $pks      Product ids
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function onUnlinkCategories($context, $pks)
	{
		try
		{
			if ($context == 'com_sellacious.product')
			{
				$this->rebuildCache($pks);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after deleted manufacturers are unlinked from products
	 *
	 * @param   string  $context  The calling context
	 * @param   array   $pks      Product ids
	 *
	 * @return  boolean
	 *
	 * @since   2.5.2
	 */
	public function onUnlinkManufacturers(string $context, array $pks): bool
	{
		if ($context !== 'com_sellacious.product')
		{
			return true;
		}

		try
		{
			$this->rebuildCache($pks);

			$batch = [
				[
					'values'     => ['manufacturer_name' => '', 'manufacturer_company' => '', 'manufacturer_catid' => 0, 'manufacturer_code' => '', 'manufacturer_state' => 0],
					'conditions' => new FilterElement('in', 'product_id', $pks)
				]
			];

			$this->updateCache($batch);
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after multiple items are deleted
	 *
	 * @param   string  $context      The calling context
	 * @param   int[]   $itemIds      Ids of deleted items
	 * @param   int[]   $categoryIds  Categories of those items
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function onItemsAfterDelete(string $context, array $itemIds, array $categoryIds = []) : bool
	{
		try
		{
			if ($context == 'com_sellacious.category.product' && $itemIds)
			{
				// We're assuming child categories are already included
				$db    = $this->db;
				$query = $db->getQuery(true);

				$query->select('a.*')
					->from($db->qn('#__sellacious_product_categories', 'a'))
					->where(sprintf('a.category_id IN (%s)', implode(',', $itemIds)));

				$iterator = $db->setQuery($query)->getIterator();

				foreach ($iterator as $item)
				{
					$builder = new ProductsCacheBuilder;
					$filter  = new FilterElement('in', 'product_id', $item->product_id);

					$builder->remove($filter);
					$builder->remove($filter, [$item->category_id]);
				}
			}

			if ($context == 'com_sellacious.product' && $itemIds)
			{
				$builder = new ProductsCacheBuilder;
				$filter  = new FilterElement('in', 'product_id', $itemIds);

				$builder->remove($filter);

				if ($categoryIds)
				{
					$builder->remove($filter, $categoryIds);
				}
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called when items are moved from a particular state to another state
	 *
	 * @param   string  $context    The calling context
	 * @param   int     $fromValue  The current state of the items
	 *                              (1 : Published, 0 : Unpublished, -2 : Trashed)
	 * @param   int     $toValue    The future state of the items
	 *                              (1 : Published, 0 : Unpublished, -2 : Trashed, -3 : Delete)
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 */
	public function onContentMoveState(string $context, int $fromValue, int $toValue): bool
	{
		if ($context !== 'com_sellacious.product')
		{
			return false;
		}

		try
		{
			if ($toValue === -3)
			{
				// Delete the products from cache
				$builder = new ProductsCacheBuilder;
				$filter  = new FilterElement('=', 'product_active', $fromValue);

				$builder->remove($filter);
			}
			else
			{
				$batch = [
					[
						'values'     => ['product_active' => $toValue],
						'conditions' => new FilterElement('=', 'product_active', $fromValue)
					]
				];

				$this->updateCache($batch);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * Method is called right after an item state is changed
	 *
	 * @param   string  $context  The calling context
	 * @param   int[]   $pks      Record ids which are affected
	 * @param   bool    $value    The new state value
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onContentChangeState($context, $pks, $value)
	{
		if (count($pks) == 0)
		{
			return true;
		}

		/**
		 * If a product or a variant is updated, we update everything for the affected product/variant.
		 * Else, update the modified entities in all relevant product/variants
		 */
		try
		{
			$state = $value == 1 ? 1 : 0;
			$pks   = array_map('intval', $pks);

			if ($context == 'com_sellacious.product' || $context == 'com_sellacious.product.selling')
			{
				$this->rebuildCache($pks);

				SellerRole::refreshProductCount([], $pks);
			}
			elseif ($context == 'com_sellacious.category.product')
			{
				$this->rebuildCategoryProductsCache($pks, $value);
			}
			elseif ($context == 'com_sellacious.variant')
			{
				$ids = $this->helper->variant->loadColumn(array('list.select' => 'a.product_id', 'id' => $pks));

				$this->rebuildCache($ids);
			}
			elseif ($context == 'com_sellacious.product.batch.set_owner')
			{
				$user   = $this->helper->user->loadObject(array('list.select' => 'a.id, a.name', 'id' => $value));
				$batch  = array(
					array(
						'values'     => array('owner_uid' => $user->id, 'owner_name' => $user->name),
						'conditions' => new FilterElement('in', 'product_id', $pks)
					)
				);

				$this->updateCache($batch);
			}
			elseif ($context == 'com_sellacious.user')
			{
				$batch = array(
					array(
						'values'     => array('seller_active' => (int) $state),
						'conditions' => new FilterElement('in', 'seller_uid', $pks),
					),
				);

				$this->updateCache($batch);
			}
			else
			{
				// Todo: any other updates
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::CRITICAL);
		}

		return true;
	}

	/**
	 * This method sends a registration email when a order payment finishes on both failure or success.
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $payment  Holds the payment object from the payments table for the target order
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onAfterOrderPayment($context, $payment)
	{
		if ($context == 'com_sellacious.order')
		{
			try
			{
				// Should we update here directly and specifically?
				$items = $this->helper->order->getOrderItems($payment->order_id, 'a.product_id');
				$pks   = ArrayHelper::getColumn($items, 'product_id');

				if ($pks)
				{
					$this->rebuildCache($pks);
				}
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING);
			}
		}

		return true;
	}

	/**
	 * This method sends a registration email when a order payment finishes on both failure or success.
	 *
	 * @param   string  $context   The calling context
	 * @param   int     $orderId   The concerned order id
	 * @param   string  $item_uid  The concerned order item code
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onAfterOrderChange($context, $orderId, $item_uid = null)
	{
		if ($context == 'com_sellacious.order')
		{
			try
			{
				// Should we update here directly and specifically?
				$items = $this->helper->order->getOrderItems($orderId, 'a.product_id');
				$pks   = ArrayHelper::getColumn($items, 'product_id');

				if ($pks)
				{
					$this->rebuildCache($pks);
				}
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING);
			}
		}

		return true;
	}

	/**
	 * This method sends a registration email when a order placed.
	 *
	 * @param   string  $context
	 * @param   object  $order
	 * @param   array   $products
	 * @param   Cart    $cart
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onAfterPlaceOrder($context, $order, $products, $cart)
	{
		if ($context == 'com_sellacious.order')
		{
			try
			{
				// Should we update here directly and specifically?
				$pks = ArrayHelper::getColumn($products, 'product_id');

				if ($pks)
				{
					$this->rebuildCache($pks);
				}
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING);
			}
		}

		return true;
	}

	/**
	 * Rebuild cache of related products
	 *
	 * @param   int|int[]  $pks  Product ids whose related products are in question
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function rebuildRelatedCache($pks)
	{
		$pks = (array) $pks;

		foreach ($pks as $pk)
		{
			$groups = RelatedGroups::getAll();

			foreach ($groups as $group)
			{
				$relatedProducts = $group->getChildrenOf($pk);
				$this->rebuildCache($relatedProducts);
			}
		}

		// Rebuild cache for those products which are removed in related product groups
		if ($this->related_to_be_removed)
		{
			$this->rebuildCache($this->related_to_be_removed);
		}
	}

	/**
	 * Rebuild cache
	 *
	 * @param   mixed  $pks
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function rebuildCache($pks)
	{
		$builder = new ProductsCacheBuilder;

		$builder->rebuild($pks);

		//Remove products from detached categories cache table
		$products = $this->app->getUserState('products', array());
		foreach ($products as $pk => $product)
		{
			$newCategories     = $this->helper->product->getCategories($pk, true);
			$deletedCategories = array_filter($product->old_categories, function($category) use ($newCategories) {
				return !in_array($category, $newCategories);
			});

			$builder->remove(new FilterElement('=', 'product_id', (int) $pk), $deletedCategories);
		}
	}

	/**
	 * Product cache: update active status of category products
	 *
	 * @param   int[]  $categoryIds
	 * @param   int    $value
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.1
	 */
	protected function rebuildCategoryProductsCache($categoryIds, $value)
	{
		$db    = $this->db;
		$query = $db->getQuery(true);

		$query->select('DISTINCT c.product_id, c.category_id')
			->from($db->qn('#__sellacious_categories', 'a'))
			->join('left', $db->qn('#__sellacious_categories', 'b') . ' ON b.lft >= a.lft AND b.rgt <= a.rgt')
			->join('left', $db->qn('#__sellacious_product_categories', 'c') . ' ON c.category_id = b.id')
			->where(sprintf('a.id IN (%s)', implode(',', $categoryIds)))
			->where('c.product_id > 0');

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $item)
		{
			$batch = array(
				array(
					'values'     => array('product_active' => $value),
					'conditions' => new FilterElement('in', 'product_id', $item->product_id),
				),
			);

			$this->updateCache($batch);
			$this->updateCache($batch, $item->category_id);
		}
	}

	/**
	 * Update cache
	 *
	 * @param   array  $batch
	 * @param   mixed  $suffix
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function updateCache($batch, $suffix = 1)
	{
		$builder = new ProductsCacheBuilder;

		$builder->update($batch, $suffix);
	}

	/**
	 * Update manufacturer id on products cache for defined manufacturer's products
	 *
	 * @param   string    $context  The context which is responsible for raising event
	 * @param   array     $mfrIds   The manufacturers' ids for whose products, cache will be updated
	 * @param   stdClass  $target   The new manufacturer of products
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.2
	 */
	public function onManufacturerProductsTransfer($context, $mfrIds, $target)
	{
		if ($context === 'com_sellacious.user')
		{
			$targetMfrUser = $this->helper->user->loadObject(array('id' => $target->user_id));

			$batch = [];
			$cache = new ProductsCacheBuilder;

			$batch[] = [
				'conditions' => new FilterElement('in', 'manufacturer_id', $mfrIds),
				'values'     => [
					'manufacturer_id'      => $target->user_id,
					'manufacturer_name'    => $targetMfrUser->name,
					'manufacturer_company' => $target->title && $target->title != '' ? $target->title : $targetMfrUser->name,
					'manufacturer_catid'   => $target->category_id,
					'manufacturer_code'    => $target->code,
					'manufacturer_state'   => $target->state
				]
			];

			$cache->update($batch);

			$dbo   = JFactory::getDbo();
			$query = $dbo->getQuery(true);

			$query->from('#__sellacious_categories')
				->select(array('id'))
				->where('state = 1')
				->where('type LIKE ' . $dbo->q('product/%'))
				->where('item_count > 0');

			$categoryIds = $dbo->setQuery($query)->loadColumn();

			foreach ($categoryIds as $categoryId)
			{
				$cache->update($batch, $categoryId);
			}
		}
	}
}

endif;
