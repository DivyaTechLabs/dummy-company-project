<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/** @var  SellaciousViewOrder $this */
$order                       = new Registry($this->item);
$items                       = $order->get('items');
$shippingParams              = (array) $order->get('shipping_params');
$itemisedShipping            = $order->get('shipping_rule_id') == 0;
$sellerShippingRules         = array_filter((array) $order->get('seller_shipping_rules'));
$orderParams                 = new Registry($order->get('params'));
$sellerwiseShippingInProduct = $orderParams->get('product_select_shipping', 0) == 1;

if (count($shippingParams)): ?>
	<div class="order-additional-questions">
		<h5 class="additional-info-title"><?php echo JText::_('COM_SELLACIOUS_ORDER_ADDITIONAL_INFO_SHIPPING_TITLE'); ?></h5>
		<?php
		if (count($sellerShippingRules) > 0):
			$sellerShippingRules = new Registry($sellerShippingRules);

			if ($sellerwiseShippingInProduct):
				foreach ($shippingParams as $sellerUid => $sellerItems)
				{
					foreach ($sellerItems as $itemUid => $params)
					{
						$product_name = '';
						$shippingRule = $sellerShippingRules->get($sellerUid . '.' . $itemUid);

						foreach ($items as $oi)
						{
							if ($oi->item_uid === $itemUid)
							{
								$product_name = $oi->product_title;
								break;
							}
						}
						?>
						<?php if (isset($shippingRule)): ?>
							<div>
								<small>
									<?php echo JText::sprintf('COM_SELLACIOUS_ORDER_ITEMISED_SHIPPING_QUESTION_FOR', $product_name . ' (' . $shippingRule->sellerName . ')'); ?>
								</small>
							</div>
						<?php endif; ?>
						<?php
						foreach ($params as $q):
							$fieldType           = isset($q->field_type) ? $q->field_type : '';
							$isEmptyShipperParam = $fieldType === 'shipper' && !$q->html;

							if ($isEmptyShipperParam || (!$q->html && !$q->value))
							{
								continue;
							}
						?>
							<div class="additional-param">
							<span class="additional-param-label"><?php echo $fieldType != 'shipper' ? $q->label : ''; ?></span>
							<span class="additional-param-value"><?php echo $q->html ?: $q->value; ?></span>
							</div>
						<?php
						endforeach;
					}
				}
			else:
				foreach ($shippingParams as $sellerUid => $params):
					$shippingRule = $sellerShippingRules->get($sellerUid);

					if (isset($shippingRule)): ?>
						<div><small><?php echo JText::sprintf('COM_SELLACIOUS_ORDER_ITEMISED_SHIPPING_QUESTION_FOR', $shippingRule->sellerName); ?></small></div><?php
					endif;

					foreach ($params as $q):
						$fieldType           = isset($q->field_type) ? $q->field_type : '';
						$isEmptyShipperParam = $fieldType === 'shipper' && !$q->html;

						if ($isEmptyShipperParam || (!$q->html && !$q->value))
						{
							continue;
						}
						?>
						<div class="additional-param">
							<span class="additional-param-label"><?php echo $fieldType != 'shipper' ? $q->label : ''; ?></span>
							<span class="additional-param-value"><?php echo $q->html ?: $q->value; ?></span>
						</div><?php
					endforeach;
				endforeach;
			endif;
		elseif ($order->get('shipping_rule_id')):
			foreach ($shippingParams as $q):
				$fieldType           = isset($q->field_type) ? $q->field_type : '';
				$isEmptyShipperParam = $fieldType === 'shipper' && !$q->html;

				if ($isEmptyShipperParam || (!$q->html && !$q->value))
				{
					continue;
				}
				?>
				<div class="additional-param">
					<span class="additional-param-label"><?php echo $fieldType != 'shipper' ? $q->label : ''; ?></span>
					<span class="additional-param-value"><?php echo $q->html ?: $q->value; ?></span>
				</div>
			<?php
			endforeach;
		else:
			foreach ($shippingParams as $p => $params):
				foreach ($params as $q):
					$fieldType           = isset($q->field_type) ? $q->field_type : '';
					$isEmptyShipperParam = $fieldType === 'shipper' && !$q->html;

					if ($isEmptyShipperParam || (!$q->html && !$q->value))
					{
						continue;
					}

					$product_name = '';

					foreach ($items as $oi)
					{
						if ($oi->item_uid === $p)
						{
							$product_name = $oi->product_title;
							break;
						}
					}
				?>
					<div class="additional-param">
					<span class="additional-param-label"><?php echo $fieldType != 'shipper' ? $q->label : ''; ?></span>
					<span class="additional-param-value"><?php echo $q->html ?: $q->value; ?></span>
						<?php if ($itemisedShipping): ?>
							<small class="additional-param-product-name">
								<?php echo JText::sprintf('COM_SELLACIOUS_ORDER_ITEMISED_SHIPPING_QUESTION_FOR', $product_name); ?>
							</small>
						<?php endif; ?>
					</div>
				<?php
				endforeach;
			endforeach;
		endif;
		?>
	</div>
<?php endif; ?>

