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
 * @var  array   $units
 * @var  bool    $disabled
 */
JHtml::_('script', 'sellacious/vue.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/vue-select.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/field.measurement.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/field.measurement.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/vue-select.css', array('version' => S_VERSION_CORE, 'relative' => true));

extract($displayData);
?>
<div class="measurement-wrapper input-group"
	 data-units="<?php echo htmlspecialchars(json_encode($units), ENT_COMPAT, 'utf-8') ?>"
		data-value="<?php echo $value ?>">

	<input type="hidden" name="<?php echo $name ?>" id="<?php echo $id ?>" :value="value">

	<input type="text" v-model.number="number"
		   class="form-control w100px pull-left" min="1" title="" placeholder="0.00" <?php echo $disabled === true ? 'disabled' : '' ?>/>

	<v-select :options="units" :value="unit" @input="setUnit" :clearable="false" <?php echo $disabled === true ? 'disabled' : '' ?>></v-select>
</div>
