<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;
/** @var  array $tplData */

$days = SellaciousHelperSeller::DAYS_LONG;
$now  = JFactory::getDate();

foreach ($tplData as $timings)
{
	$weekDay = $timings['week_day'];
	?>
	<li>
		<div class="timing_day"><?php echo $days[$weekDay] . ': '; ?></div>
		<div class="timing_slots">
			<?php
			$dayStartTime     = JFactory::getDate($timings['from_time']);
			$nextDayStartTime = JFactory::getDate($timings['from_time'])->modify('+1 day');
			$dayEndTime       = JFactory::getDate($timings['to_time']);
			$closedTotalTime  = $nextDayStartTime->diff($dayEndTime);

			if ($timings['full_day'] || ($closedTotalTime->h == 0 && $closedTotalTime->i <= 1))
			{
				echo JText::_('COM_SELLACIOUS_FIELD_TIMINGS_FULL_DAY');
			}
			else
			{
				echo $dayStartTime->format('h:i A') . ' - ' . $dayEndTime->format('h:i A');
			}
			?>
		</div>

		<?php if (!empty($timings['slot_info'])): ?>
			<a href="#" class="slot-info-toggle"><i class="fa fa-info-circle"></i></a>
			<div class="slot-info-block ctech-d-none">
				<?php foreach ($timings['slot_info'] as $slotInfo): ?>
					<div class="slot-info-row">
						<span class="slot-info-label"><?php echo $slotInfo['label']; ?></span>
						<span class="slot-info-value"><?php echo $slotInfo['value']; ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</li>
<?php
}
