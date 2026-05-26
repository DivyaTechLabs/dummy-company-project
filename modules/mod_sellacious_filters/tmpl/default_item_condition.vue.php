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
		<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_ITEM_CONDITION'); ?>
	</div>

	<div class="filter-element-body" v-show="open">
		<ul v-if="items.length">
			<li v-for="item in items" :key="item.id">
				<label class="list-item">
					<input type="checkbox" v-model="values" :value="item.id" @input="update">
					{{ item.parent_id > 1 ? `${item['parent_title']} - ` : '' }}{{ item.title }}
				</label>
			</li>
		</ul>
	</div>
</div>
