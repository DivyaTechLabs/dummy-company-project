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

use Sellacious\Config\ConfigHelper;

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.calendar');
JHtml::_('behavior.colorpicker');

JHtml::_('script', 'sellacious/field.uploader.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/field.uploader.css', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('script', 'com_sellacious/util.float-val.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', JPATH_SELLACIOUS . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/field.location.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.orderstatusform.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.render-messages.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.orderstatusform.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
JText::script('COM_SELLACIOUS_ORDERS_STATUS_NOTES_MISSING');
JText::script('COM_SELLACIOUS_ORDERS_STATUS_REFUNDED_AMOUNT_EXCEEDS_ERROR');
JText::script('COM_SELLACIOUS_ORDERS_STATUS_REFUNDED_AMOUNT_EXCEEDS_ERROR');
JText::script('COM_SELLACIOUS_ORDER_STATUSFORM_REFRESH_ORDERS_VIEW');
JText::script('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSING_WINDOW');
JText::script('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSE_AND_REFRESH');

/** @var SellaciousViewOrderstatusform $this */
$item               = $this->item;
$order              = $item->get('order');
$shippedStatuses    = $this->shippedStatuses;
$document           = JFactory::getDocument();
$config             = ConfigHelper::getInstance('com_sellacious');
$showListItemDrawer = $config->get('order_view_settings.badge_click_action', '1');

$document->addScriptOptions('shippedStatuses', $shippedStatuses);

if ($item->get('is_return') || $item->get('is_exchange') || $item->get('is_cancellation')):
	echo $this->loadTemplate('rma');
else:
	$return = $this->app->input->get('return', null, 'base64');
	$sClass = $order->order_status_edit ? 'btn-order-status-save' : 'btn-oi-status-save';
	$aClass = $order->order_status_edit ? 'btn-order-status-apply' : 'btn-oi-status-apply';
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
			<div class="btn-toolbar osf-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
				<?php if (!$item->get('is_return') && !$item->get('is_exchange')): ?>
				<div class="btn-wrapper btn-group" id="toolbar-apply">
					<button type="button" class="button-save btn btn-success btn-small <?php echo $aClass; ?>">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_APPLY') ?></span>
					</button>
				</div>
				<div class="btn-wrapper btn-group" id="toolbar-save">
					<button type="button" class="button-save btn btn-success btn-small <?php echo $sClass; ?>">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_SAVE') ?></span>
					</button>
				</div>
				<?php endif; ?>
				<div class="btn-wrapper btn-group" id="toolbar-cancel">
					<button type="button" class="button-cancel btn btn-default btn-small btn-oi-status-close">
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
		<article class="col-12">
			<?php if ($order->order_status_edit): ?>
					<?php echo $this->loadTemplate('order'); ?>
			<?php else: ?>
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
		$(document).ready(function () {
			$(document).on('click','#toolbar-cancel .button-cancel', function () {
				const returnUrl = "<?php echo base64_decode($return) ?>";
				const showListItemDrawer = Number("<?php echo $showListItemDrawer ?>");

				if (returnUrl && showListItemDrawer) {
					window.location.href = returnUrl;
				} else {
					window.parent && window.parent.jQuery('.iframe-drawer-close').click();
				}
			});
			
			$(document).on('click', '#toolbar-cancel .button-cancel-refresh', function () {
				Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_REFRESH_ORDERS_VIEW')]});
				window.parent && window.parent.location.reload();
			});
		});
	});
</script>
<?php endif; ?>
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
