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
 * Class to calculate shipping amount for an order
 *
 * @since   2.4.0
 */
class OrderShipping extends AbstractShipping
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
		if (is_null($this->ruleId))
		{
			return;
		}

		if ($this->ruleId == 0)
		{
			$config  = ConfigHelper::getInstance('com_sellacious');
			$shipFee = $config->get('shipping_flat_fee');
			$quote   = $this->helper->shipping->flat(1, $shipFee);
		}
		else
		{
			$items        = $this->helper->order->getOrderItems($this->orderId);
			$shippingRule = $this->helper->shippingRule->loadObject(['list.select' => 'a.*', 'id' => $this->ruleId]);
			$origin       = $this->helper->shipping->getShipOrigin($this->contextId);
			$quote        = $this->helper->shippingRule->applyShippingRule($shippingRule, $items, $address, $origin);
		}

		$this->amount  = $quote->total;
		$items         = $this->helper->order->getOrderItems($this->orderId);
		$quantity      = 0;
		$purchaseValue = 0;

		foreach ($items as $item)
		{
			$quantity      += $item->quantity;
			$purchaseValue += $item->quantity * $item->basic_price;
		}

		parent::recalculateShoprules($quote, $quantity, $purchaseValue);
	}
}
