<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

JHtml::_('ctech.clipboardjs');

JText::script('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_BUY_NOW');
JText::script('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_ADD_TO_CART');

/** @var  SellaciousViewProductButtons  $this */
$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$me         = JFactory::getUser();
$canDo      = AccessHelper::getAllowed('com_sellacious');
$g_currency = $this->helper->currency->getGlobal('code_3');

foreach ($this->items as $i => $item)
{
	$canDelete = $canDo->get('productbutton.delete') || ($canDo->get('productbutton.delete.own') && $item->created_by == $me->id);
	$canEdit   = $canDo->get('productbutton.edit') || ($canDo->get('productbutton.edit.own') && $item->created_by == $me->id);

	$values = new Registry($item->params);
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canEdit || $canDelete) ? '' : ' disabled="disabled"' ?>/>
				<span></span>
			</label>
		</td>
		<td class="left">
			<?php if ($canEdit): ?>
				<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=productbutton.edit&id=' . $item->id); ?>">
					<?php echo $this->escape($item->title ?: JText::_('JTOOLBAR_EDIT')); ?></a>
			<?php else: ?>
				<?php echo $this->escape($item->title ?: JText::_('JTOOLBAR_EDIT')); ?>
			<?php endif; ?>
		</td>
		<td>
			<?php echo $values->get('product_sku'); ?>
		</td>
		<td>
			<?php echo $values->get('product_title'); ?>
		</td>
		<td>
			<?php
			try
			{
				echo $this->helper->currency->display($values->get('flat_price'), $values->get('currency', $g_currency), null);
			}
			catch (Exception $e)
			{
				echo '<label class="fa fa-times label label-danger">&nbsp;</label>';
			}
			?>
		</td>
		<td class="center">
			<?php
			$attribs = array_merge(json_decode($item->params, true), array('class' => 'btn btn-primary btn-cart-add-external'));
			$link1   = JHtml::_('link', '#', JText::_('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_BUY_NOW'), array_merge($attribs, array('checkout' => 'true')));
			$link2   = JHtml::_('link', '#', JText::_('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_ADD_TO_CART'), array_merge($attribs, array('checkout' => 'false')));
			?>
			<button type="button" class="btn btn-primary btn-xs hasTooltip"
					data-clipboardjs="text" data-copy-text="<?php echo htmlspecialchars($link1, ENT_COMPAT, 'utf-8') ?>"
					title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_BUY_NOW') ?>"> &nbsp;<i class="fa fa-bolt"></i>&nbsp; </button>

			<button type="button" class="btn btn-primary btn-xs hasTooltip"
					data-clipboardjs="text" data-copy-text="<?php echo htmlspecialchars($link2, ENT_COMPAT, 'utf-8') ?>"
					title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_BUTTON_CHECKOUT_OPTION_ADD_TO_CART') ?>"> <i class="fa fa-shopping-cart"></i> </button>
		</td>
		<td class="center hidden-phone">
			<span><?php echo (int) $item->id; ?></span>
		</td>
	</tr>
	<?php
}
