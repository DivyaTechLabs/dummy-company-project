<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\Utilities\ArrayHelper;

defined('_JEXEC') or die;

// This layout will have a select box and a single column only
/** @var  array $displayData */
extract($displayData);

$column = $columns ? reset($columns) : null;

if ($column):
	/** @var  SellaciousModelField $model */
	$model   = JModelLegacy::getInstance('Field', 'SellaciousModel');
	$context = $field->getAttribute('context');
	$fields  = $model->suggest('', null, null, array('contexts' => array($context)));

	// Add each in value as column option
	if ($value && is_array($value) && $fields)
	{
		foreach ($value as $fieldId)
		{
			if ($field = ArrayHelper::getValue($fields, $fieldId))
			{
				$column->options[] = (object) array(
					'text'   => $field->title,
					'value'  => $fieldId,
					'column' => $column->name,
				);

				// Disable each value in select drop down that are already selected
				$fields[$fieldId]->disable = true;
			}
		}
	}

	$defaultField = (object) array(
		'id'    => 0,
		'title' => JText::_('COM_SELLACIOUS_FIELD_SORTOPTIONS_SELECT'),
	);

	array_unshift($fields, $defaultField);
	?>
<div class="sff-sort-options-container sff-sort-fields row" id="<?php echo $id ?>" data-glue=",">
	<div class="sff-dropdown">
		<label class="sff-section-field">
			<select class="sff-suggest-field w100p">
				<option></option>
				<?php echo JHtml::_('select.options', $fields, 'id', 'title', 0, true); ?>
			</select>
		</label>
	</div>
	<div data-column="<?php echo $column->name ?>" class="sff-sorting">
		<?php if ($column->label): ?>
			<p class="strong text-center"><?php echo JText::_($column->label); ?></p>
		<?php endif; ?>

		<ul id="<?php echo $id ?>-<?php echo $column->name ?>"
		    class="sff-sort-options-sortable" data-sort-options-group="<?php echo $id ?>">
			<?php foreach ($column->options as $option): ?>
				<li rel="<?php echo $option->value ?>">
					<i class="fa fa-arrows"></i> &nbsp;|&nbsp; <?php echo JText::_($option->text); ?>
					<a href="#" class="sff-remove-sort-option pull-right"><i class="fa fa-trash"></i></a>
				</li>
			<?php endforeach; ?>
		</ul>

		<input type="hidden" name="<?php echo $name ?>"
		       class="sff-sort-options-input" value="<?php echo $value ? implode(',', $value) : ''; ?>">
	</div>
	</div><?php
endif;
