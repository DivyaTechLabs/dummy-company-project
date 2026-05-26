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

/** @var SellaciousViewRmarequest $this */
$item   = $this->item;
$form   = $this->form;
$fields = $form->getFieldset();
$o_url  = JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . $item->get('order_id'), false);
?>
<div class="rma-item-box">
	<article class="col-lg-12">
		<table class="rma-request-form-table w100p">
			<thead>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_NUMBER'); ?></td>
				<td style="width:70%;"><a href="<?php echo $o_url; ?>" target="_blank"><b><?php echo $item->get('order_number'); ?></b></a></td>
			</tr>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></td>
				<td style="width:70%;"><b><?php echo $item->get('product_title'); ?></b></td>
			</tr>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></td>
				<td style="width:70%;"><span class="<?php echo str_replace('.', '_', $item->get('context'));?>"><b><?php echo $item->get('oi_status'); ?></b></span></td>
			</tr>
			</thead>
			<tbody>
			<?php foreach ($fields as $field)
			{
				/** @var  JFormField $field */
				if (strtolower($field->type) == 'note')
				{
					?>
					<tr>
						<td class="v-top"
						    colspan="2"><?php echo $field->renderField(array('onlyLabel' => true, 'noWrapper' => true)); ?></td>
					</tr>
					<?php
				}
				else
				{
					?>
					<tr>
						<td class="v-top"><?php echo $field->renderField(array('onlyLabel' => true, 'noWrapper' => true)); ?></td>
						<td><?php echo $field->renderField(array('hiddenLabel' => true));; ?></td>
					</tr>
					<?php
				}
			} ?>
			</tbody>
		</table>
	</article>
	<?php
	foreach ($fields as $field)
	{
		if ($field->hidden)
		{
			echo $field->input;
		}
	}
	?>
</div>

