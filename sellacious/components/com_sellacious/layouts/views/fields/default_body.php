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

use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\ListView\FieldParamsListTable;
use Sellacious\ListView\ListTableFactory;

/** @var  SellaciousViewFields $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

JHtml::_('stylesheet', 'com_sellacious/view.fields.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.fields.js', array('version' => S_VERSION_CORE, 'relative' => true));

$i    = $this->current_item;
$item = $this->items[$i];

$allowed   = AccessHelper::getAllowed('com_sellacious');
$canCreate = $allowed->get('field.create');
$canEdit   = $allowed->get('field.edit');
$canChange = $allowed->get('field.edit.state');
?>
<td class="nowrap center">
	<span class="btn-round"><?php echo JHtml::_('jgrid.published', $item->state, $i, 'fields.', $canChange); ?></span>
</td>
<td class="nowrap left">
	<?php echo str_repeat('<span class="gi">|&mdash;</span>', $item->level - 1) ?>
	<?php if ($canEdit) : ?>
		<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=field.edit&id=' . $item->id); ?>">
			<?php echo $this->escape($item->title); ?></a>
	<?php else : ?>
		<?php echo $this->escape($item->title); ?>
	<?php endif; ?>
	<span class="small hasTooltip tooltip-left" title="<?php echo $this->escape($item->path); ?>" data-placement="right">
	<?php if (empty($item->note)) : ?>
		<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS', $this->escape($item->alias)); ?>
	<?php else : ?>
		<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS_NOTE', $this->escape($item->alias), $this->escape($item->note)); ?>
	<?php endif; ?>
	</span>
	<?php if ($item->is_protected): ?>
		<span class="is_protected hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_FIELD_FIELD_IS_PROTECTED_DESC');?>">C</span>
	<?php endif; ?>
</td>
<?php if ($item->context == 'product'): ?>
	<td class="nowrap center">
		<?php
		if (!$item->global && isset($item->total_assigned_categories) && $item->total_assigned_categories > 0):
			$layoutData = ['categories' => $item->assigned_categories, 'total_categories' => $item->total_assigned_categories];
			$link       = JRoute::_('index.php?option=com_sellacious&view=categories&filter[type]=product/physical&filter[product_field_ids]=' . $item->id, false);
			?>
			<a class="assigned_categories" href="<?php echo $link; ?>" target="_blank"
			   title="<?php echo htmlspecialchars(JLayoutHelper::render('com_sellacious.category.tabular_list', $layoutData))?>">
				<?php echo $item->total_assigned_categories; ?>
			</a>
		<?php
		else:
			echo $item->global ? JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_TEXT_GLOBAL') : '-';
		endif; ?>
	</td>
<?php endif; ?>
<td class="nowrap center">
	<?php
	$context = JText::_('COM_SELLACIOUS_FIELD_FIELD_CONTEXT_' . strtoupper($item->context));
	echo $this->escape($context);
	?>
</td>
<td class="nowrap center">
	<?php echo $this->escape(ucwords($item->type)); ?>
</td>
<?php if ($item->context == 'shippingmethod'): ?>
	<td>
		<?php
			if ($item->type != 'fieldgroup')
			{
				$params = new Registry($item->params);
				echo JText::_('COM_SELLACIOUS_FIELD_FIELD_' . strtoupper($params->get('filled_by', 'customer')));
			}
		?>
	</td>
<?php endif; ?>
<td>
	<?php if ($item->type != 'fieldgroup'): ?>
	<span class="input-group">
		<span class="onoffswitch onoffswitch-global">
			<input type="checkbox" <?php echo $item->is_protected ? 'disabled' : ''; ?> class="onoffswitch-checkbox" id="gt<?php echo $i ?>"
				<?php echo $item->global ? ' checked ' : ' ' ?>
				   onclick="return listItemTask2('<?php echo $i ?>', 'fields.<?php
				   echo $item->global ? 'setNotGlobal' : 'setGlobal' ?>', 'cb', this.form);">
			<label class="onoffswitch-label" for="gt<?php echo $i ?>">
				<span class="onoffswitch-inner" data-swchon-text="YES" data-swchoff-text="NO"></span>
				<span class="onoffswitch-switch"></span>
			</label>
		</span>
	</span>
	<?php endif; ?>
</td>
<td>
	<?php if ($item->type != 'fieldgroup'): ?>
	<span class="input-group">
		<span class="onoffswitch onoffswitch-required">
			<input type="checkbox" class="onoffswitch-checkbox" id="rt<?php echo $i ?>"
				<?php echo $item->required == 'true' ? ' checked ' : ' ' ?>
				   onclick="return listItemTask2('<?php echo $i ?>', 'fields.<?php
				    	echo $item->required == 'true' ? 'setNotRequired' : 'setRequired' ?>', 'cb', this.form);">
			<label class="onoffswitch-label" for="rt<?php echo $i ?>">
				<span class="onoffswitch-inner" data-swchon-text="REQUIRED" data-swchoff-text="REQUIRED"></span>
				<span class="onoffswitch-switch"></span>
			</label>
		</span>
	</span>
	<?php endif; ?>
</td>
<?php if ($this->escape($this->state->get('filter.context')) == 'product'): ?>
<td>
<?php
if ($item->context == 'product' && $item->type != 'fieldgroup' && $item->type != 'editor' && $item->type != 'textarea'):
	?>
	<span class="input-group">
		<span class="onoffswitch onoffswitch-filterable">
			<input type="checkbox" class="onoffswitch-checkbox" id="ft<?php echo $i ?>"
				<?php echo $item->filterable ? ' checked ' : ' ' ?>
				   onclick="return listItemTask2('<?php echo $i ?>', 'fields.<?php
				   echo $item->filterable ? 'setNotFilterable' : 'setFilterable' ?>', 'cb', this.form);">
			<label class="onoffswitch-label" for="ft<?php echo $i ?>">
				<span class="onoffswitch-inner" data-swchon-text="FILTERABLE" data-swchoff-text="FILTERABLE"></span>
				<span class="onoffswitch-switch"></span>
			</label>
		</span>
	</span><?php
endif;
?>
</td>
<td>
    <?php
    if ($item->context == 'product' && $item->type != 'fieldgroup' && $item->type != 'editor' && $item->type != 'textarea'):
		$sortable = isset($item->sortable) && $item->sortable;
        ?>
            <span class="input-group">
                <span class="onoffswitch onoffswitch-sortable">
                    <input type="checkbox" class="onoffswitch-checkbox" id="st<?php echo $i ?>"
                        <?php echo $sortable ? ' checked' : ' ' ?>
                           onclick="return listItemTask2('<?php echo $i ?>', 'fields.<?php
                           echo $sortable ? 'setNotSortable' : 'setSortable' ?>', 'cb', this.form);">
                    <label class="onoffswitch-label" for="st<?php echo $i ?>">
                        <span class="onoffswitch-inner" data-swchon-text="SORTABLE" data-swchoff-text="SORTABLE"></span>
                        <span class="onoffswitch-switch"></span>
                    </label>
                </span>
            </span>
        <?php
    endif;
    ?>
</td>
<td>
<?php
if ($item->context == 'product' && $item->type != 'fieldgroup'):
	?>
	<span class="input-group">
		<span class="onoffswitch onoffswitch-unique">
			<input type="checkbox" class="onoffswitch-checkbox" id="ut<?php echo $i ?>"
				<?php echo $item->unique_within_context ? ' checked ' : ' ' ?>
				   onclick="return listItemTask2('<?php echo $i ?>', 'fields.<?php
				   echo $item->unique_within_context ? 'setNotUnique' : 'setUnique' ?>', 'cb', this.form);">
			<label class="onoffswitch-label" for="ut<?php echo $i ?>">
				<span class="onoffswitch-inner" data-swchon-text="UNIQUE" data-swchoff-text="UNIQUE"></span>
				<span class="onoffswitch-switch"></span>
			</label>
		</span>
	</span><?php
endif;
?>
</td>
<?php
	/** @var FieldParamsListTable $paramElements */
	$paramElements = ListTableFactory::getInstance('field_params');

	echo $paramElements->renderCells($item);
?>
<?php endif; ?>
