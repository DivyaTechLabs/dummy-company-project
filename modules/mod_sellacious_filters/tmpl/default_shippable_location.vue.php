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

$searchIn = (array) $this->getCfg('location_search_in', 'country');

$parts    = array();
$language = JFactory::getLanguage();

foreach ($searchIn as $scope)
{
	$key = 'MOD_SELLACIOUS_FILTERS_CONFIG_FIELD_LOCATION_CUSTOM_SEARCH_IN_' . strtoupper($scope);

	if ($language->hasKey($key))
	{
		$parts[] = JText::_($key);
	}
}

$hint = implode(', ', $parts);
?>
<div class="filter-snap-in">
	<div class="filter-title">
		<span class="toggler" @click="open=!open">
			<i v-show="!open" class="fa fa-caret-right"></i><i v-show="open" class="fa fa-caret-down"></i></span>
		<?php echo JText::_('MOD_SELLACIOUS_FILTERS_SHOP_BY_SHIPPABLE_LOCATION'); ?>
	</div>

	<div class="filter-element-body" v-show="open">
		<div class="ctech-input-group" style="padding: 4px">
			<input type="text" v-model="keyword" @input="change" @blur="reset"
			       @keydown.down.prevent="down" @keydown.up.prevent="up" @keydown.enter.prevent="e => select()"
			       class="ctech-form-control" placeholder="<?php echo $hint ?>" autocomplete="off"/>
			<button type="button" class="ctech-btn ctech-btn-sm ctech-btn-primary"
			        @click="e => select()">&nbsp;<i class="fa fa-search"></i>&nbsp;</button>
		</div>
		<ul v-if="options.length" class="suggest-list">
			<li v-for="(item, i) in options" :key="item.id" class="suggest-option" :class="{active: i === active}" ref="choice">
				<label class="list-item" @click="select(item)">
					{{ item.value }}
				</label>
			</li>
		</ul>
	</div>
</div>
