<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewOrderItems $this */

$fulfilmentStatuses  = $this->escape($this->state->get('com_sellacious.orderitems.fulfilment_statuses'));
$listOrder           = $this->escape($this->state->get('list.ordering'));
$listDirn            = $this->escape($this->state->get('list.direction'));
$listColumns         = $this->list_columns;

$model      = SellaciousModel::getInstance('Orders', 'SellaciousModel');
$c_state    = $model->getState('list.currency', 'current');
$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $this->helper->currency->getGlobal('code_3'));

$config = ConfigHelper::getInstance('com_sellacious');
$canDo  = AccessHelper::getAllowed('com_sellacious');

$canChangeStatus     = $canDo->some(array('order.item.edit.status', 'order.item.edit.status.own'));
$qtyProductOverride  = $config->get('product_qty_product_override', 1);
$qtyCatOverride      = $config->get('product_qty_category_override', 1);
$show_product_detail = $config->get('product_detail_page', 0);

foreach ($this->items as $i => $oi)
{
	$p_code      = $this->helper->product->getCode($oi->product_id, $oi->variant_id, $oi->seller_uid);
	$p_url       = JRoute::_('../index.php?option=com_sellacious&view=product&p=' . $p_code);
	$seller_name = $oi->seller_company ? $oi->seller_company : "[$oi->seller_name]";

	if ($this->helper->seller->is($oi->seller_uid, true))
	{
		$icon = '<span><i class="fa fa-check txt-color-blue hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_SELLER_VISIBLE_TIP') . '"></i></span>';
	}
	else
	{
		$icon = '<span><i class="fa fa-times txt-color-orange hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_SELLER_HIDDEN_TIP') . '"></i></span>';
	}

	$seller_name  = $icon . $seller_name;
	$last_updated = isset($oi->last_updated) ? $oi->last_updated : null;
	$qtyTitle     = $qtyProductOverride || $qtyCatOverride ? $oi->quantity_title : '';
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					value="<?php echo $oi->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo $canChangeStatus ? '' : ' disabled="disabled"' ?> />
				<span></span>
			</label>
		</td>
		<?php if (in_array('product_title', $listColumns)): ?>
		<td class="nowrap text-center">
			<?php echo $oi->package_items ? JText::_('COM_SELLACIOUS_CART_PACKAGE_ITEM_LABEL') : ''; ?>
			<?php if ($show_product_detail == 0): ?>
				<span class="product_title">
					<?php echo $this->escape($oi->title) . ($oi->local_sku ? '(' . JText::_('COM_SELLACIOUS_ORDER_ITEM_SKU') . $oi->local_sku . ')' : ''); ?>
				</span>
			<?php else: ?>
				<a target="_blank" href="<?php echo $p_url ?>" class="product_title">
					<?php echo $this->escape($oi->title) . ($oi->local_sku ? '(' . JText::_('COM_SELLACIOUS_ORDER_ITEM_SKU') . $oi->local_sku . ')' : ''); ?>
				</a>
			<?php endif; ?>


			<?php if ($oi->package_items): ?>
				<hr class="thin-line">
				<ol class="package-items">
					<?php
					foreach ($oi->package_items as $pkg_item):
						$url = JRoute::_('../index.php?option=com_sellacious&view=product&p=' . $pkg_item->code);
						$pk_sku = trim(sprintf('%s-%s', $pkg_item->product_sku, $pkg_item->variant_sku), '- ')
						?>
						<li>
							<a class="dark-link-off" href="<?php echo $url ?>"><?php
							echo $pkg_item->product_title ?> <?php echo $pkg_item->variant_title ?>
							<?php echo $pk_sku ? '(' . $pk_sku . ')' : ''; ?></a>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</td>
		<?php endif; ?>
		<?php if (!$this->only_electronic && in_array('listing_type', $listColumns)): ?>
		<td class="nowrap text-center">
			<?php echo $oi->product_listing_type ?>
		</td>
		<?php endif; ?>
		<?php if(in_array('seller', $listColumns)): ?>
			<td class="nowrap text-center">
				<?php echo $seller_name ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('manufacturer', $listColumns)): ?>
			<td class="nowrap text-center">
				<?php echo $oi->manufacturer_title ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('quantity', $listColumns)): ?>
			<td class="nowrap text-center">
				<?php echo $oi->quantity . $qtyTitle ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('status', $listColumns)): ?>
			<td class="nowrap text-center">
				<span class="oi-status"><?php echo $oi->status->s_title ? $oi->status->s_title : 'NA'; ?> </span>
			</td>
		<?php endif; ?>
		<?php if (in_array('fulfil_now', $listColumns)): ?>
			<td class="nowrap text-center">
				<?php if(!is_null($last_updated) && $this->allow_status_edit): ?>
					<?php
					$nextStatus = $oi->status->s_allow_change_to ? json_decode($oi->status->s_allow_change_to) : array();
					$nextStatus = array_values(array_intersect($nextStatus, explode('.', $fulfilmentStatuses)));
					$toolTipTxt = $last_updated <= 1 ? JText::_('COM_SELLACIOUS_ORDER_TOOLTIP_DAY_LABEL') : JText::_('COM_SELLACIOUS_ORDER_TOOLTIP_DAYS_LABEL');
					$btnLabel   = 'COM_SELLACIOUS_ORDER_ITEM_FULFIL_NOW_' . strtoupper($oi->product_type) . '_BUTTON_LABEL';
					?>
					<button type="button" id="fulfil-now-btn" class="btn btn-primary btn-small hasTooltip"
							title="<?php echo JText::sprintf('COM_SELLACIOUS_ORDER_ITEM_FULFIL_NOW_BUTTON_TOOLTIP', $last_updated, $toolTipTxt); ?>"
							data-next-status-id="<?php echo isset($nextStatus[0]) ? $nextStatus[0] : ''; ?>"
							data-cid="cb<?php echo $i ?>">
						<?php echo JText::_($btnLabel) ?>
					</button>
				<?php endif; ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('list_price', $listColumns)): ?>
			<td class="nowrap text-center amount-cell text-italic">
				<?php echo $this->helper->currency->display($oi->list_price, $this->order->order_currency, $c_currency); ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('sales_price', $listColumns)): ?>
			<td class="nowrap text-center amount-cell text-italic">
				<?php echo $this->helper->currency->display($oi->basic_price, $this->order->order_currency, $c_currency); ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('shipping_rule', $listColumns)): ?>
			<td class="nowrap text-center">
				<?php echo $oi->shipping_rule; ?><br>
				<?php echo $oi->shipping_service; ?>

				<?php if ($oi->label_supported && $oi->shipment_label_path): ?>
					<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $oi->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
				<?php endif; ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('shipping_cost', $listColumns)): ?>
			<td class="nowrap text-center amount-cell">
				<?php
				if ($oi->shipping_free):
					echo JText::_('COM_SELLACIOUS_ORDER_SHIPPING_COST_FREE');
				else:
					echo $this->helper->currency->display($oi->shipping_amount, $this->order->order_currency, $c_currency);
				endif;
				?>
			</td>
		<?php endif; ?>
		<?php if(in_array('tax_amount', $listColumns)): ?>
			<td class="nowrap text-center amount-cell text-italic">
				<?php echo $this->helper->currency->display($oi->tax_amount, $this->order->order_currency, $c_currency); ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('discount_amount', $listColumns)): ?>
			<td class="nowrap text-center amount-cell text-italic">
				<?php echo $this->helper->currency->display($oi->discount_amount, $this->order->order_currency, $c_currency); ?>
			</td>
		<?php endif; ?>
		<?php if(in_array('grand_total', $listColumns)): ?>
			<td class="nowrap text-center amount-cell">
				<?php echo $this->helper->currency->display($oi->subtotal_with_shipping, $this->order->order_currency, $c_currency, null, 2); ?>
			</td>
		<?php endif; ?>
	</tr>
	<?php
}
