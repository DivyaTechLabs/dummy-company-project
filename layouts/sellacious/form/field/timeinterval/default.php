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

/**
 * @var  array  $displayData
 *
 * @var  string  $name
 * @var  string  $id
 * @var  string  $value
 * @var  string  $required
 * @var  string  $disabled
 * @var  string  $periods
 */
JHtml::_('script', 'sellacious/vue.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/vue-select.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/field.timeinterval.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/field.timeinterval.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/vue-select.css', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('JPERIOD_SECONDS');
JText::script('JPERIOD_MINUTES');
JText::script('JPERIOD_HOURS');
JText::script('JPERIOD_DAYS');
JText::script('JPERIOD_WEEKS');
JText::script('JPERIOD_MONTHS');
JText::script('JPERIOD_YEARS');

extract($displayData);

$disabled = $disabled ? 'disabled="disabled"' : '';
?>
<div class="timeinterval-wrapper input-group" data-periods="<?php echo $periods ?>" data-value="<?php echo $value ?>">

	<input type="hidden" name="<?php echo $name ?>" id="<?php echo $id ?>" :value="value">

	<input type="number" v-model="number" class="form-control w80px pull-left" <?php echo $disabled; ?> min="1" title=""/>

	<v-select :options="periods" :value="period" @input="setPeriod" :clearable="false"></v-select>

</div>
