<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var SellaciousViewShoprules $this */
$filters = $this->filterForm->getGroup('filter');

if ($filters): ?>
	<div class="shoprule-filters ctech-float-right"><?php
		foreach ($filters as $fieldName => $field):
			echo $field->input;
		endforeach; ?>
	</div>
	<div class="ctech-clearfix"></div><?php
endif;
