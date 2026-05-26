<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/** @var SellaciousViewOrderItems $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');

JHtml::_('stylesheet', 'com_sellacious/view.orders.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', JPATH_SELLACIOUS . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE, 'relative' => false));

$tOptions            = array('view' => $this, 'options' => array('filtersHidden' => true));
$toolbar             = JLayoutHelper::render('joomla.searchtools.default', $tOptions);
$listOrder           = $this->escape($this->state->get('list.ordering'));
$listDirn            = $this->escape($this->state->get('list.direction'));
$fulfilmentStatuses  = $this->escape($this->state->get('com_sellacious.orderitems.fulfilment_statuses'));

JText::script('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST');
JText::script('COM_SELLACIOUS_ORDER_RESTORE_STOCK_CONFIRM');
?>
<form action="<?php echo JUri::getInstance()->toString(array('path', 'query', 'fragment')); ?>"
      method="post" name="adminForm" id="adminForm" class="form-horizontal">
	<div class="order-items-form">
		<div class="box-toolbar">

			<div class="pull-left">
				<h1 class="page-title margin-bottom-10">
					<span class="fa fa-lg fa-file"></span>
					<?php echo JText::sprintf('COM_SELLACIOUS_TITLE_ORDER_ITEMS', $this->order->order_number); ?>
				</h1>
			</div>
			<div class="pull-right">
				<div class="btn-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
					<?php if ($this->allow_status_edit): ?>
					<div class="btn-wrapper btn-group" id="toolbar-save">
						<button type="button" class="button-save btn btn-success btn-small"
						        onclick="if (document.adminForm.boxchecked.value == 0) { alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST')); } else { Joomla.submitbutton('orderitems.changeStatus'); }">
							<i class="fa fa-pencil"></i>
							<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_ORDER_ITEMS_CHANGE_STATUS') ?></span>
						</button>
					</div>
					<div class="btn-wrapper btn-group" id="toolbar-view-log">
						<button type="button" class="button-view-log btn btn-success btn-small"
						        onclick="if (document.adminForm.boxchecked.value == 0) { alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST')); } else { Joomla.submitbutton('orderitems.viewStatusLog'); }">
							<i class="fa fa-table"></i>
							<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_ORDER_ITEMS_VIEW_STATUS_LOG') ?></span>
						</button>
					</div>
					<?php endif; ?>

					<?php if ($this->order->test_mode && $this->order->params->get('test_mode.stock_handling', 1) && (in_array('restore_stock_button', $this->list_columns))): ?>
						<div class="btn-wrapper btn-group" id="toolbar-restore-stock">
							<button type="button" class="button-save btn btn-primary btn-small"
							        onclick="if (document.adminForm.boxchecked.value == 0) { alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST')); } else { if (!confirm(Joomla.JText._('COM_SELLACIOUS_ORDER_RESTORE_STOCK_CONFIRM'))) { return false; } Joomla.submitbutton('orderitems.restoreStock'); }">
								<i class="fa fa-cart-arrow-down"></i>
								<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_ORDER_ITEMS_RESTORE_STOCK') ?></span>
							</button>
						</div>
					<?php endif; ?>

					<div class="btn-wrapper btn-group" id="toolbar-cancel">
						<button type="button" class="button-cancel btn btn-default btn-small"
							onclick="window.parent && window.parent.jQuery('.iframe-drawer-close').click();">
							<i class="icon-cancel"></i>
							<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_CLOSE') ?></span>
						</button>
					</div>
					<div class="clearfix"></div>
				</div>
			</div>

		</div>
		<div class="clearfix"></div>
		<br>
	</div>

	<div class="search-filter-offcanvas">
		<?php echo $toolbar; ?>
	</div>

	<div class="clearfix"></div>

	<?php if (count($this->items) > 0): ?>
		<div id="component-inner-container">
			<div class="table-responsive">
				<table id="orderItemList" class="w100p table table-striped table-bordered table-hover">
					<thead>
					<?php echo $this->loadTemplate('head'); ?>
					</thead>
					<tbody>
					<?php echo $this->loadTemplate('body'); ?>
					</tbody>
					<tfoot>
					<?php echo $this->loadTemplate('foot'); ?>
					</tfoot>
				</table>
			</div>
		</div>
	<?php else: ?>
	<?php $this->app->enqueueMessage(JText::_('COM_SELLACIOUS_ORDER_ITEMS_VIEW_NO_RECORD_FOUND'), 'warning'); ?>
	<?php endif; ?>
	<input type="hidden" name="order_id" value="<?php echo $this->order->id; ?>"/>
	<input type="hidden" name="task" value=""/>
	<input type="hidden" name="fulfilment_statuses" value="<?php echo $fulfilmentStatuses ?>"/>
	<input type="hidden" name="next_status_id" value=""/>
	<input type="hidden" name="boxchecked" value="0"/>
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>"/>
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>"/>
	<?php echo JHtml::_('form.token'); ?>
</form>
<script>
	Joomla.submitbutton = function (task) {
		Joomla.submitform(task);
	}
	jQuery($ => {
		$(document).ready(function () {
			$('select').select2();

			$(document).on('click', '#fulfil-now-btn', function () {
				let nxtStatusId = $(this).data('next-status-id');
				let cid = $(this).data('cid');

				$('input[name=next_status_id]').val(nxtStatusId);

				Joomla.listItemTask(cid, 'orderitems.changeStatus');
			})
		});

		if (window.parent !== window) {
			<?php if ($this->app->input->get('layout') === 'close'): ?>
            setTimeout(function () {
                window.parent.location.reload();
            }, 3000);
			<?php endif; ?>
		} else {
			<?php
			$url = 'index.php?option=com_sellacious&view=orders';
			?>
			window.parent.location.href = "<?php echo $url ?>";
		}
		document.getElementById('adminForm').onsubmit = () => Joomla.loadingLayer('show');
	});
</script>
