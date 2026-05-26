<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewInventorylog $this */
?>
<hr class="thin-line">
<ul id="sparks" class="pull-right transaction-summary">
	<li></li>
	<li class="sparks-info span-0">
		<h5>
			<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_TOTAL_PRODUCTS'); ?>
			<span class="txt-color-greenDark">
				<?php echo $this->totalProducts; ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5>
			<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_TOTAL_VARIANTS'); ?>
			<span class="txt-color-greenDark">
				<?php echo $this->totalVariants; ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5>
			<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_TOTAL_LISTINGS'); ?>
			<span class="txt-color-greenDark">
				<?php echo $this->totalListings; ?>
			</span>
		</h5>
	</li>
</ul>

<div class="clearfix"></div>
<hr class="thin-line">
