<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('script', 'system/html5fallback.js', array('version' => 'auto', 'relative' => true));

/** @var  JFormFieldUploader  $displayData */
$field    = $displayData;
$premium  = !in_array('premium-input', explode(' ', $field->class)) ? 'jff-uploader-premium' : '';
$disabled = ($field->readonly || $field->disabled) ? ' disabled="disabled"' : '';
$lblClass = ($field->readonly || $field->disabled) ? ' disabled' : '';
$options  = array(
	'name'       => $field->name,
	'id'         => $field->id,
	'limit'      => $field->uploadLimit,
	'publish'    => $field->showPublish,
	'rename'     => $field->showRename,
	'remove'     => $field->showRemove,
	'preview'     => $field->showPreview,
	'extensions' => $field->extensions,
	'formToken'  => JSession::getFormToken(),
	'maxSize'    => $field->maxSize,
);
$tip      = JText::sprintf('LIB_SELLACIOUS_BUTTON_UPLOAD_TIP_SIZE', JHtml::_('number.bytes', $field->maxSize));
?>
<div id="<?php echo $field->id ?>_wrapper"
	 class="input-container jff-uploader-wrapper <?php echo $premium ?>"
	 data-uploader="<?php echo htmlspecialchars(json_encode($options), ENT_COMPAT, 'UTF-8'); ?>">

	<table class="jff-uploader-list">
		<tr class="jff-uploader-controls">
			<td colspan="2">
				<label for="<?php echo $field->id ?>_picker" title="<?php echo $tip ?>"
					   class="btn btn-sm btn-primary pull-left <?php echo $lblClass ?> hasTooltip" data-placement="right"><i
							class="fa fa-upload"></i> <?php echo JText::_('LIB_SELLACIOUS_BUTTON_UPLOAD_LABEL') ?></label>
				<span class="jff-uploader-input-wrapper"><input type="file" id="<?php echo $field->id ?>_picker" <?php echo $disabled ?>/></span>
			</td>
		</tr>
		<!-- Index will be 0 to N - 1, js auto-index would start with N ~ Infinity -->
		<?php $fIndex = 0; ?>
		<?php foreach ($field->value as $file): ?>
		<tr class="jff-uploader-row" data-id="<?php echo (int) $file->id ?>">
			<td>
				<input type="hidden" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][id]"
					   value="<?php echo (int) $file->id ?>" readonly>

				<div class="btn-group w100p">
				<input type="button" class="jff-uploader-filename btn btn-primary pull-left" title="" disabled
					   value="<?php echo htmlspecialchars($file->title, ENT_COMPAT, 'UTF-8') ?>">
					<button type="button" class="btn-remove btn btn-sm btn-danger">&times;</button>
				</div>

				<input type="checkbox" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][remove]"
					   id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_remove" value="1"
					   class="jff-uploader-remove" title="" <?php echo $disabled ?>>

			</td>
			<?php if ($options['preview']): ?>
			<td style="width: 30px;" class="jff-uploader-preview-box">
				<?php if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $file->path) && is_file(JPATH_SITE . '/' . $file->path)): ?>
					<img src="<?php echo JUri::root() . $file->path ?>" alt="" class="jff-uploader-preview-sm">
					<img src="<?php echo JUri::root() . $file->path ?>" alt="" class="jff-uploader-preview-lg">
				<?php endif; ?>
			</td>
			<?php endif; ?>
		</tr>
		<?php $fIndex++; ?>
		<?php endforeach; ?>
	</table>

	<script id="<?php echo $field->id ?>_script" type="text/uploader-row-template">
		<tr class="jff-uploader-row">
			<td>
				<input type="file">
				<div class="btn-group">
					<input type="button" class="jff-uploader-filename btn btn-primary pull-left" title="" disabled>
					<button type="button" class="btn-remove btn btn-sm btn-danger">&times;</button>
				</div>
			</td>
			<?php if ($options['preview']): ?>
			<td style="width: 30px;" class="jff-uploader-preview-box"></td>
			<?php endif; ?>
		</tr>
	</script>
</div>
