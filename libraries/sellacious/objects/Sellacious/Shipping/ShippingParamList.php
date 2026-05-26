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

use Exception;
use SellaciousHelper;
use stdClass;

/**
 * Shipping param collection class.
 *
 * @package  Sellacious\Shipping
 *
 * @since   2.4.0
 */
class ShippingParamList
{
	/**
	 * Resulting shipping params after build
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $shippingParams = [];

	/**
	 * @var   SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * Path separator
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $separator = '_';

	/**
	 * Construct shipping params collection
	 *
	 * @param   string|array  $shippingParams  Order shipping params from db
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($shippingParams = [])
	{
		$this->helper = SellaciousHelper::getInstance();

		$this->load($shippingParams);
	}

	/**
	 * Add shipping param
	 *
	 * @param   ShippingParam  $shippingParam  Single shipping param object
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addParam(ShippingParam $shippingParam)
	{
		$field      = $shippingParam->getField();
		$userId     = $shippingParam->getUser();
		$itemUids   = $shippingParam->getItems();
		$sellerUids = $shippingParam->getSellers();

		$key = $this->generateParamKey($field, $userId, $itemUids, $sellerUids);

		$this->shippingParams[$key] = $shippingParam;
	}

	/**
	 * Update itemised shipping param.
	 *
	 * @param   stdClass  $field       Shipping attribute field to update
	 * @param   int       $userId      UserId. Who filled the field
	 * @param   string[]  $itemUids    Associated itemUids with the shipping param to identify which field to update
	 * @param   int[]     $sellerUids  Associated sellerUids with the shipping param to identify which field to update
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function updateParam($field, $userId, $itemUids = [], $sellerUids = [])
	{
		$key           = $this->generateParamKey($field, $userId, $itemUids, $sellerUids);
		$shippingParam = $this->getParam($key);

		if ($shippingParam instanceof ShippingParam)
		{
			$shippingParam->update($field, $userId, $itemUids, $sellerUids);

			return;
		}

		foreach ($this->shippingParams as $shippingParam)
		{
			if ($shippingParam instanceof ShippingParam)
			{
				if ($shippingParam->getId() === $field->field_id && $shippingParam->getUser() == $userId)
				{
					$shippingParam->removeItems($itemUids);
					$shippingParam->removeSellers($sellerUids);
				}
			}
		}

		$this->addParam(new ShippingParam($field, $userId, $itemUids, $sellerUids));
	}

	/**
	 * Get a shipping param.
	 *
	 * @param   string  $key  Reference key. Combination of (fieldId, userId, itemUids, sellerUids)
	 *
	 * @return  ShippingParam|null
	 *
	 * @since   2.4.0
	 */
	public function getParam($key)
	{
		return array_key_exists($key, $this->shippingParams) ? $this->shippingParams[$key] : null;
	}

	/**
	 * Filter shipping params collection.
	 *
	 * @param   callable  $callback  The callback function used to filter shipping params collection
	 *
	 * @return  ShippingParamList
	 *
	 * @since   2.4.0
	 */
	public function filter($callback)
	{
		$this->shippingParams = array_filter($this->shippingParams, function (ShippingParam $shippingParam) use ($callback) {
			return $callback($shippingParam);
		});

		return $this;
	}

	/**
	 * Get all shipping params
	 *
	 * @return  ShippingParam[]
	 *
	 * @since   2.4.0
	 */
	public function getAll()
	{
		return $this->shippingParams;
	}

	/**
	 * Temporary storage for shipping params object.
	 *
	 * @param   string|array  $shippingParams  All shipping params from DB
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function load($shippingParams)
	{
		if (!$shippingParams)
		{
			return;
		}

		$params = is_string($shippingParams) ? json_decode($shippingParams) : $shippingParams;

		foreach ($params as $param)
		{
			$field      = $this->helper->field->buildData(array($param->field_id => $param->value));
			$itemUids   = $param->refs->items;
			$sellerUids = $param->refs->sellers;

			$shippingParam = new ShippingParam(reset($field), $param->submitted_by->user_id, $itemUids, $sellerUids);

			$this->addParam($shippingParam);
		}
	}

	/**
	 * Generate unique param key.
	 *
	 * @param   stdClass  $field       Shipping field attribute
	 * @param   int       $userId      UserId. Who filled the attribute
	 * @param   string[]  $itemUids    Associated itemUids with the shipping param
	 * @param   int[]     $sellerUids  Associated sellerUids with the shipping param
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function generateParamKey($field, $userId, $itemUids = [], $sellerUids = [])
	{
		$key = $field->field_id . '_' . $userId;

		if ($itemUids)
		{
			$key .= '_' . implode('_', $itemUids);
		}

		if ($sellerUids)
		{
			$key .= '_' . implode('_', $sellerUids);
		}

		return $key;
	}

	/**
	 * Covert ShippingParamList to an array of shipping params.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function toArray()
	{
		$shippingParams = [];

		foreach ($this->shippingParams as $shippingParam)
		{
			if ($shippingParam instanceof ShippingParam && ($shippingParam->getItems()|| $shippingParam->getSellers()))
			{
				$shippingParams[] = $shippingParam->build();
			}
		}

		return $shippingParams;
	}
}
