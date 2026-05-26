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
			<span class="address_mobile"><i class="fa fa-mobile-alt fa-lg"></i> <?php echo $address->mobile ?></span>
		<?php endif; ?>
		<?php if ($address->company): ?>
			<span class="address_company"><?php echo $address->company ?></span>
		<?php endif; ?>
		<?php if ($address->po_box): ?>
			<span class="address_po_box"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_ADDRESS_POBOX'); ?> <?php echo $address->po_box ?></span>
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
			<span class="address_state_loc"><?php echo $helper->location->getFieldValue($address->state_loc, 'title') ?: $address->state_loc ?></span>
		<?php endif; ?>
		<?php if ($address->zip): ?>
			<span class="address_zip"> - <?php echo $address->zip ?></span>
		<?php endif; ?>
		<?php if ($address->country): ?>
			<span class="address_country"><?php echo $helper->location->getFieldValue($address->country, 'title') ?: $address->country; ?></span>
		<?php endif; ?>
	<?php endif; ?>

	<div class="cart_address_box w100p">
		<?php if (!$address->bill_to && $address->show_bt && !$address->ship_to && $address->show_st): ?>
		<div class="red"><small><?php echo JText::_('COM_SELLACIOUS_CART_ADDRESS_NO_BILLING_SHIPPING_ALLOWED') ?></small></div>
		<?php elseif (!$address->bill_to && $address->show_bt): ?>
		<div class="red"><small><?php echo JText::_('COM_SELLACIOUS_CART_ADDRESS_NO_BILLING_ALLOWED') ?></small></div>
		<?php elseif (!$address->ship_to && $address->show_st): ?>
		<div class="red"><small><?php echo JText::_('COM_SELLACIOUS_CART_ADDRESS_NO_SHIPPING_ALLOWED') ?></small></div>
		<?php endif; ?>

		<div class="cart_address_buttons">
			<?php if ($address->show_bt): ?>
				<?php if ($address->bill_to): ?>
					<button type="button" class="ctech-btn ctech-btn-sm ctech-rounded-left ctech-btn-light btn-bill-here"
						data-id="<?php echo $address->id ?>"><i class="fa fa-hand-point-up"></i> <?php
						echo JText::_('COM_SELLACIOUS_CART_ADDRESS_BTN_BILL_HERE') ?></button>
				<?php else: ?>
					<button type="button" class="ctech-btn ctech-btn-sm disabled ctech-rounded-left"><i class="fa fa-times-circle"></i> <?php
						echo JText::_('COM_SELLACIOUS_CART_ADDRESS_BTN_BILL_HERE') ?></button>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ($address->show_st): ?>
				<?php if ($address->ship_to): ?>
					<button type="button" class="ctech-btn ctech-btn-sm ctech-rounded-right ctech-btn-light btn-ship-here"
						data-id="<?php echo $address->id ?>"><i class="fa fa-hand-point-up"></i> <?php
						echo JText::_('COM_SELLACIOUS_CART_ADDRESS_BTN_SHIP_HERE') ?></button>
				<?php else: ?>
					<button type="button" class="ctech-btn ctech-btn-sm ctech-rounded-right disabled"><i class="fa fa-times-circle"></i> <?php
						echo JText::_('COM_SELLACIOUS_CART_ADDRESS_BTN_SHIP_HERE') ?></button>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</div>
