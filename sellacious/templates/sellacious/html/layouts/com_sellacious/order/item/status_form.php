<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Form\FormHelper;

/** @var  array $displayData */
$data = $displayData;

/** @var JForm $form */
$form = $data['form'];

foreach ($form->getFieldset() as $field)
{
	/** @var  JFormField  $field */
	$fieldType = strtolower($field->type);
	$fieldName = $field->getAttribute('name');

	if ($fieldType == 'note')
	{
		?>
		<tr class="status-form-field field-<?php echo $fieldName; ?>">
			<td class="v-top label-column" colspan="2"><?php FormHelper::renderField($field, null, array('onlyLabel' => true)); ?></td>
		</tr>
		<?php
	}
	elseif ($fieldType == 'fieldgroup')
	{
		?>
		<tr class="status-form-field field-<?php echo $fieldName; ?>">
			<td class="v-top input-column" colspan="2"><?php FormHelper::renderField($field, null, array('hiddenLabel' => true)); ?></td>
		</tr>
		<?php
	}
	else
	{
		$form->setFieldAttribute($field->fieldname, 'required', false, $field->group);
		?>
		<tr class="status-form-field field-<?php echo $fieldName; ?>">
			<td class="v-top label-column">
				<div class="form-label"><?php FormHelper::renderField($field, null, array('onlyLabel' => true)); ?></div>
			</td>
			<td class="input-column">
				<div class="form-input"><?php FormHelper::renderField($field, null, array('hiddenLabel' => true)); ?></div>
			</td>
		</tr>
		<?php
	}
}
