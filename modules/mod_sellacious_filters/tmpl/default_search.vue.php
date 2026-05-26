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
	<div class="filter-search-field">
		<input type="text" name="q"  v-model.trim="value" placeholder="<?php
			echo JText::_('MOD_SELLACIOUS_FILTERS_FIELD_SEARCH_PLACEHOLDER'); ?>" title=""/>
		<button  :disabled="value === ''" onclick="this.form.submit()" class="ctech-btn ctech-btn-primary"><i class="fa fa-search"></i></button>
		<button v-if="value !== ''" @click="clear" class="ctech-btn ctech-btn-warning"> <i class="fa fa-times"></i> </button>
	</div>
</div>
