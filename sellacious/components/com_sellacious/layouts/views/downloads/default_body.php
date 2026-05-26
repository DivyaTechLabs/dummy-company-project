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

/** @var  SellaciousViewDownloads  $this */
$licenses = $this->helper->license->loadObjectList(array('list.select' => 'a.id, a.title'), 'id');
$licenses = $this->helper->core->arrayAssoc($licenses, 'id', 'title');

JFactory::getDocument()->addStyleDeclaration('.search-in { width: 140px; }');

foreach ($this->items as $i => $item)
{
	$item->license = ArrayHelper::getValue($licenses, $item->license_id);
	?>
	<tr role="row">
		<td><?php echo $this->escape($item->file_name); ?></td>
		<td><?php echo $this->escape($item->license); ?></td>
		<td><?php echo $this->escape($item->seller_company); ?></td>
		<td class="nowrap center"><?php echo $this->escape($item->item_uid); ?></td>
		<td><?php echo $this->escape($item->product_title); ?></td>
		<td class="nowrap center"><a href="index.php?option=com_sellacious&view=order&layout=invoice&id=<?php echo (int) $item->order_id; ?>"><?php echo $this->escape($item->order_number); ?></td>
		<td><?php echo $this->escape($item->user_name); ?></td>
		<td class="nowrap center"><?php echo $this->escape($item->ip); ?></td>
		<td class="nowrap center"><?php echo JHtml::_('date', $item->dl_date, 'M d, Y'); ?>
			<small><?php echo JHtml::_('date', $item->dl_date, 'h:i A'); ?></small></td>
		<td class="nowrap center" width="1%"><?php echo $this->escape($item->file_id); ?></td>
	</tr>
	<?php
}
