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
use Sellacious\UOM\UnitHelper;
use PhpUnitConversion\UnitType;

defined('_JEXEC') or die;

/** @var SellaciousViewProduct $this */
$length = UnitHelper::parse($this->item->get('length'), UnitType::LENGTH);
$width  = UnitHelper::parse($this->item->get('width'), UnitType::LENGTH);
$height = UnitHelper::parse($this->item->get('height'), UnitType::LENGTH);
$weight = UnitHelper::parse($this->item->get('weight'), UnitType::MASS);

if ($length->getValue() > 0 || $width->getValue() > 0 || $height->getValue() > 0 || $weight->getValue() > 0): ?>
	<br>
	<hr class="isolate"/>
	<div class="sell-infobox">
		<h5 class="ctech-center"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_PHYSICAL_DIMENSIONS'); ?></h5>
		<div class="dimensions-table-container">
			<table class="ctech-table ctech-table-bordered tbl-physical-dimensions">
				<tbody>
				<?php if ($length->getValue() > 0): ?>
					<tr>
						<th style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_PHYSICAL_DIMENSIONS_LENGTH_LABEL'); ?></th>
						<td><?php echo $length->format(2); ?></td>
					</tr>
				<?php endif; ?>
				<?php if ($width->getValue() > 0): ?>
					<tr>
						<th style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_PHYSICAL_DIMENSIONS_WIDTH_LABEL'); ?></th>
						<td><?php echo $width->format(2); ?></td>
					</tr>
				<?php endif; ?>
				<?php if ($height->getValue() > 0): ?>
					<tr>
						<th style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_PHYSICAL_DIMENSIONS_HEIGHT_LABEL'); ?></th>
						<td><?php echo $height->format(2); ?></td>
					</tr>
				<?php endif; ?>
				<?php if ($weight->getValue() > 0): ?>
					<tr>
						<th style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_PHYSICAL_DIMENSIONS_WEIGHT_LABEL'); ?></th>
						<td><?php echo $weight->format(2); ?></td>
					</tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
<?php
endif;

