<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die('Restricted access');

/** @var  array  $displayData */
extract($displayData['sellerTimings']);

$helper       = SellaciousHelper::getInstance();
$sellerParams = $displayData['sellerParams'];

$config = ConfigHelper::getInstance('com_sellacious');

$show_store_timings    = $sellerParams->get('show_store_timings', $config->get('show_store_timings', 1));
$show_delivery_timings = $sellerParams->get('show_delivery_timings', $config->get('show_delivery_timings', 1));
$show_pickup_timings   = $sellerParams->get('show_pickup_timings', $config->get('show_pickup_timings', 1));

$days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
?>
	<div class="clearfix"></div>
<?php if (!empty($displayData['availability'])): ?>
	<div class="store_availability">
		<?php echo implode(' | ', $displayData['availability']);?>
	</div>
<?php endif; ?>

<div class="clearfix"></div>
<div class="store-time">
<?php
if (!empty($timings) && $show_store_timings)
{
	?>
	<div class="seller-timings">
		<h4><?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_TIMINGS');?></h4>
		<ul>
			<?php foreach ($timings as $timing):?>
			<li><?php echo $days[$timing['week_day']] . ': ' . ($timing['full_day'] ? JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_FULL_DAY') : JFactory::getDate($timing['from_time'])->format('h:i A') . ' - ' . JFactory::getDate($timing['to_time'])->format('h:i A'));?></li>
			<?php endforeach;?>
		</ul>
	</div>
	<?php
}

if (!empty($delivery_hours) && $show_delivery_timings)
{
	?>
	<div class="seller-timings">
		<h4><?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_DELIVERY_HOURS');?></h4>
		<ul>
			<?php foreach ($delivery_hours as $delivery):?>
			<li><?php echo $days[$delivery['week_day']] . ': ' . ($delivery['full_day'] ? JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_FULL_DAY') : JFactory::getDate($delivery['from_time'])->format('h:i A') . ' - ' . JFactory::getDate($delivery['to_time'])->format('h:i A'));?></li>
			<?php endforeach;?>
		</ul>
	</div>
	<?php
}

if (!empty($pickup_hours) && $show_pickup_timings)
{
	?>
	<div class="seller-timings">
		<h4><?php echo JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_PICKUP_HOURS');?></h4>
		<ul>
			<?php foreach ($pickup_hours as $pickup):?>
			<li><?php echo $days[$pickup['week_day']] . ': ' . ($pickup['full_day'] ? JText::_('PLG_SYSTEM_SELLACIOUSDELIVERY_FULL_DAY') : JFactory::getDate($pickup['from_time'])->format('h:i A') . ' - ' . JFactory::getDate($pickup['to_time'])->format('h:i A'));?></li>
			<?php endforeach;?>
		</ul>
	</div>
	<?php
}
?>
</div>
