<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Marketplace\CrossReference;

// no direct access.
defined('_JEXEC') or die;

use JDatabaseDriver;
use JFactory;

/**
 * Sellacious related product group batch class
 *
 * @since   2.4.0
 */
class RelatedGroupBatch
{
	/**
	 * @var   JDatabaseDriver
	 *
	 * @since  2.4.0
	 */
	protected $dbo;

	/**
	 * Id of the parent product
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected $parent_id;

	/**
	 * Group object
	 *
	 * @var   RelatedGroup
	 *
	 * @since  2.4.0
	 */
	protected $group;

	/**
	 * Initialize properties in constructor.
	 *
	 * @param   int  $groupId   Id of the related group
	 * @param   int  $parentId  Id of the parent product
	 *
	 * @since  2.4.0
	 */
	public function __construct($groupId, $parentId)
	{
		$this->dbo       = JFactory::getDbo();
		$this->group     = RelatedGroup::getInstance($groupId);
		$this->parent_id = (int) $parentId;
	}

	/**
	 * Set child products under current related group and product
	 *
	 * @param   int[]  $productIds  Ids of child products assigned for the group
	 *
	 * @since   2.4.0
	 */
	public function setChildren(array $productIds)
	{
		if (!$this->group->id)
		{
			return;
		}

		if ($this->group->is_collection)
		{
			if ($productIds)
			{
				// For collection group, add the parent id as one of the children as well
				$productIds[] = $this->parent_id;
			}

			// There will be no parent for children under collection type group
			$this->parent_id = 0;
		}

		$this->removeChildren();

		if ($productIds)
		{
			$this->addChildren($productIds);
		}
	}

	/**
	 * Add child products under current related group and product
	 *
	 * @param   int[]  $productIds  Ids of child products assigned for the group
	 *
	 * @since   2.4.0
	 */
	public function addChildren(array $productIds)
	{
		// Filter out valid product ids
		$productIds = array_diff(array_unique(array_map('intval', $productIds)), [0, $this->parent_id]);

		if (!$productIds)
		{
			return;
		}

		// Insert child products
		$query = $this->dbo->getQuery(true)
			->insert('#__sellacious_relatedproducts_xref')
			->columns(array('group_id', 'parent_product_id', 'child_product_id'));

		foreach ($productIds as $productId)
		{
			$query->values(sprintf('%d, %d, %d', $this->group->id, $this->parent_id, $productId));
		}

		$this->dbo->setQuery($query)->execute();
	}

	/**
	 * Clear children from current group and product
	 *
	 * @param   int[]  $productIds  Ids of the products to be cleared
	 *
	 * @since   2.4.0
	 */
	public function removeChildren(array $productIds = array())
	{
		$query = $this->dbo->getQuery(true)
			->delete('#__sellacious_relatedproducts_xref')
			->where('group_id = ' . (int) $this->group->id)
			->where('parent_product_id = ' . (int) $this->parent_id);

		if ($productIds)
		{
			// Remove specific children under the group for any product
			$productIds = array_map('intval', $productIds);
			$query->where('child_product_id IN (' . implode(',', $productIds) . ')');
		}

		$this->dbo->setQuery($query)->execute();
	}
}
