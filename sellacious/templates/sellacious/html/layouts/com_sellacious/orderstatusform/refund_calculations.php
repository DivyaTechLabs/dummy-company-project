<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  array $displayData */
$data = $displayData;
?>
<div class="refund_breakdown">
	<table class="w50p margin-top-5">
		<?php foreach ($data as $item): ?>
			<?php if (!empty($item['change'])): ?>
			<tr>
				<td><label><?php echo $item['title'];?></label></td>
				<td><b><?php echo $item['change'];?></b></td>
			</tr>
			<?php endif; ?>
		<?php endforeach; ?>

		<?php foreach ($data as $item): ?>
			<?php if (empty($item['change'])): ?>
				<tr><td colspan="2"><label><?php echo $item['title'];?></label></td></tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</table>
</div>
