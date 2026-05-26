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

/** @var stdClass[] $displayData */

$helper     = SellaciousHelper::getInstance();
$shippable  = $helper->cart->getCart()->hasShippable();
$addresses  = $displayData["addresses"];
$shipping   = $displayData["shipping"];
$billing    = $displayData["billing"];
$oldBilling = $displayData["oldBilling"];
$shipData   = new stdClass();
$billData   = new stdClass();
$billTo     = false;
$shipTo     = false;

$user = JFactory::getUser();

usort($addresses, function($a, $b) use($shipping, $billing){
	if($a->id == $shipping) return -1;
	else return 1;
});

$shipCheck = ($billing == $shipping) ? "checked" : "";
?>
<div class="clearfix"></div>

<?php if ($shippable): ?>
<div class="sel_billing ctech-text-center">
	<label>
		<input type="checkbox" checked="checked" name="same_as_ship" id="same_as_ship" value="1" <?php echo $shipCheck;?>>
		<?php echo JText::_("COM_SELLACIOUSOPC_BILLING_SAME_AS_SHIPPING");?>
	</label>



</div>
<?php endif; ?>
<?php
foreach ($addresses as $i => $address)
{
	if ($address->id == $shipping)
	{
		$shipTo         = $address->ship_to;
		$address->aform = "sform";
		$body           = JLayoutHelper::render('com_sellaciousopc.user.address.aform', $address);
		$shipData       = $address;

		echo "<div class=\"shipping_address_form\">";
		echo "<div class=\"clearfix\"></div>";
		echo "<span class=\"address_name\">" . JText::_("COM_SELLACIOUSOPC_CART_SHIPPING_ADDRESS") . "</span>";

		echo $body;

		echo "</div>";
	}
	else if ($address->id == $billing)
	{
		$billTo         = $address->bill_to;
		$address->aform = "bform";
		$body           = JLayoutHelper::render('com_sellaciousopc.user.address.aform', $address);
		$billData       = $address;

		echo "<div class=\"billing_address_form\">";
		echo "<div class=\"clearfix\"></div>";
		echo "<span class=\"address_name\">" . JText::_("COM_SELLACIOUSOPC_CART_BILLING_ADDRESS") . "</span>";

		echo $body;

		echo "</div>";
	}
}

//empty shipping form
if ($shippable && (!$shipping || !$shipTo))
{
	$shipData->aform = "sform";
	$form            = JLayoutHelper::render('com_sellaciousopc.user.address.aform', $shipData);

	echo "<div class=\"shipping_address_form\">";
	echo "<div class=\"clearfix\"></div>";
	echo "<span class=\"address_name\"> " . JText::_("COM_SELLACIOUSOPC_CART_SHIPPING_ADDRESS") . "&nbsp;<i class='fa fa-flip-horizontal fa-truck'></i></span>";

	echo $form;

	echo "</div>";
}

//empty billing form and not shippable
if (!$shippable && !$billing)
{
	$billData->aform = "bform";
	$form            = JLayoutHelper::render('com_sellaciousopc.user.address.aform', $billData);

	echo "<div class=\"billing_address_form\">";
	echo "<div class=\"clearfix\"></div>";
	echo "<span class=\"address_name\">" . JText::_("COM_SELLACIOUSOPC_CART_BILLING_ADDRESS") . "</span>";

	echo $form;

	echo "</div>";
}

if ($billing == $shipping && $billing > 0)
{
	$billData = !empty($oldBilling) ? $oldBilling : new stdClass();
}

//empty billing form
if (!$billing || !$billTo || ($billing == $shipping && $billing > 0)){
	$billData->aform = "bform";
	$form            = JLayoutHelper::render('com_sellaciousopc.user.address.aform', $billData);

	echo "<div class=\"billing_address_form hidden\">";
	echo "<div class=\"clearfix\"></div>";
	echo "<span class=\"address_name\">" . JText::_("COM_SELLACIOUSOPC_CART_BILLING_ADDRESS") . "</span>";

	echo $form;

	echo "</div>";
}
