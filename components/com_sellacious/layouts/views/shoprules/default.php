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

/** @var SellaciousViewShoprules $this */

// Load the behaviors.
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');
JHtml::_('ctech.bootstrap');

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.shoprules.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.shoprules.js', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<div class="ctech-wrapper">
	<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" name="adminForm" id="adminForm">
		<?php echo $this->loadTemplate('bar'); ?>
		<div id="shoprules-page" class="w100p">
			<?php
			if (count($this->items) == 0)
			{
				?><h4><?php echo JText::_('COM_SELLACIOUS_SHOPRULES_NO_MATCH') ?></h4><?php
			}

			foreach ($this->items as $item)
			{
				echo $this->loadTemplate($item->type . '_block', $item);
			}
			?>
			<div class="clearfix"></div>
			<?php
			/** @var JPagination $pagination */
			$pagination = $this->pagination;
			?>

		</div>
		<div class="clearfix"></div>
		<div class="ctech-wrapper">
			<?php echo JLayoutHelper::render('com_sellacious.pagination.links', ['pagination' => $pagination]); ?>
		</div>

		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
