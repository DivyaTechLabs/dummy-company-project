<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Timeline\TimelineEvent;

/** @var TimelineEvent $displayData */
$event = $displayData;
$ts    = $event->getEventDate();
$resp  = $event->getResponseJson();
?>
<li class="tl-item">
	<?php switch ($event->getStatus()):
		case $event::EVENT_STATUS_INITIATED: ?>
			<div class="marker event-init">
				<i class="fa fa-warning"></i>
			</div>
		<?php break; ?>
		<?php case $event::EVENT_STATUS_SUCCESS: ?>
		<?php case $event::EVENT_STATUS_APPROVED: ?>
			<div class="marker event-success">
				<i class="fa fa-check"></i>
			</div>
		<?php break; ?>
		<?php case $event::EVENT_STATUS_FAILED: ?>
		<?php case $event::EVENT_STATUS_DECLINED: ?>
			<div class="marker event-failed">
				<i class="fa fa-remove"></i>
			</div>
		<?php break; ?>
	<?php endswitch; ?>
	<div class="timestamp">
		<?php echo $ts->format('jS F Y'); ?><br> <?php echo $ts->format('H:i A'); ?>
	</div>
	<a href="#" class="<?php echo $resp ? 'item-info has-resp hasTooltip' : 'item-info readonly'; ?>"
	   data-event_id="<?php echo $event->getEventId(); ?>"
	   title="<?php echo $resp ? JText::_('COM_SELLACIOUS_TIMELINE_VIEW_RESPONSE_TIP') : ''; ?>">
		<div class="item-title">
			<?php echo $event->getTitle(); ?>
			<?php if ($resp): ?>
				<i class="fa fa-info-circle"></i>
			<?php endif; ?>
		</div>
		<div class="item-detail"><?php echo $event->getDescription(); ?></div>
	</a>
	<div class="clearfix"></div>
</li>
