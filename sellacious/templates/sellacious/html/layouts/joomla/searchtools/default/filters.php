<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

$data = $displayData;

// Load the form filters
$filters = $data['view']->filterForm->getGroup('filter');
?>
<?php if ($filters) : ?>
	<?php foreach ($filters as $fieldName => $field) : ?>
		<?php if ($fieldName !== 'filter_search') : ?>
			<?php $dataShowOn = ''; ?>
			<?php if ($field->showon) : ?>
				<?php JHtml::_('jquery.framework'); ?>
				<?php JHtml::_('script', 'jui/cms.js', array('version' => 'auto', 'relative' => true)); ?>
				<?php $dataShowOn = " data-showon='" . json_encode(JFormHelper::parseShowOnConditions($field->showon, $field->formControl, $field->group)) . "'"; ?>
			<?php endif; ?>
			<div class="js-stools-field-filter"<?php echo $dataShowOn; ?>>
				<?php echo $field->input; ?>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>

	<?php if (!empty($filters['filter_search'])) : ?>
		<div class="btn-wrapper filter-actions">
			<button type="button" class="btn btn-default hasTooltip js-stools-btn-clear"
			        title="<?php echo JHtml::tooltipText('JSEARCH_FILTER_CLEAR'); ?>">
				<?php echo JText::_('COM_SELLACIOUS_RESET_FILTER'); ?>
			</button>
			<button type="submit" class="btn btn-default hasTooltip js-stools-btn-submit"
			        title="<?php echo JHtml::tooltipText('COM_SELLACIOUS_SUBMIT_FILTER'); ?>">
				<?php echo JText::_('COM_SELLACIOUS_SUBMIT_FILTER'); ?>
			</button>
		</div>
	<?php endif; ?>
<?php endif; ?>
