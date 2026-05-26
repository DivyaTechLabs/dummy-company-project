<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\Access\AccessHelper;
use Sellacious\Report\ReportHelper;
use Sellacious\User\User;

defined('_JEXEC') or die;

/** @var  SellaciousReportingViewReports  $this */

$user = User::getInstance();

JHtml::_('jquery.framework');

JHtml::_('stylesheet', 'com_sellaciousreporting/view.reports.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellaciousreporting/view.reports.js', array('version' => S_VERSION_CORE, 'relative' => true));

$canEdit = $user->authorise('core.edit', 'com_sellaciousreporting');

foreach ($this->items as $i => $obj)
{
	$reportId  = $obj->id;
	$canChange = AccessHelper::allow('report.edit.state', 'com_sellaciousreporting')
	             || (AccessHelper::allow('report.edit.state.own', 'com_sellaciousreporting') && $obj->created_by == $user->id);
	$canDelete = AccessHelper::allow('report.delete', 'com_sellaciousreporting')
	             || (AccessHelper::allow('report.edit.delete.own', 'com_sellaciousreporting') && $obj->created_by == $user->id);
	$canEdit   = ReportingHelper::canAccessReport($reportId, 'edit');
	$canView   = ReportingHelper::canAccessReport($reportId, 'view');

	$link = JRoute::_('index.php?option=com_sellaciousreporting&task=report.edit&id=' . $obj->id);
	$report_link = JRoute::_('index.php?option=com_sellaciousreporting&view=sreports&reportToBuild=' . $obj->handler . '&id=' . $reportId);

	try
	{
		$handler = ReportHelper::getHandler($obj->handler);
	}
	catch (Exception $e)
	{
		$handler = null;
	}
	?>
	<tr role="row">
		<td class="nowrap text-center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					   value="<?php echo $obj->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canEdit || $canChange || $canDelete) ? '' : ' disabled="disabled"' ?>/>
				<span></span>
			</label>
		</td>
		<td class="nowrap text-center">
		<span class="btn-round"><?php
			echo JHtml::_('jgrid.published', $obj->state, $i, 'reports.', $canChange);?></span>
		</td>
		<td class="nowrap">
			<?php if ($canView): ?>
				<a href="<?php echo $report_link; ?>" title="<?php echo JText::_('COM_SELLACIOUSREPORTING_EDIT'); ?>">
					<?php echo $obj->title; ?>
				</a>
			<?php else: ?>
				<?php echo $obj->title; ?>
			<?php endif; ?>
		</td>
		<td class="nowrap center">
			<?php echo JHtml::_('date', $obj->created, 'M d, Y H:i'); ?>
		</td>
		<td class="nowrap center">
			<?php if ($canEdit): ?>
				<a href="<?php echo $link; ?>"><?php echo JText::_('COM_SELLACIOUSREPORTING_EDIT_REPORT'); ?></a>
			<?php endif; ?>

		</td>
		<td class="nowrap center">
			<?php echo $handler ? $handler->getLabel() : JText::_('COM_SELLACIOUSREPORTING_HANDLER_UNAVAILABLE'); ?>
		</td>
		<td class="nowrap center">
			<?php echo $reportId; ?>
		</td>
	</tr>
	<?php
}

