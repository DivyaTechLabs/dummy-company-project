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
?>
<div class="orderstatus">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_TITLE'); ?>
			</h1>
		</div>
		<div class="pull-right">
			<div class="btn-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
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
	<div class="alert alert-warning fade in">
		<div>
			<i class="fa-fw fa fa-warning"></i>&nbsp;
			<strong>Warning</strong>&nbsp;
			<?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ID_MISSING_CLOSE_WINDOW'); ?>
		</div>
	</div>
</div>
<script>
    jQuery($ => {
        if (window.parent !== window) {
			<?php if ($this->app->input->get('layout') === 'close'): ?>
            window.parent.jQuery('.iframe-drawer-close').click();
			<?php endif; ?>
        } else {
			<?php
			$url = 'index.php?option=com_sellacious&view=orders';
			?>
            window.parent.location.href = "<?php echo $url ?>";
        }
    });
</script>
