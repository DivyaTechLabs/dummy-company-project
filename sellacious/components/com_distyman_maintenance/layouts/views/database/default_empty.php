<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

$search = $this->state->get('filter.search', '');
$type   = $this->state->get('list.type', '');
?>
<tr role="row">
	<td colspan="7">
		<div style="padding: 30px 20px; border: 1px solid #dedede;">
			<h5 class="text-center">
				<?php
				if ($search === '' && $type === ''):
					echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_VIEW_NO_ITEMS_MESSAGE');
				else:
					echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_VIEW_NO_ITEMS_FILTERED_MESSAGE');
				endif;
				?>
			</h5>
		</div>
	</td>
</tr>
