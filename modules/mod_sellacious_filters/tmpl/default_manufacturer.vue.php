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
		<span class="toggler" @click="open=!open">
			<i v-show="!open" class="fa fa-caret-right"></i><i v-show="open" class="fa fa-caret-down"></i></span>
		<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_MANUFACTURER_NAME'); ?>

		<a v-if="limited && open" @click="showAll" class="ctech-btn show-all-btn ctech-btn-primary" href="javascript:void(0);"><?php
			echo JText::_('MOD_SELLACIOUS_FILTERS_ACTION_SHOW_ALL'); ?></a>
	</div>

	<div class="filter-element-body" v-show="open">

		<div class="filter-element-lookup">
			<input type="text" v-model="lookup" placeholder="<?php echo JText::_('MOD_SELLACIOUS_FILTERS_CHOICES_LOOKUP_HINT'); ?>"/>
		</div>

		<ul v-if="filteredItems.length">
			<li v-for="item in filteredItems" :key="item.user_id">
				<label class="list-item">
					<input type="checkbox" v-model="manufacturers" :value="item.user_id" @input="update">
					{{ item.title}}
				</label>
			</li>
		</ul>

	</div>
</div>
