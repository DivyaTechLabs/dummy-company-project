<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\User\User;

defined('_JEXEC') or die;

$user = User::getInstance();

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

/** @var  \Sellacious\Report\ReportHandler $handler */
$handler = $this->handler;

$columns = $handler->getColumns();

JHtml::_('jquery.framework');

JHtml::_('stylesheet', 'com_sellaciousreporting/view.sreports.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellaciousreporting/view.sreports.js', array('version' => S_VERSION_CORE, 'relative' => true));

foreach ($this->items as $i => $item)
{
	?>
	<tr role="row">
		<td class="nowrap text-center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
				       value="<?php echo $i; ?>" onclick="Joomla.isChecked(this.checked);"/>
				<span></span>
			</label>
		</td>

		<?php
		foreach ($columns as $column)
		{
			$fieldName = $column->name;
			?>
            		<td class="nowrap center">
			<?php
			if ($fieldName == 'view_products')
			{
				?>
                    		<button type="button" class="btn btn-default btn-small btn-preview-all-products hasTooltip" data-abandoned="<?php echo $item->isAbandoned ?>" data-id="<?php echo $item->id ?>" title="Show All Products">
                        		<i class="icon-eye"></i>
                        		<span class="hidden-xs"></span> <?php echo JText::_('COM_SELLACIOUSREPORTING_REPORT_PRODUCT_CART_ITEMS') ?>
                    		</button>
				<?php
			} else {
				echo $item->$fieldName;
			}
			?>
            		</td>
			<?php
		}
		?>
	</tr>
	<?php
}?>
