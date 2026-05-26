<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var SellaciousViewRmarequests $this */
$items = $this->items;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

// Load the behaviors.
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');
JHtml::_('bootstrap.tooltip', '.refundTooltip', array('placement' => 'right', 'template' => '<div class="ctech-tooltip refund-tooltip ctech-wrapper" role="tooltip"><div class="arrow"></div><div class="ctech-tooltip-inner"></div></div>'));

JHtml::_('ctech.bootstrap');

JHtml::_('behavior.formvalidator');
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.rmarequests.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.message.modal.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css',  array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/fe.view.rmarequests.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/fe.view.message.modal.js', array('relative' => true, 'version' => S_VERSION_CORE));

$items          = $this->items;
$request_status = $this->state->get('filter.request_status', -1);

JText::script('COM_SELLACIOUS_MESSAGE_REPLY_TITLE');
JText::script('COM_SELLACIOUS_MESSAGE_SENDING_REPLY');

/** @var JPagination $pagination */
$pagination = $this->pagination;
?>
<script>
    Joomla.submitbutton = function (task, form) {
        form = form || document.getElementById('adminForm');

        if (document.formvalidator.isValid(form)) {
            Joomla.submitform(task, form);
        } else {
            form && Joomla.removeMessages();
            alert('<?php echo JText::_('COM_SELLACIOUS_ORDER_FORM_VALIDATION') ?>');
        }
    };
</script>
<div class="ctech-wrapper">
	<div id="order_requests"><?php echo $this->loadTemplate('modals', $items); ?></div>

	<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" name="adminForm" id="adminForm">
		<div class="order-items">
			<?php echo $this->loadTemplate('tabs'); ?>
			<div class="order-items-wrapper">
				<?php if (count($items)): ?>
					<?php foreach ($items as $item): ?>
						<div class="order-item">
							<?php echo $this->loadTemplate('item', $item); ?>
						</div>
					<?php endforeach; ?>
				<?php else: ?>
					<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_NO_RECORDS_FOUND'); ?>
				<?php endif; ?>

				<div class="clearfix"></div>
				<?php echo JLayoutHelper::render('com_sellacious.pagination.links', ['pagination' => $pagination]); ?>
			</div>
		</div>
		<?php echo JHtml::_('form.token'); ?>
		<input type="hidden" name="filter[request_status]" id="filter_request_status" value="<?php echo $request_status; ?>"/>
	</form>
</div>
