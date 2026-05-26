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
<li>
	<i v-if="item.children" class="fa expand-icon" :class="open ? 'fa-chevron-down' : 'fa-chevron-right'" @click="toggle">
	</i><i v-else class="fa fa-minus expand-icon">
	</i><a :href="item.link" :class="active ? 'active strong' : ''" :title="item.label">{{ item.label }}</a>

	<ul v-if="item.children && open">
		<CategorySingle v-for="child in item.children" :key="child.id" :item="child" :limited="limited"></CategorySingle>
	</ul>
</li>

