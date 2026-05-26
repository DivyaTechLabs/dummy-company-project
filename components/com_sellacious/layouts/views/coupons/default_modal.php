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

/** @var SellaciousViewCoupons $this */
/** @var  stdClass $tplData */
$item = $tplData;
?>
<div class="ctech-modal coupon-modal" id="coupon-modal-<?php echo $item->id ?>" role="dialog" aria-hidden="true" data-backdrop="true">
	<div class="ctech-modal-dialog" role="document">
		<div class="ctech-modal-content">
			<div class="ctech-modal-header">
				<h5 class="ctech-modal-title"><?php echo $item->title; ?></h5>
				<button type="button" class="ctech-close" data-dismiss="ctech-modal" aria-label="close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="ctech-modal-body">
				<?php echo $item->description; ?>
			</div>
		</div>
	</div>
</div>
