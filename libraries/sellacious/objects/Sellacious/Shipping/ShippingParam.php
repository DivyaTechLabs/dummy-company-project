<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sebabrata Kundu <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Shipping;

// No direct access
defined('_JEXEC') or die;

use stdClass;

/**
 * Shipping param class to model a param.
 *
 * @package  Sellacious\Shipping
 *
 * @since   2.4.0
 */
class ShippingParam
{
	/**
	 * Shipping param field
	 *
	 * @var    stdClass[]
	 *
	 * @since  2.4.0
	 */
	protected $field = [];

	/**
	 * Items involved in the shipping param
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $itemUids = [];

	/**
	 * Sellers involved in the shipping param
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $sellerUids = [];

	/**
	 * User who filled the shipping param
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $userId = 0;

	/**
	 * Construct the shipping param
	 *
	 * @param   stdClass  $field       Shipping attribute field
	 * @param   int       $userId      UserId. Who filled the field
	 * @param   string[]  $itemUids    Associated itemUids with the shipping param
	 * @param   int[]     $sellerUids  Associated sellerUids with the shipping param
	 *
	 * @since   2.4.0
	 */
	public function __construct($field, $userId, $itemUids = [], $sellerUids = [])
	{
		$this->field      = $field;
		$this->userId     = $userId;
		$this->itemUids   = $itemUids;
		$this->sellerUids = $sellerUids;
	}

	/**
	 * Get shipping param field
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getField()
	{
		return $this->field;
	}

	/**
	 * Get param id
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getId()
	{
		return $this->field->field_id;
	}

	/**
	 * Add items related to the filled shipping param
	 *
	 * @param   string[]  $itemUids  Item uids associated with a shipping param
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addItems($itemUids)
	{
		$this->itemUids[] = $itemUids;
	}

	/**
	 * Get all items
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getItems()
	{
		return $this->itemUids;
	}

	/**
	 * Remove items from a shipping param
	 *
	 * @param   string[]  $itemUids  Item uids associated with a shipping param
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function removeItems($itemUids)
	{
		$this->itemUids = array_values(array_diff($this->itemUids, $itemUids));
	}

	/**
	 * Is Shipping param has this item?
	 *
	 * @param   string  $itemUid  Item uid associated with the shipping param
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function hasItem($itemUid)
	{
		return in_array($itemUid, $this->getItems());
	}

	/**
	 * Add sellers related to the filled shipping param
	 *
	 * @param   int[]  $sellerUids  Sellers associated with the shipping param
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addSellers($sellerUids)
	{
		$this->sellerUids[] = $sellerUids;
	}

	/**
	 * Get all sellers
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getSellers()
	{
		return $this->sellerUids;
	}

	/**
	 * Remove sellers from the shipping param
	 *
	 * @param   int[]  $sellerUids  Sellers associated with the shipping param
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function removeSellers($sellerUids)
	{
		$this->sellerUids = array_values(array_diff($this->sellerUids, $sellerUids));
	}

	/**
	 * Is Shipping param has this seller?
	 *
	 * @param   int  $sellerUid  Seller associated with the shipping param
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function hasSeller($sellerUid)
	{
		return in_array($sellerUid, $this->getSellers());
	}

	/**
	 * Build shipping param structure for newly added fields
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function build()
	{
		$param               = $this->field;
		$param->refs         = (object) ['items' => $this->itemUids, 'sellers' => $this->sellerUids];
		$param->submitted_by = (object) ['role' => $param->filled_by, 'user_id' => $this->userId];

		unset($param->filled_by);

		return $param;
	}

	/**
	 * Get user who submitted the shipping field
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	public function getUser()
	{
		return $this->userId;
	}

	/**
	 * Get user role who submitted the shipping field
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getUserRole()
	{
		return $this->field->filled_by;
	}

	/**
	 * Update the shipping param
	 *
	 * @param   stdClass  $field       Shipping attribute field
	 * @param   int       $userId      UserId. Who filled the field
	 * @param   string[]  $itemUids    ItemUids to update in shipping param
	 * @param   int[]     $sellerUids  SellerUids to update in shipping param
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function update($field, $userId, $itemUids = [], $sellerUids = [])
	{
		$this->field      = $field;
		$this->userId     = $userId;
		$this->itemUids   = $itemUids;
		$this->sellerUids = $sellerUids;
	}
}
