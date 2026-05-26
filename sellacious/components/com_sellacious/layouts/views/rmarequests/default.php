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

/** @var SellaciousViewRmarequests $this */
JHtml::_('jquery.framework');
JHtml::_('behavior.multiselect');
JHtml::_('bootstrap.tooltip');
JHtml::_('ctech.bootstrap');

$doc = JFactory::getDocument();
$doc->addScript(JUri::root(true) . '/media/com_sellacious/js/plugin/select2/select2.min.js');

JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.message.modal.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/view.rmarequests.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/view.rmarequests.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.message.modal.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

JText::script('COM_SELLACIOUS_MESSAGE_REPLY_TITLE');
JText::script('COM_SELLACIOUS_MESSAGE_SENDING_REPLY');

$active_uri     = JUri::getInstance()->toString(array('path', 'query', 'fragment'));
$request_status = $this->state->get('filter.request_status', -1);
?>
<script type="text/javascript">
    jQuery(document).ready(function ($) {
        $('select').select2();
    });
</script>
<form action="<?php echo $active_uri; ?>"
      method="post" name="adminForm" id="adminForm" class="form-horizontal">
	<div class="search-filter-offcanvas">
		<?php
		// Search tools bar
		$tOptions = array('view' => $this, 'options' => array('filtersHidden' => true));
		echo JLayoutHelper::render('joomla.searchtools.default', $tOptions);
		?>
	</div>
	<div class="clearfix"></div>
	<br/>

	<?php echo $this->loadTemplate('tabs'); ?>

	<div class="table-responsive rma-table minheight">
		<table id="orderList" class="w100p table table-striped table-bordered">
			<thead>
			<?php echo $this->loadTemplate('head'); ?>
			</thead>
			<tbody>
			<?php echo $this->loadTemplate('body'); ?>
			</tbody>
			<tfoot>
			<tr>
				<td colspan="100" class="center">
					<?php echo $this->pagination->getListFooter(); ?><br/>
					<?php echo $this->pagination->getResultsCounter(); ?>
				</td>
			</tr>
			</tfoot>
		</table>
	</div>
	<input type="hidden" name="filter[request_status]" id="filter_request_status" value="<?php echo $request_status; ?>"/>
	<input type="hidden" name="task" value=""/>
	<input type="hidden" name="boxchecked" value="0"/>
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>"/>
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>"/>
	<?php echo JHtml::_('form.token'); ?>
</form>
<div class="ctech-wrapper">
	<div id="rma_requests"><?php echo $this->loadTemplate('modals', $this->items); ?></div>
</div>
