<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Order\Shipping;

// no direct access.
defined('_JEXEC') or die;

use Sellacious\Config\ConfigHelper;

/**
 * Class to calculate shipping amount for a seller
 *
 * @since   2.4.0
 */
class SellerShipping extends AbstractShipping
{
	/**
	 * Method to calculate shipping amounts
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function recalculate($address)
	{
		$sellerItems   = $this->helper->order->getOrderItems($this->orderId, null, ['seller_uid = ' . $this->contextId]);
		$quantity      = 0;
		$purchaseValue = 0;

		foreach ($sellerItems as $item)
		{
			$quantity      += $item->quantity;
			$purchaseValue += $item->quantity * $item->basic_price;
		}

		if (count($sellerItems) === 0)
		{
			$this->amount = 0;
		}
		else
		{
			if ($this->ruleId == 0)
			{
				$config  = ConfigHelper::getInstance('com_sellacious');
				$shipFee = $config->get('shipping_flat_fee');
				$quote   = $this->helper->shipping->flat(1, $shipFee, $this->contextId);
			}
			else
			{
				$shippingRule = $this->helper->shippingRule->loadObject(['list.select' => 'a.*', 'id' => $this->ruleId]);
				$origin       = $this->helper->shipping->getShipOrigin($this->contextId);
				$quote        = $this->helper->shippingRule->applyShippingRule($shippingRule, $sellerItems, $address, $origin);
			}

			$this->amount  = $quote->total;

			parent::recalculateShoprules($quote, $quantity, $purchaseValue);
		}
	}

	/**
	 * Method to get shipping rule details
	 *
	 * @return  array|null
	 *
	 * @since   2.4.0
	 */
	public function getRuleDetails()
	{
		$seller      = $this->helper->seller->loadObject(['list.select' => 'a.*', 'user_id' => $this->contextId]);
		$sellerItems = $this->helper->order->getOrderItems($this->orderId, null, ['seller_uid = ' . $this->contextId]);

		if (count($sellerItems) === 0)
		{
			return null;
		}

		$ruleDetails = parent::getRuleDetails();

		if (is_null($this->ruleId))
		{
			foreach ($ruleDetails as $itemUid => $rule)
			{
				$ruleDetails[$itemUid]['sellerName'] = $seller->title;
			}
		}
		else
		{
			$ruleDetails['sellerName'] = $seller->title;
		}

		return $ruleDetails;
	}
}
