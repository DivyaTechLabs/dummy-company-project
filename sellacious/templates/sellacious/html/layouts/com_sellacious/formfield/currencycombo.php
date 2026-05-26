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

$data = (object)$displayData;
?>
<h1>DON'T USE THIS OLD CURRENCY STORAGE FORMAT</h1>
<div class="input-group">
	<input type="text"
		   name="<?php echo $data->name ?>[a]"
		   id="<?php echo $data->id ?>_a" <?php echo $data->dirname ?>
		   class="<?php echo $data->class ?> combobox-input-sm"
		   value="<?php echo htmlspecialchars($data->value['a'], ENT_COMPAT, 'UTF-8') ?>"
		   title="" <?php echo $data->size . $data->disabled . $data->readonly . $data->hint . $data->onchange . $data->maxLength .
							   $data->required . $data->autocomplete . $data->autofocus . $data->spellcheck . $data->inputmode . $data->pattern ?>/>

	<?php echo JHtml::_('select.genericlist', $data->options, $data->name . '[c]', 'class="' . $data->class . ' combobox-list-md" ' . $data->disabled . $data->readonly . $data->onchange . $data->required, 'id', 'title', $data->value['c']); ?>
</div>
