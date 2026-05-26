<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sebabrata Kundu <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/** @var  stdClass[] $displayData */
$data = $displayData;

$oItems          = ArrayHelper::getValue($displayData, 'orderItems');
$shippingDetails = ArrayHelper::getValue($displayData, 'shippingDetails');
$mfrs            = ArrayHelper::getColumn($oItems, 'manufacturer_id', 'manufacturer_id');
$status          = ArrayHelper::getValue($displayData, 'status') ?: $oItems[0]->status;
$showDetails     = $status->s_title === 'shipped';
$sTitle          = isset($oItem->oi_status) ? $oItem->oi_status : $status->s_title;

$config             = ConfigHelper::getInstance('com_sellacious');
$qtyProductOverride = $config->get('product_qty_product_override', 1);
$qtyCatOverride     = $config->get('product_qty_category_override', 1);

foreach ($oItems as $oItem): ?>
	<tr>
		<td><?php echo $oItem->product_title; ?></td>
		<td>
			<?php
			$params   = new Registry($oItem->params);
			$qtyTitle = $params->get('quantity_title', JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY'));
			$qtyTitle = $qtyProductOverride || $qtyCatOverride ? ' (' . $qtyTitle . ')' : '';

			echo $oItem->quantity . $qtyTitle;
			?>
		</td>
		<?php if (count($mfrs) > 1): ?>
			<td><?php echo $oItem->manufacturer_title; ?></td>
		<?php endif; ?>
		<td><?php echo $sTitle; ?></td>
		<td class="<?php echo $showDetails ? '' : 'shipment_form_details d-none' ?>">
			<?php
			if (isset($shippingDetails[$oItem->item_uid]['method']) && strlen($shippingDetails[$oItem->item_uid]['method']) > 0)
			{
				echo $shippingDetails[$oItem->item_uid]['method'];
			}
			else
			{
				echo JText::_('COM_SELLACIOUS_NOT_AVAILABLE');
			}
			?>
		</td>
		<td class="<?php echo $showDetails ? '' : 'shipment_form_details d-none' ?>">
			<?php
			$questions = '';

			if (isset($shippingDetails[$oItem->item_uid]['forms']))
			{
				foreach ($shippingDetails[$oItem->item_uid]['forms'] as $field)
				{
					if (!$field->html)
					{
						continue;
					}

					if ($field->field_type != 'shipper')
					{
						$questions .= '<strong>' . $field->label . '</strong> ';
					}

					$questions .= $field->html . '<br>';
				}
			}

			echo $questions ?: JText::_('COM_SELLACIOUS_NOT_AVAILABLE');
			?>
		</td>
	</tr>
<?php endforeach;
