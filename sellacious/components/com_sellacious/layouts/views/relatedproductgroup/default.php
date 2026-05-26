<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');

JHtml::_('script', 'com_sellacious/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var  SellaciousViewRelatedProductGroup  $this */
$id     = $this->state->get('relatedproductgroup.id', 0);
$item   = $this->item;
$layout = $this->app->input->get('layout');
?>
<div class="group-edit-form">
	<div class="box-toolbar">

		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::_('COM_SELLACIOUS_TITLE_RELATEDPRODUCTGROUP'); ?>
			</h1>
		</div>

		<div class="pull-right">
			<div class="btn-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
				<?php if ($item->get('can_edit')): ?>
				<div class="btn-wrapper btn-group" id="toolbar-apply">
					<button type="button" class="button-apply btn btn-success btn-small"
					        onclick="Joomla.submitbutton('relatedproductgroup.apply');">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JAPPLY') ?></span>
					</button>
				</div>
				<div class="btn-wrapper btn-group" id="toolbar-save">
					<button type="button" class="button-save btn btn-success btn-small"
					        onclick="Joomla.submitbutton('relatedproductgroup.save');">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_SAVE') ?></span>
					</button>
				</div>
				<?php endif; ?>
				<div class="btn-wrapper btn-group" id="toolbar-cancel">
					<button type="button" class="button-cancel btn btn-default btn-small"
					        onclick="window.parent && window.parent.jQuery('.iframe-drawer-close').click();">
						<i class="icon-cancel"></i>
						<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_CLOSE_DISCARD') ?></span>
					</button>
				</div>
				<div class="clearfix"></div>
			</div>
		</div>
	</div>

	<div class="clearfix"></div>
	<br>

	<div class="horz-edittabs">
		<?php
		$options = array('client' => 2, 'debug'  => 0,);
		echo JLayoutHelper::render('com_sellacious.view.edittabs', array('form' => $this->form), '', $options);
		?>
	</div>
</div>
<script>
    jQuery($ => {
        if (window.parent !== window) {
			<?php if ($layout === 'close' || $layout == 'apply'): ?>
            if (window.parent.document.productRelatedGroups !== undefined && window.parent.document.productRelatedGroups.length) {
                $.each(window.parent.document.productRelatedGroups, function(i, item){
					item.getGroup(<?php echo $id; ?>, function (data){
                        <?php if ($id): ?>
						item.addRow(data);
						<?php endif; ?>
					});
                });
            } else if ($(window.parent.document.getElementById('relatedproductgroupList')).length) {
                let pJoom = window.parent.Joomla;
                pJoom.renderMessages({warning: [pJoom.JText._('COM_SELLACIOUS_RELATEDPRODUCTGROUPS_VIEW_UPDATED_REFRESH')]});
            }
			<?php endif; ?>

	        <?php if ($layout === 'close'): ?>
            window.parent.jQuery('.iframe-drawer-close').click();
	        <?php endif; ?>
        } else {
            window.parent.location.href = "<?php echo 'index.php?option=com_sellacious&view=relatedproductgroups'; ?>";
        }
        document.getElementById('adminForm').onsubmit = () => Joomla.loadingLayer('show');
    });
</script>
