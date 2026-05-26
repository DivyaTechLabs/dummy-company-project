<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

JHtml::_('script', 'com_sellacious/fe.view.categories.svelte.js', ['relative' => true, 'version' => S_VERSION_CORE]);
JHtml::_('stylesheet', 'com_sellacious/fe.view.categories.svelte.css', ['relative' => true, 'version' => S_VERSION_CORE]);
?>
<div class="product_categories">
	<div id="categories-page" class="ctech-wrapper">
		<?php /** svelte app will be loaded here, do not change "id" value */ ?>
		<?php /** See: ROOT/npm/src/categories */ ?>
	</div>
</div>
