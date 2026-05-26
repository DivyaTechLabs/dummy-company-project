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
<div class="filter-snap-in" v-if="items.length">

	<div class="filter-title">
		<span class="toggler" @click="open = !open">
			<i v-show="!open" class="fa fa-caret-right"></i><i v-show="open" class="fa fa-caret-down"></i></span>
		{{ field.title }}&nbsp;

		<a v-if="limited && open && field.filter_type !='slider'" @click="showAll" class="ctech-btn show-all-btn ctech-btn-primary" href="javascript:void(0);"><?php
			echo JText::_('MOD_SELLACIOUS_FILTERS_ACTION_SHOW_ALL'); ?></a>
	</div>

	<div class="filter-element-body" v-if="field.filter_type=='checkboxes'" v-show="open">
		<div class="filter-element-lookup">
			<input type="text" v-model="lookup" placeholder="<?php echo JText::_('MOD_SELLACIOUS_FILTERS_CHOICES_LOOKUP_HINT'); ?>"/>
		</div>

		<ul v-if="filteredItems.length">
			<li v-for="item in filteredItems" :key="item.value">
				<label class="list-item" :class="item.disabled ? 'disabled' : ''">
					<input type="checkbox" v-model="values" :value="item.value" :disabled="item.disabled" @input="update">
					<span :is="field.component" :field="field" :item="item">{{ item.label | formatItemValue(field) }}</span>
				</label>
			</li>
		</ul>
	</div>
	<div class="filter-element-body" v-if="field.filter_type=='slider'" v-show="open">
		<vue-slider-wrapper
			:field_id="field.id"
			:range_interval="field.slider_step"
			:options="filteredValues"
			:params='field.params'
			@updateRangeValues="updateRangeValues">
		</vue-slider-wrapper>
	</div>
</div>
