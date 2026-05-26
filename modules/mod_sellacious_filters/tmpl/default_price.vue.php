<?php
/**
 * @version     2.6.2
 * @package     Sellacious Filters Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;
?>
<div class="filter-snap-in">
	<div class="filter-title">
		<span class="toggler" @click="open=!open">
			<i v-show="!open" class="fa fa-caret-right"></i><i v-show="open" class="fa fa-caret-down"></i></span>
		<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_PRICE'); ?>
	</div>

	<div class="filter-element-body" v-show="open">
		<div class="ctech-input-group" style="padding: 4px">
			<input type="text" v-model.number="min" class="ctech-form-control"
			       placeholder="<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_PRICE_MIN'); ?>"/>
			<input type="text" v-model.number="max" class="ctech-form-control"
			       placeholder="<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_PRICE_MAX'); ?>"/>

		<button type="button" @click="update" class="ctech-btn ctech-btn-sm ctech-btn-primary">
			<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_PRICE_SUBMIT'); ?></button>
		</div>
	</div>
</div>
