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
defined('_JEXEC') or die;

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');

JHtml::_('script', JPATH_SELLACIOUS . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/view.emailtemplate.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.emailtemplate.css', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var SellaciousViewEmailTemplate $this */
/** @var SellaciousModelEmailTemplate $model */
$model = $this->getModel();
$form  = $model->getEmailOptionForm();

$fields = $form->getFieldset();

?>
<div class="emailoption">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::_('COM_SELLACIOUS_TITLE_EMAILOPTION'); ?>
			</h1>
		</div>
		<div class="pull-right">
			<div class="btn-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
				<div class="btn-wrapper btn-group" id="toolbar-save">
					<button type="button" class="button-save btn btn-success btn-small btn-emailoption-save"
					        onclick="Joomla.submitbutton('emailtemplate.applyEmailOptions');">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_APPLY') ?></span>
					</button>
				</div>
				<div class="btn-wrapper btn-group" id="toolbar-save">
					<button type="button" class="button-save btn btn-success btn-small btn-emailoption-apply"
					        onclick="Joomla.submitbutton('emailtemplate.saveEmailOptions');">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_SAVE') ?></span>
					</button>
				</div>
				<div class="btn-wrapper btn-group" id="toolbar-cancel">
					<button type="button" class="button-cancel btn btn-default btn-small btn-oi-status-close"
					        onclick="window.parent && window.parent.jQuery('.iframe-drawer-close').click();">
						<i class="icon-cancel"></i>
						<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSE_DISCARD') ?></span>
					</button>
				</div>
				<div class="clearfix"></div>
			</div>
		</div>
	</div>

	<div class="clearfix"></div>
	<br>
	<div class="emailoption-form">
		<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" class="form-validate form-horizontal"
		      name="adminForm" id="adminForm" enctype="multipart/form-data">
			<article class="col-md-11">
				<table class="emailoption-form-table w100p">
					<tbody>
					<?php foreach ($fields as $field): ?>
						<tr>
							<td style="width:10%;"><?php echo $field->label; ?></td>
							<td style="width:70%;"><?php echo $field->input; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</article>
			<div class="clearfix"></div>

			<input type="hidden" name="task" value="" />
			<?php echo JHtml::_('form.token'); ?>
		</form>
	</div>
</div>
<script>
    jQuery($ => {
        if (window.parent !== window) {
			<?php if ($this->app->input->get('close') === '1'): ?>

            setTimeout(function (){
                window.parent.jQuery('.iframe-drawer-close').click();
            }, 2000);

			<?php endif; ?>
        } else {
			<?php
			$url = 'index.php?option=com_sellacious&view=emailtemplates';
			?>
            window.parent.location.href = "<?php echo $url ?>";
        }
    });
</script>
