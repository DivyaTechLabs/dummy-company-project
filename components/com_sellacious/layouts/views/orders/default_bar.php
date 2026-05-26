<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

/** @var SellaciousViewOrders $this */
$filters = $this->filterForm->getGroup('filter');

if (count($filters) > 0): ?>
	<div class="orders-filters ctech-float-right">
		<?php foreach ($filters as $fieldName => $field):
			echo $field->label . $field->input;
		endforeach; ?>
	</div>
	<div class="ctech-clearfix"></div><?php
endif;
