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

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

/** @var  JLayoutFile      $this */
/** @var  stdClass         $displayData */
/** @var  Sellacious\Cart  $cart */
/** @var  array            $forms */

JHtml::_('bootstrap.loadCss');
JHtml::_('stylesheet', 'com_sellacious/fe.view.custom-attributes.css', array('relative' => true, 'version' => S_VERSION_CORE));

$cart  = $displayData->cart;
$forms = $displayData->forms;

$helper     = SellaciousHelper::getInstance();
$g_currency = $cart->getCurrency();
$c_currency = $helper->currency->current('code_3');

$shipQuotes = (array) $cart->getShipQuotes() ?: array();

if (!$cart->hasShippable())
{
	return;
}

if (count($shipQuotes) == 0)
{
	$shipTo = $cart->getShipTo();
	$state  = $shipTo->get('state_title');
	$zip    = $shipTo->get('zip');
	$addr   = $state ? $state . ', ' . $zip : $zip;

	echo '<div class="center padding-10">' . JText::sprintf('COM_SELLACIOUS_CART_NO_SHIPPING_METHOD_AVAILABLE', '<b>' . $addr . '</b>') . '</div>';

	return;
}

$cQid       = $cart->getShipQuoteId();
$rules      = ArrayHelper::getColumn($shipQuotes, 'ruleTitle', 'ruleId');
$activeRule = key($rules);
$tab        = array();
?>
<div class="ctech-wrapper custom-attributes-container">
	<form id="shipment-form" action="index.php" method="post" onsubmit="return false;" class="form-horizontal">
		<div class="tabbable tabs-left">
			<ul class="ctech-nav ctech-nav-tabs">
				<?php
				$count = 0;
				foreach ($rules as $ruleId => $ruleTitle): ?>
				<li class="ctech-nav-item"><a class="ctech-nav-link <?php echo $count == 0 ? 'ctech-active' : ''; ?>" href="#sf-tab_<?php echo $ruleId ?>" data-toggle="ctech-tab"><?php echo $ruleTitle; ?></a></li>
				<?php
				$count++;
				endforeach; ?>
			</ul>
			<div class="ctech-tab-content">
			<?php
			$ruleQuotes = ArrayHelper::pivot($shipQuotes, 'ruleId');
			$tabCount   = 0;
			foreach ($rules as $ruleId => $ruleTitle):

				$cQuotes = ArrayHelper::getValue($ruleQuotes, $ruleId); ?>
				<div class="ctech-tab-pane ctech-fade <?php echo $tabCount == 0 ? 'ctech-show ctech-active' : ''; ?>" id="sf-tab_<?php echo $ruleId ?>"><?php

					// More than one item found in pivot
					if (is_array($cQuotes)):

						?>
						<select name="shipment" class="text-left select-shipment hasSelect2 nowrap w100p" title="">
							<option value=""><?php echo JText::_('COM_SELLACIOUS_CART_ITEM_SHIPRULE_SELECT_OPTION') ?></option>
							<?php
							foreach ($cQuotes as $qKey => $quote):

								if ($quote->ruleId != $ruleId):
									continue;
								endif;

								$config             = new Registry($quote->config);
								$zero_shipping_text = $config->get('zero_shipping_text');

								$ship_sel   = $quote->id == $cQid ? 'selected' : '';
								$ship_total = $helper->currency->display($quote->total, $g_currency, $c_currency);
								$ship_label = ($quote->serviceName ?: $quote->ruleTitle) . ' (' . (abs($quote->total) < CURRENCY_PRECISION && $zero_shipping_text ? $zero_shipping_text: $ship_total) . ')';

								?><option value="<?php echo $quote->id ?>" <?php echo $ship_sel ?>><?php echo $ship_label ?></option><?php

							endforeach;
							?>
						</select>
						<?php

					// Single object found in pivot
					else:

						$quote   = $cQuotes;
						$cQuotes = array($cQuotes);

						// Earlier we had an empty tab for the rule for which has no quotes @20171026@
						echo "<input type=\"hidden\" name=\"shipment\" value=\"{$quote->id}\" class=\"select-shipment auto-select aio-disabled\" disabled=\"disabled\" />";

						$serviceName = $quote->serviceName ?: $quote->ruleTitle;
						$ship_total  = $helper->currency->display($quote->total, $g_currency, $c_currency);
						$config      = new Registry($quote->config);

						if (abs($quote->total) >= CURRENCY_PRECISION):
							$ship_label = $serviceName . ' (' . $ship_total . ')';
						else:
							$zero_shipping_text = $config->get('zero_shipping_text');
							$ship_label         = '<span class="shipping-name">' . $serviceName . '</span>' . '(' . ($zero_shipping_text ?: $ship_total) . ')';
						endif;

						echo "<h2>{$ship_label}</h2><div class='clearfix'></div>";
						echo "<p>{$config->get('description')}</p><div class='clearfix'></div>";
					endif;

					foreach ($cQuotes as $qKey => $quote):

						if ($quote->ruleId != $ruleId):
							continue;
						endif;

						/** @var  JForm  $form */
						$form    = ArrayHelper::getValue($forms, $quote->id);
						$checked = $quote->id == $cQid ? 'checked' : '';
						$active  = $quote->id == $cQid || count($cQuotes) == 1 ? 'ctech-active' : '';

						if ($quote->id == $cQid)
						{
							$activeRule = $quote->ruleId;
						}
						?>
						<div class="shipment-method-form shipment_form <?php echo $active ?>" id="shipment_form_<?php echo $quote->id ?>">

							<?php if ($form): ?>

							<div class="shipment-table">
								<?php
								$fields = $form->getFieldset();

								foreach ($fields as $field):

									if (strtolower($field->getAttribute('type')) == 'fieldgroup'): ?>
										<legend><?php echo $field->label; ?></legend><?php
									elseif ($field->hidden):
										echo $field->input;
									else:
										?>
										<div class="ctech-form-group">
											<?php if ($field->label): ?>
												<div class="ctech-col-form-label"><?php echo $field->label; ?></div>
											<?php endif; ?>
											<div class="ctech-col-form-input"><?php echo $field->input; ?></div>
											<div class="ctech-clearfix"></div>
										</div>
										<?php
									endif;

								endforeach;
								?>
							</div>

							<?php endif; ?>

						</div>
						<?php

					endforeach;

				?></div><?php
				$tabCount++;
			endforeach;
			?>
			</div>
		</div>
	</form>
</div>
<a class="gtag-checkout-shipping-next ctech-btn ctech-btn-sm ctech-btn-primary ctech-rounded-circle btn-next ctech-text-white ctech-float-right"><i class="fa fa-arrow-right"></i></a>
<style>
	#shipment-form > div .controls input[type='checkbox'] {
		margin-top: 14px;
	}
</style>
<script>
	jQuery(document).ready(function ($) {
		var $shippingform = $('#shipment-form');

		$shippingform.find('.ctech-tab-pane').find(':input').not('[disabled]').addClass('aio-disabled').attr('disabled', 'disabled');

		$shippingform.off('show.ctech-bs.tab').on('show.ctech-bs.tab', 'a[data-toggle="ctech-tab"]', function (e) {
			var d = $shippingform.find('.ctech-tab-content').find('.ctech-tab-pane');
			d.find(':input').addClass('aio-disabled').attr('disabled', 'disabled');
			if (e.target) {
				var s = $shippingform.find('.ctech-tab-content').find('.ctech-tab-pane' + $(e.target).attr('href'));
				s.find(':input').filter('.aio-disabled').removeClass('aio-disabled').removeAttr('disabled');
				if (s.find('input.select-shipment.auto-select')) {
					s.find('.shipment_form').eq(0).addClass('active');
				}
			}
		}).find('a[href="#sf-tab_<?php echo $activeRule ?>"]').trigger('show.ctech-bs.tab').click();
	});
</script>
<?php
