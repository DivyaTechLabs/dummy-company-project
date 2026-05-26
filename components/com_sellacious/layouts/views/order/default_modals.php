<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\Registry\Registry;

defined('_JEXEC') or die;

/** @var  SellaciousViewOrder  $this */
/** @var  stdClass[]  $tplData */
$items = $tplData;
$order = new Registry($this->item);

$order_return_available       = $order->get('order_return_available');
$order_exchange_available     = $order->get('order_exchange_available');
$order_cancellation_available = $order->get('order_cancellation_available');

foreach ($items as $oi):
	if ($oi->return_available)
	{
		echo $this->getRmaFormLayout('return', $oi);
	}

	if ($oi->exchange_available)
	{
		echo $this->getRmaFormLayout('exchange', $oi);
	}

	if ($oi->cancellation_available)
	{
		echo $this->getRmaFormLayout('cancellation', $oi);
	}
endforeach;

if (count($items) > 1 && $order_return_available)
{
	echo $this->getRmaFormLayout('return');
}

if (count($items) > 1 && $order_exchange_available)
{
	echo $this->getRmaFormLayout('exchange');
}

if (count($items) > 1 && $order_cancellation_available)
{
	echo $this->getRmaFormLayout('cancellation');
}
