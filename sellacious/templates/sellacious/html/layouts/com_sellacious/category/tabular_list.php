<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

extract($displayData);

/**
 * Layout variables for category tabular list
 * -----------------
 * @var  stdClass[] $categories       List of categories (maximum of 10).
 * @var  integer    $total_categories Actual total number of categories.
 */

if ($categories): ?>
	<table class="table">
		<thead>
		<tr>
			<th><?php echo JText::_('COM_SELLACIOUS_TABLULAR_LIST_CATEGORIES_TITLE') ?></th>
			<th><?php echo JText::_('COM_SELLACIOUS_TABLULAR_LIST_CATEGORIES_PATH') ?></th>
		</tr>
		</thead>
		<tbody>
		<?php foreach ($categories as $category): ?>
			<tr>
				<td><?php echo $category->category_title; ?></td>
				<td><?php echo implode(' > ', $category->parents); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ($total_categories > 10): ?>
		<div class="view_more"><?php echo JText::_('COM_SELLACIOUS_TABLULAR_LIST_CATEGORIES_VIEW_MORE'); ?></div>
	<?php endif; ?>
<?php
endif;
