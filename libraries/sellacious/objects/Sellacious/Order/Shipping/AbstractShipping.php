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

use Exception;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Shipping\ShippingHandler;
use Sellacious\Shipping\ShippingQuote;
use SellaciousHelper;
use JText;

/**
 * Class to calculate shipping amount
 *
 * @since   2.4.0
 */
abstract class AbstractShipping
{
	/**
	 * The order id
	 *
	 * @var     integer
	 *
	 * @since   2.4.0
	 */
	protected $orderId;

	/**
	 * The context id
	 *
	 * @var     integer
	 *
	 * @since   2.4.0
	 */
	protected $contextId;

	/**
	 * The rule id
	 *
	 * @var     integer
	 *
	 * @since   2.4.0
	 */
	protected $ruleId;

	/**
	 * The shipping amount
	 *
	 * @var     integer
	 *
	 * @since   2.4.0
	 */
	public $amount;

	/**
	 * The tax amount applied on shipping
	 *
	 * @var     integer
	 *
	 * @since   2.4.0
	 */
	public $taxAmount;

	/**
	 * The discount amount applied on shipping
	 *
	 * @var     integer
	 *
	 * @since   2.4.0
	 */
	public $discountAmount;

	/**
	 * The shoprules applied on shipping
	 *
	 * @var     array
	 *
	 * @since   2.4.0
	 */
	protected $shoprules;

	/**
	 * The main helper class of sellacious
	 *
	 * @var    SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * The array of children objects
	 *
	 * @var     AbstractShipping[]
	 *
	 * @since   2.4.0
	 */
	protected $children;

	/**
	 * Class constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($orderId, $contextId, $ruleId = null)
	{
		$this->orderId        = $orderId;
		$this->contextId      = $contextId;
		$this->ruleId         = $ruleId;
		$this->helper         = SellaciousHelper::getInstance();
		$this->amount         = 0;
		$this->taxAmount      = 0;
		$this->discountAmount = 0;
	}

	/**
	 * Method to get context id
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getContextId()
	{
		return $this->contextId;
	}

	/**
	 * Method to calculate shipping amounts
	 *
	 * @param   Registry  $address  The shipping address
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	abstract public function recalculate($address);

	/**
	 * Method to add a child
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addChild(AbstractShipping $shipping)
	{
		$this->children[] = $shipping;
	}

	/**
	 * Method to get total shipping amount
	 *
	 * @return  float
	 *
	 * @since   2.4.0
	 */
	public function getTotal()
	{
		$total = $this->amount;

		foreach ($this->children as $shipping)
		{
			$total += $shipping->getTotal();
		}

		return $total;
	}

	/**
	 * Method to get total shipping tax amount
	 *
	 * @return  float
	 *
	 * @since   2.4.0
	 */
	public function getTaxTotal()
	{
		$totalTax = $this->taxAmount;

		foreach ($this->children as $shipping)
		{
			$totalTax += $shipping->getTaxTotal();
		}

		return $totalTax;
	}

	/**
	 * Method to get total shipping discount amount
	 *
	 * @return  float
	 *
	 * @since   2.4.0
	 */
	public function getDiscountTotal()
	{
		$totalDiscount = $this->discountAmount;

		foreach ($this->children as $shipping)
		{
			$totalDiscount += $shipping->getDiscountTotal();
		}

		return $totalDiscount;
	}

	/**
	 * Method to get shipping rule details
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getRuleDetails()
	{
		if (is_null($this->ruleId))
		{
			$shippingRules = [];

			foreach ($this->children as $shipping)
			{
				$details = $shipping->getRuleDetails();

				if (!is_null($details))
				{
					$shippingRules[$shipping->getContextId()] = $shipping->getRuleDetails();
				}
			}

			return $shippingRules;
		}
		else
		{
			if ($this->ruleId == 0)
			{
				$ruleTitle   = JText::_('COM_SELLACIOUS_CART_SHIPPING_FLAT_FEE');
				$ruleHandler = null;
				$config      = [];
			}
			else
			{
				$shippingRule = $this->helper->shippingRule->loadObject(['list.select' => 'a.*', 'id' => $this->ruleId]);
				$ruleTitle    = $shippingRule->title;
				$ruleHandler  = $shippingRule->method_name;
				$config       = $shippingRule->config;
			}

			return [
				'ruleId'      => $this->ruleId,
				'ruleTitle'   => $ruleTitle,
				'ruleHandler' => $ruleHandler,
				'serviceName' => null,
				'serviceCode' => null,
				'total'       => $this->getTotal(),
				'config'      => $config
			];
		}
	}

	/**
	 * Method to get rule ids
	 *
	 * @return  array|int
	 *
	 * @since   2.4.0
	 */
	public function getRuleIds()
	{
		if (is_null($this->ruleId))
		{
			$ruleIds = [];

			foreach ($this->children as $shipping)
			{
				$ruleIds[$shipping->getContextId()] = $shipping->getRuleIds();
			}

			return [
				'rule_ids' => $ruleIds,
				'total'    => $this->getTotal()
			];
		}
		else
		{
			return $this->ruleId;
		}
	}

	/**
	 * Method to get the shop rules applied to shipping
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getShoprules()
	{
		if (is_null($this->ruleId))
		{
			$shopRules = [];

			foreach ($this->children as $shipping)
			{
				$details = $shipping->getShoprules();

				if (!is_null($details))
				{
					$shopRules[$shipping->getContextId()] = $details;
				}
			}

			return $shopRules;
		}
		else
		{
			return $this->shoprules;
		}
	}

	/**
	 * Method to recalculate shop rules applied on shipping
	 *
	 * @param   ShippingQuote  $quote         The shipping quote
	 * @param   integer        $quantity      The items in the shipping
	 * @param   float          $purchaseValue The total purchase value of items in the shipping
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function recalculateShoprules($quote, $quantity, $purchaseValue)
	{
		$this->shoprules = $this->helper->shopRule->toShipping($quote, $quantity, $purchaseValue);

		foreach ($this->shoprules as $shopRule)
		{
			if ($shopRule->type === 'tax')
			{
				$this->taxAmount += $shopRule->change;
			}
			elseif ($shopRule->type === 'discount')
			{
				$this->discountAmount -= $shopRule->change;
			}
		}
	}
}
