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
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;

$i           = $this->current_item;
$item        = $this->items[$i];
$me          = JFactory::getUser();
$seller_name = JText::_('COM_SELLACIOUS_SHOPRULE_FIELD_SELLER_OPTION_SITE_WIDE');

if ($item->seller_uid != 0)
{
	$seller_name = $item->seller_name;

	if ($this->helper->seller->is($item->seller_uid, true))
	{
		$icon = '<span><i class="fa fa-check txt-color-blue hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_SELLER_VISIBLE_TIP') . '"></i></span>';
	}
	else
	{
		$icon = '<span><i class="fa fa-times txt-color-orange hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_SELLER_HIDDEN_TIP') . '"></i></span>';
	}

	$seller_name = $icon . $seller_name;
}

$s_currency  = $this->helper->currency->forSeller($item->seller_uid, 'code_3');
$canDo       = AccessHelper::getAllowed('com_sellacious');
$canViewList = !$item->protected && $canDo->get('shoprule.list');
$canChange   = !$item->protected && $canDo->get('shoprule.edit.state');
$canDelete   = !$item->protected && ($canDo->get('shoprule.delete') || ($canDo->get('shoprule.delete.own') && $item->seller_uid == $me->id));
$canEdit     = !$item->protected && ($canDo->get('shoprule.edit') || ($canDo->get('shoprule.edit.own') && $item->seller_uid == $me->id));
?>
	<td class="nowrap center">
		<span class="btn-round"><?php echo JHtml::_('jgrid.published', $item->state, $i, 'shoprules.', $canChange, 'cb', $item->publish_up, $item->publish_down);?></span>
	</td>
	<td class="nowrap left">
		<?php echo str_repeat('<span class="gi">|&mdash;</span>', $item->level - 1) ?>
		<?php if ($canEdit) : ?>
			<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=shoprule.edit&id='.$item->id);?>">
				<?php echo $this->escape($item->title); ?></a>
		<?php else : ?>
			<?php echo $this->escape($item->title); ?>
		<?php endif; ?>
		<span class="small" title="<?php echo $this->escape($item->path); ?>">
		<?php if (empty($item->note)) : ?>
			<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS', $this->escape($item->alias)); ?>
		<?php else : ?>
			<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS_NOTE', $this->escape($item->alias), $this->escape($item->note)); ?>
		<?php endif; ?>
		</span>
	</td>
	<td class="text-center nowrap">
		<span><?php
		$isPercent = substr($item->amount, -1) === '%';
		$amount    = $isPercent ? substr($item->amount, 0, -1) : $item->amount;

		if ($isPercent)
		{
			echo sprintf('%.2f%%', $amount);
		}
		else
		{
			?>
			<span class="hasTooltip" data-placement="right" title="<?php echo $g_currency = $this->helper->currency->getGlobal('code_3'); ?>">
				<?php echo $this->helper->currency->display($amount, $g_currency, $g_currency); ?>
			</span>
			<?php
		}
		?></span>
	</td>
	<td class="text-center nowrap">
		<span><?php echo $item->publish_down == '0000-00-00 00:00:00' ? JText::_('JNONE') : JHtml::_('date', $item->publish_down, 'M d, Y') ?></span>
	</td>
	<td class="nowrap center">
		<?php echo $this->escape(ArrayHelper::getValue($this->types, $item->type)); ?>
	</td>
	<?php if ($canViewList) : ?>
		<td class="nowrap center">
			<?php echo $seller_name ?>
		</td>
	<?php endif; ?>
	<td class="nowrap center">
		<?php
			switch ($item->sum_method)
			{
				case '1' :
					echo JText::_('COM_SELLACIOUS_SHOPRULE_FIELD_SUM_METHOD_CART');
					break;
				case '2' :
					echo JText::_('COM_SELLACIOUS_SHOPRULE_FIELD_SUM_METHOD_ITEM');
					break;
				case '3' :
					echo JText::_('COM_SELLACIOUS_SHOPRULE_FIELD_SUM_METHOD_SHIPPING');
					break;
			}
		?>
	</td>
	<td class="nowrap center">
		<?php echo $this->escape(ArrayHelper::getValue($this->method_names, $item->method_name)); ?>
	</td>
