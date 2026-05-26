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

JHtml::_('script', 'com_sellacious/util.float-val.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', JPATH_SELLACIOUS . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/view.orderstatusform.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.orderstatusform.js', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var SellaciousViewOrderstatusform $this */
$item  = $this->item;
$order = $item->get('order');

$return = $this->app->input->get('return', null, 'base64');
$close  = $return ? "window.location.href = '" . base64_decode($return) . "'" : "window.parent && window.parent.jQuery('.iframe-drawer-close').click();";
?>
<div class="orderstatus">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_LOG_TITLE'); ?>
			</h1>
		</div>
		<div class="pull-right">
			<div class="btn-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
				<div class="btn-wrapper btn-group" id="toolbar-cancel">
					<button type="button" class="button-cancel btn btn-default btn-small btn-oi-status-close"
					        onclick="<?php echo $close; ?>">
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
	<div class="orderstatus-form">
		<article class="col-sm-7 col-md-7 col-lg-12">
			<?php if (!$order->order_status_edit): ?>
				<?php echo $this->loadTemplate('item'); ?>
			<?php endif; ?>
		</article>
		<div class="clearfix"></div>
		<div class="status-log-container margin-top-5"></div>
		<div class="clearfix"></div>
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
