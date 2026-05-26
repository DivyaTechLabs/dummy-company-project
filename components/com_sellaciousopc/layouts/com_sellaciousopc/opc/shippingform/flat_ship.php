<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/** @var  stdClass         $displayData */
/** @var  Sellacious\Cart  $cart */
$cart  = $displayData->cart;

if ($cart->count() == 0)
{
	return;
}

$helper     = SellaciousHelper::getInstance();
$g_currency = $cart->getCurrency();
$c_currency = $helper->currency->current('code_3');

$shipName = (string) $cart->getShipping('ruleTitle');
$shipping = (float) $cart->getShipping('total');
$ship_tbd = (bool) $cart->getShipping('tbd');
?>
<h3><?php echo $shipName ?>: <?php echo $helper->currency->display($shipping, $g_currency, $c_currency); ?></h3>

<?php
