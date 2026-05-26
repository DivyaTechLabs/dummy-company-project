<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('script', 'sellacious/vue.min.js', array('version' => 'auto', 'relative' => true));
JHtml::_('script', 'sellacious/field.emails.vue.js', array('version' => 'auto', 'relative' => true));
JHtml::_('stylesheet', 'sellacious/field.emails.css', array('version' => 'auto', 'relative' => true));

/**
 * @var  array  $displayData
 *
 * @var  string  $id
 * @var  string  $name
 * @var  array   $value
 * @var  int     $min
 * @var  int     $max
 *
 * @var  SellaciousFormFieldEmails  $field
 */
extract($displayData);
?>
<script id="<?php echo $id ?>_args" type="text/x-params"><?php
	echo json_encode(['items' => $value]);
?></script>
<div class="email-user-container" id="<?php echo $id ?>">
	<table>
		<thead>
		<tr>
			<th class="text-center"><?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_EMAIL') ?></th>
			<th class="text-center"><?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_NAME') ?></th>
			<th></th>
		</tr>
		</thead>
		<tbody>
		<tr v-for="(item, i) in items">
			<td>
				<label :for="`<?php echo $id ?>_${i}_email`" class="hidden">
					<?php echo JText::_($field->getAttribute('label')) . ': ' . JText::_('COM_SELLACIOUS_FIELD_HEADING_EMAIL') ?>
				</label>
				<input type="email"
					   :id="`<?php echo $id ?>_${i}_email`"
					   :name="item.valid ? `<?php echo $name ?>[${i}][email]` : null"
				       class="validate-field_email_user"
					   :class="{invalid: item.email !== '' && !item.valid}"
					   v-model="item.email"
					   @blur="validate(i)"
				/>
			</td>
			<td>
				<input type="text"
					   :name="item.valid ? `<?php echo $name ?>[${i}][name]` : null"
					   v-model="item.name"
				/>
			</td>
			<td style="width: 1%;">
				<button v-if="i > 0" type="button" class="btn btn-danger" @click="remove(i)"><i class="fa fa-times"></i> </button>
				<button v-else type="button" class="btn btn-success" @click="add()"><i class="fa fa-plus"></i> </button>
			</td>
		</tr>
		</tbody>
	</table>
</div>
