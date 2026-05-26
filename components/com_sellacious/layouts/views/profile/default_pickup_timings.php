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

use Sellacious\Config\ConfigHelper;

/** @var  \Joomla\Registry\Registry  $registry */
$registry      = $this->registry;
$days          = SellaciousHelperSeller::DAYS_LONG;
$now           = JFactory::getDate();
$weekDayNow    = $this->helper->core->getWeekDay($now);
$pickupTimings = $registry->get('seller.seller_timings.pickup_hours');
$msgUndefined  = JText::_('COM_SELLACIOUS_PROFILE_VALUE_NOT_FOUND');

$config       = ConfigHelper::getInstance('com_sellacious');
$availability = $config->get('enable_pickup_availability', 1);
$timings      = $config->get('enable_pickup_timings', 1);

if ($this->getShowOption('seller.pickup_timings') && ($availability || $timings))
{
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_pickup_timings', JText::_('COM_SELLACIOUS_USER_FIELDSET_PICKUP_TIMINGS'), 'profile_tabs');
	?>
	<fieldset class="w100p users_profile_pickup_timing user-profile-info">
		<div class="profile-timing-container">
            <?php if ($availability): ?>
				<div class="ctech-form-group">
					<div class="ctech-col-form-label">
						<label><?php echo JText::_('COM_SELLACIOUS_CONFIG_TIMINGS_SHOW_PICKUP_AVAILABILITY_LABEL'); ?></label>
					</div>
					<div class="ctech-col-form-value">
						<?php echo $registry->get('seller.params.show_pickup_availability') == '1' ? 'Yes' : 'No'; ?>
					</div>
					<div class="clearfix"></div>
				</div>
			<?php endif;
			if ($timings): ?>
				<div class="ctech-form-group">
					<div class="ctech-col-form-label">
						<label><?php echo JText::_('COM_SELLACIOUS_CONFIG_TIMINGS_SHOW_PICKUP_TIMINGS_LABEL'); ?></label>
					</div>
					<div class="ctech-col-form-value">
						<?php echo $registry->get('seller.params.show_pickup_timings') == '1' ? 'Yes' : 'No'; ?>
					</div>
					<div class="clearfix"></div>
				</div>
				<div class="ctech-form-group">
					<div class="seller-timings">
						<h6><span><?php echo JText::_('COM_SELLACIOUS_USER_FIELDSET_PICKUP_TIMINGS'); ?></span></h6>
						<ul>
							<?php echo $pickupTimings ? $this->loadTemplate('timings_slots', $pickupTimings) : $msgUndefined; ?>
						</ul>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</fieldset>
	<?php echo JHtml::_('ctechBootstrap.endTab');
}
