<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;

/**
 * Sellacious package helper.
 *
 * @since  1.3.5
 */
class SellaciousHelperPackage extends SellaciousHelperBase
{
	protected $hasTable = false;

	/**
	 * Check if all products in the package are electronic
	 *
	 * @param   int  $package_id  Id of the package product
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function hasElectronicItemsOnly($package_id)
	{
		if (!$package_id)
		{
			return false;
		}

		$products = $this->getProducts($package_id, true);
		$types    = ArrayHelper::getColumn($products, 'type');
		$types    = array_unique($types);

		return count($types) == 1 && $types[0] == 'electronic';
	}

	/**
	 * Get the list of products withing a package
	 *
	 * @param   int   $package_id  The package id
	 * @param   bool  $prop        Whether to get the attributes for the selected product/variant
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	public function getProducts($package_id, $prop = false)
	{
		$query = $this->db->getQuery(true);

		$query->select('a.id, a.product_id, a.variant_id')
			->from('#__sellacious_package_items AS a')
			->where('a.package_id = ' . (int) $package_id);

		if ($prop)
		{
			$cols = $this->db->qn(
				array('p.title', 'p.type', 'p.local_sku', 'p.manufacturer_sku', 'p.manufacturer_id', 'p.features', 'p.introtext', 'p.description'),
				array('product_title', 'type', 'product_sku', null, null, 'product_features', null, 'product_description')
			);

			$query->select($cols)->join('inner', '#__sellacious_products p ON p.id = a.product_id');

			$cols = $this->db->qn(
				array('v.title', 'v.local_sku', 'v.features', 'v.description'),
				array('variant_title', 'variant_sku', 'variant_features', 'variant_description')
			);

			$query->select($cols)->join('left', '#__sellacious_variants v ON v.id = a.variant_id AND v.product_id = a.product_id');
		}

		try
		{
			$list = $this->db->setQuery($query)->loadObjectList();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			$list = array();
		}

		return $list;
	}

	/**
	 * Set the given items to the selected package and remove other existing items from it
	 *
	 * @param   int    $package_id  The package id
	 * @param   array  $items       The package items product_id and variant_id
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function setProducts($package_id, $items)
	{
		$refs = array();

		foreach ($items as $item)
		{
			if ($ref = $this->addProduct($package_id, $item))
			{
				$refs[] = (int) $ref;
			}
		}

		$query = $this->db->getQuery(true);

		$query->delete('#__sellacious_package_items')
			->where('package_id = ' . (int) $package_id);

		if (count($refs))
		{
			$query->where('id NOT IN (' . implode(',', $refs) . ')');
		}

		try
		{
			$this->db->setQuery($query)->execute();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return true;
	}

	/**
	 * Add a single package item to the selected package
	 *
	 * @param   int    $package_id  The package id
	 * @param   array  $item        The package items product_id and variant_id
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function addProduct($package_id, $item)
	{
		$select = $this->db->getQuery(true);

		$select->select('id')
			->from('#__sellacious_package_items AS a')
			->where('a.package_id = ' . (int) $package_id)
			->where('a.product_id = ' . (int) $item['product_id'])
			->where('a.variant_id = ' . (int) $item['variant_id']);

		try
		{
			$curId = $this->db->setQuery($select)->loadResult();

			if (!$curId)
			{
				$insert = $this->db->getQuery(true);
				$insert->insert('#__sellacious_package_items')
					->columns('package_id, product_id, variant_id')
					->values((int) $package_id . ', ' . (int) $item['product_id'] . ', ' . (int) $item['variant_id']);

				$this->db->setQuery($insert)->execute();

				$curId = $this->db->insertid();
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return false;
		}

		return $curId;
	}

	/**
	 * Method to save product package data
	 *
	 * @param   array  $data       Data to store
	 * @param   int    $productId  Id of the product
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function savePackage($data, $productId)
	{
		$table = SellaciousTable::getInstance('ProductPackage');
		$table->load(array('product_id' => $productId));

		$data['product_id'] = $productId;

		$table->bind($data);
		$table->check();
		$table->store();

		return $table->get('id');
	}
}
