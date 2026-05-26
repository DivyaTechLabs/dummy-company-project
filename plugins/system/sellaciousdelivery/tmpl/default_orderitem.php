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

/** @var array $displayData */
$source       = $displayData['source'];
$fromDateTime = JFactory::getDate($displayData['slot_from_time']);
$toDateTime   = JFactory::getDate($displayData['slot_to_time']);
$fromTime     = $fromDateTime->format('g:i A');
$toTime       = $toDateTime->format('g:i A');
?>
<?php if (strpos($source, 'other_rates') !== false && strtotime($fromTime) == strtotime($toTime)): ?>
	<br>
	<?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_DELIVERED_BY'); ?>:
	<br>
	<strong><?php echo $fromDateTime->format('d M, Y') . ' ' . ($source == 'other_rates_hours' ? $fromTime : ''); ?></strong>
<?php else:
	$text = strtoupper($source == '' ? 'delivery' : $source); ?>
	<br>
	<?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_' . $text . '_DATE'); ?>: <strong><?php echo $fromDateTime->format('d M, Y'); ?></strong>
	<?php if (strtotime($fromTime) < strtotime($toTime)): ?>
		<br>
		<?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_' . $text . '_SLOT'); ?>: <strong><?php echo $fromTime . ' - ' . $toTime; ?></strong>
	<?php elseif (strtotime($fromTime) == strtotime($toTime)): ?>
		<br>
		<?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_' . $text . '_SLOT'); ?>: <strong><?php echo $fromTime; ?></strong>
	<?php endif; ?>
<?php endif; ?>
