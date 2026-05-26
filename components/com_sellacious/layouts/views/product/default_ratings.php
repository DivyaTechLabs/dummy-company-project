<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;

/** @var   SellaciousViewProduct $this */
JHtml::_('stylesheet', 'com_sellacious/util.bootstrap-progress.css', array('version' => S_VERSION_CORE, 'relative' => true));

$stats   = $this->getReviewStats();
?>
<div class="ratins-stats">
	<div class="ctech-row">
		<div class="ctech-col-12 ctech-col-sm-5 nopadd">
			<div class="ratingaverage">
				<div class="star-lg"><?php echo number_format($this->item->get('rating.rating', 0), 1); ?></div>
				<h4 class="avg-rating"><?php echo JText::plural('COM_SELLACIOUS_PRODUCT_RATING_AVERAGE_BASED_ON', $this->item->get('rating.count', 0)); ?></h4>
			</div>
		</div>
		<div class="ctech-col-12 ctech-col-sm-7 nopadd">
			<table class="rating-statistics">
				<tbody>
				<?php for ($i = 1; $i <= 5; $i++): ?>
					<?php
					$stat    = ArrayHelper::getValue($stats, $i, null);
					$count   = isset($stat->count) ? $stat->count : 0;
					$percent = isset($stat) ? ($stat->count / $stat->total * 100) : 0;
					$stars   = $i * 2;
					?>
					<tr>
						<td class="nowrap" style="width:90px;">
							<div class="rating-stars rating-stars-md star-<?php echo $stars ?>">
								<span class="star-<?php echo $stars ?> fa fa-star solid-icon"></span><span class="star-<?php echo 10 - $stars ?> fa fa-star regular-icon"></span>
								&nbsp;<span class="ctech-text-primary"><?php echo number_format($i, 1); ?></span></div>
						</td>
						<td class="nowrap rating-progress">
							<div class="progress progress-sm">
								<div class="progress">
									<div class="progress-bar" role="progressbar"
										 style="width: <?php echo $percent ?>%"></div>
								</div>
							</div>
						</td>
						<td class="nowrap" style="width:60px;"><?php echo $count; ?> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_RATINGS'); ?> </td>
					</tr>
				<?php endfor; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<div class="clearfix"></div>
