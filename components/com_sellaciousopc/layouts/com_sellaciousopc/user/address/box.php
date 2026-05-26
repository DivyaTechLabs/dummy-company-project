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

/** @var  stdClass  $displayData */
$address = $displayData;
$helper  = SellaciousHelper::getInstance();
$html    = $helper->addressPreset->getFormatHtml($address, true);
?>
<div class="address-content">
	<?php if ($html):
		echo $html;
	else: ?>
		<span class="address_name"><?php echo $address->name ?></span>
	    <?php if ($address->mobile): ?>
	        <span class="address_mobile"><i class="fa fa-phone-square "></i> <?php echo $address->mobile ?></span>
	    <?php endif; ?>
	    <?php if ($address->company): ?>
	        <span class="address_company has-comma"><?php echo $address->company ?></span>
	    <?php endif; ?>
	    <?php if ($address->po_box): ?>
	        <span class="address_po_box has-comma"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_ADDRESS_POBOX'); ?> <?php echo $address->po_box ?></span>
	    <?php endif; ?>
	    <?php if ($address->address): ?>
	        <span class="address_address has-comma"><?php echo $address->address ?></span>
	    <?php endif; ?>
	    <?php if ($address->landmark): ?>
	        <span class="address_landmark has-comma"><?php echo $address->landmark ?></span>
	    <?php endif; ?>
	    <?php if ($address->district): ?>
			<span class="address_district has-comma"><?php echo $helper->location->getFieldValue($address->district, 'title') ?: $address->district ?></span>
	    <?php endif; ?>
	    <?php if ($address->state_loc): ?>
			<span class="address_state_loc has-comma"><?php echo $helper->location->getFieldValue($address->state_loc, 'title') ?: $address->state_loc ?></span>
	    <?php endif; ?>
	    <?php if ($address->zip): ?>
	        <span class="address_zip has"> - <?php echo $address->zip ?></span>
	    <?php endif; ?>
	    <?php if ($address->country): ?>
			<span class="address_country"><?php echo $helper->location->getFieldValue($address->country, 'title') ?: $address->country; ?></span>
	    <?php endif; ?>
    <?php endif; ?>

	<div class="cart_address_box w100p">
		<?php if (!$address->bill_to && $address->show_bt && !$address->ship_to && $address->show_st): ?>
		<div class="red"><small><?php echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_NO_BILLING_SHIPPING_ALLOWED') ?></small></div>
		<?php elseif (!$address->bill_to && $address->show_bt): ?>
		<div class="red"><small><?php echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_NO_BILLING_ALLOWED') ?></small></div>
		<?php elseif (!$address->ship_to && $address->show_st): ?>
		<div class="red"><small><?php echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_NO_SHIPPING_ALLOWED') ?></small></div>
		<?php endif; ?>

        <div class="btn-ui-box btn-ui cat-btn-group">
			<?php if ($address->show_bt): ?>
				<?php if ($address->bill_to): ?>
					<button type="button" class="ctech-btn ctech-btn-sm btn-bill-here"
							data-id="<?php echo $address->id ?>"> <?php
						echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_BTN_BILL_HERE') ?>
                    </button>
				<?php else: ?>
					<button type="button" class="ctech-btn btn-sm disabled">
                        <?php echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_BTN_BILL_HERE') ?></button>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ($address->show_st): ?>
				<?php if ($address->ship_to): ?>
					<button type="button" class="ctech-btn btn-ship-here"
							data-id="<?php echo $address->id ?>"><?php
						echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_BTN_SHIP_HERE') ?></button>
				<?php else: ?>
					<button type="button" class="ctech-btn btn-small disabled"><?php
						echo JText::_('COM_SELLACIOUSOPC_CART_ADDRESS_BTN_SHIP_HERE') ?></button>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</div>
