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

$data	= array(
	'name'  => $this->getName(),
	'state' => $this->state,
	'item'  => $this->item,
	'form'  => $this->form,
);

$options= array(
	'client' => 2,
	'debug'  => 0,
);

JText::script('COM_SELLACIOUS_FIELD_TYPE_CHANGE_CONFIRM');
echo JLayoutHelper::render('com_sellacious.view.edittabs', $data, '', $options);
?>

<script type="text/javascript">
	Joomla.submitbutton = function (task) {
		let pastType = "<?php echo $data['item']->type; ?>";
		let isTypeChangedToNumber = jQuery('select.field-type').val() == 'number' && pastType && pastType != 'number';

		if ((task == 'field.apply' || task == 'field.save' || task == 'field.save2new') && isTypeChangedToNumber) {
			if (confirm(Joomla.JText._('COM_SELLACIOUS_FIELD_TYPE_CHANGE_CONFIRM'))) {
				Joomla.submitform(task);
			}

			return false;
		}

		Joomla.submitform(task);
	}
</script>
