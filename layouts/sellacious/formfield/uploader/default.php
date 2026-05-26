<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

JHtml::_('jquery.framework');
JHtml::_('script', 'system/html5fallback.js', array('version' => 'auto', 'relative' => true));

/** @var  JFormFieldUploader  $displayData */
$field = $displayData;

$helper   = SellaciousHelper::getInstance();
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
	'allowUrl'   => $field->allowUrl,
	'extensions' => $field->extensions,
	'formToken'  => JSession::getFormToken(),
	'maxSize'    => $field->maxSize,
);

if ($field->showExtensionsTip)
{
	$tip = JText::sprintf('LIB_SELLACIOUS_BUTTON_UPLOAD_TIP_SIZE_EXTENSIONS', JHtml::_('number.bytes', $field->maxSize), implode(',', $field->extensions));
}
else
{
	$tip = JText::sprintf('LIB_SELLACIOUS_BUTTON_UPLOAD_TIP_SIZE', JHtml::_('number.bytes', $field->maxSize));
}
?>
<div id="<?php echo $field->id ?>_wrapper"
	 class="input-container jff-uploader-wrapper <?php echo $premium ?>"
	 data-uploader="<?php echo htmlspecialchars(json_encode($options), ENT_COMPAT, 'UTF-8'); ?>">

	<table class="jff-uploader-list">
		<tbody>
		<tr class="jff-uploader-controls">
			<td colspan="3">
				<label for="<?php echo $field->id ?>_picker" title="<?php echo $tip ?>"
					   class="btn btn-sm btn-primary pull-left margin-right-5 <?php echo $lblClass ?> hasTooltip" data-placement="right"><i
							class="fa fa-upload"></i> <?php echo JText::_($field->uploadBtnLabel) ?></label>
				<span class="jff-uploader-input-wrapper"><input type="file" id="<?php echo $field->id ?>_picker" <?php echo $disabled ?>/></span>

				<?php if ($field->allowUrl): ?>
					<button id="<?php echo $field->id ?>_add_url"
					       class="btn btn-sm btn-primary pull-left add_url <?php echo $lblClass ?>" data-placement="right"><i
							class="fa fa-plus-circle"></i> <?php echo JText::_('LIB_SELLACIOUS_BUTTON_ADD_URL_LABEL') ?></button>
				<?php endif; ?>
			</td>
		</tr>
		<!-- Index will be 0 to N - 1, js auto-index would start with N ~ Infinity -->
		<?php $fIndex = 0; ?>
		<?php foreach ($field->value as $file):
			$isUrl        = $file->is_external;
			$path         = $file->path;
			$isValidImage = preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $path);
			$fileName     = $file->original_name;
		?>
		<tr class="jff-uploader-row" data-id="<?php echo (int) $file->id ?>">
			<td>
				<input type="hidden" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][id]"
					   value="<?php echo (int) $file->id ?>" readonly>
				<?php if ($isUrl): ?>
				<input type="text" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][url]"
					   id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_url"
					   class="jff-url-filename form-control"
					   placeholder="<?php echo JText::_('LIB_SELLACIOUS_EXTERNAL_URL_LINK_HINT');?>"
					   value="<?php echo htmlspecialchars($path, ENT_COMPAT, 'UTF-8') ?>" title="" <?php echo $disabled ?>>

					<div class="info-row">
						<?php if ($field->showGroup): ?>
							<input type="text" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][group]"
							       id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_group"
							       class="jff-url-groupname form-control"
							       placeholder="<?php echo JText::_('LIB_SELLACIOUS_MEDIA_GROUPNAME_HINT');?>"
							       value="<?php echo htmlspecialchars(isset($file->group) ? $file->group : '', ENT_COMPAT, 'UTF-8') ?>" title="" <?php echo $disabled ?>>
						<?php endif; ?>
						<input type="text" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][title]"
						       id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_title"
						       class="jff-url-title form-control"
						       placeholder="<?php echo JText::_('LIB_SELLACIOUS_EXTERNAL_URL_FILENAME_HINT');?>"
						       value="<?php echo htmlspecialchars($file->title, ENT_COMPAT, 'UTF-8') ?>" title="" <?php echo $disabled ?>>
					</div>
				<?php elseif ($field->showRename): ?>
					<input type="text" class="jff-filename form-control" disabled name="<?php echo $field->name; ?>-filename" value="<?php echo $fileName; ?>" />

					<div class="info-row">
						<?php if ($field->showGroup): ?>
							<input type="text" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][group]"
							       id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_group"
							       class="jff-uploader-groupname form-control"
							       placeholder="<?php echo JText::_('LIB_SELLACIOUS_MEDIA_GROUPNAME_HINT');?>"
							       value="<?php echo htmlspecialchars(isset($file->group) ? $file->group : '', ENT_COMPAT, 'UTF-8') ?>" title="" <?php echo $disabled ?>>
						<?php endif; ?>
						<input type="text" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][title]"
						   id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_title"
						   class="jff-uploader-filename form-control"
						   value="<?php echo htmlspecialchars($file->title, ENT_COMPAT, 'UTF-8') ?>" title="" <?php echo $disabled ?>>
					</div>
				<?php else: ?>
					<input type="text" class="jff-filename form-control" disabled name="<?php echo $field->name; ?>-filename" value="<?php echo $fileName; ?>" />

					<div class="info-row">
						<?php if ($field->showGroup): ?>
							<input type="text" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][group]"
							       id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_group"
							       class="jff-uploader-groupname form-control"
							       placeholder="<?php echo JText::_('LIB_SELLACIOUS_MEDIA_GROUPNAME_HINT');?>"
							       value="<?php echo htmlspecialchars(isset($file->group) ? $file->group : '', ENT_COMPAT, 'UTF-8') ?>" title="" <?php echo $disabled ?>>
						<?php endif; ?>
						<?php if ($field->showRename): ?>
							<input type="text" class="jff-uploader-filename form-control readonly" readonly="readonly"
							       name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][title]"
							       id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_title"
							       placeholder="<?php echo JText::_('LIB_SELLACIOUS_LOCAL_FILE_HINT'); ?>"
							       value="<?php echo htmlspecialchars($file->title, ENT_COMPAT, 'UTF-8') ?>"
							       title="" <?php echo $disabled ?>>
						<?php else: ?>
							<input type="hidden" class="jff-uploader-filename" readonly="readonly"
							       name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][title]"
							       id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_title"
							       value="<?php echo htmlspecialchars($file->title, ENT_COMPAT, 'UTF-8') ?>">
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</td>
			<td style="width: 30px;">
				<input type="checkbox" name="<?php echo $field->name ?>[<?php echo $fIndex; ?>][remove]"
					   id="<?php echo $field->id ?>_<?php echo $fIndex; ?>_remove" value="1"
					   class="jff-uploader-remove" title="" <?php echo $disabled ?>>
				<button type="button" class="btn-remove btn btn-sm btn-danger <?php echo $lblClass ?>">&times;</button>
			</td>
			<?php if ($isUrl): ?>
				<td style="width: 30px;" class="jff-url-preview-box">
					<?php if ($isValidImage):
						$path = parse_url($path, PHP_URL_SCHEME) == '' ? JUri::root() . $path : $path; ?>
						<img src="<?php echo $path ?>" alt="" class="jff-uploader-preview-sm">
						<img src="<?php echo $path ?>" alt="" class="jff-uploader-preview-lg">
					<?php endif; ?>
				</td>
			<?php else: ?>
			<td style="width: 30px;" class="jff-uploader-preview-box">
				<?php if ($isValidImage && is_file(JPATH_SITE . '/' . $path)): ?>
					<img src="<?php echo JUri::root() . $path ?>" alt="" class="jff-uploader-preview-sm">
					<img src="<?php echo JUri::root() . $path ?>" alt="" class="jff-uploader-preview-lg">
				<?php endif; ?>
			</td>
			<?php endif; ?>
		</tr>
		<?php $fIndex++; ?>
		<?php endforeach; ?>
		</tbody>

		<?php if ($field->showExtensionsNote): ?>
			<tfoot>
				<tr class="jff-uploader-note-box">
					<td colspan="3">
						<span class="jff-uploader-note">
							<?php echo JText::sprintf('LIB_SELLACIOUS_BUTTON_UPLOAD_NOTE_EXTENSIONS', implode(',', $field->extensions)); ?>
						</span>
					</td>
				</tr>
			</tfoot>
		<?php endif; ?>
	</table>

	<script id="<?php echo $field->id ?>_script" type="text/uploader-row-template">
		<tr class="jff-uploader-row">
			<td>
				<input type="text" class="jff-filename form-control" disabled name="<?php echo $field->name; ?>-filename" />

				<div class="info-row">
					<?php if ($field->showGroup): ?>
						<input type="text" name="<?php echo $field->name ?>[XXX][group]"
						       id="<?php echo $field->id ?>_XXX_group"
						       class="jff-uploader-groupname form-control"
						       placeholder="<?php echo JText::_('LIB_SELLACIOUS_MEDIA_GROUPNAME_HINT');?>"
						       title="" <?php echo $disabled ?>>
					<?php endif; ?>
					<?php if ($field->showRename): ?>
					<input type="text" name="<?php echo $field->name ?>[XXX][title]"
						   id="<?php echo $field->id ?>_XXX_title"
						   class="jff-uploader-filename form-control"
						   title="" <?php echo $disabled ?>>
					<?php else: ?>
						<input type="hidden" name="<?php echo $field->name ?>[XXX][title]"
						       id="<?php echo $field->id ?>_XXX_title"
						       class="jff-uploader-filename"
						       readonly="readonly">
					<?php endif; ?>
					<input type="file">
				</div>
			</td>
			<td>
				<button type="button" class="btn-remove btn btn-sm btn-danger">&times;</button>
			</td>
			<?php if ($field->showPreview): ?>
				<td class="jff-uploader-preview-box">

				</td>
			<?php endif; ?>
		</tr>
	</script>

	<?php if ($field->allowUrl): ?>
		<script id="<?php echo $field->id ?>_url_row_script" type="text/uploader-url-row-template">
			<tr class="jff-uploader-row">
				<td>
					<input type="text" name="<?php echo $field->name ?>[XXX][url]"
					       id="<?php echo $field->id ?>_XXX_url"
					       class="jff-url-filename form-control"
					       placeholder="<?php echo JText::_('LIB_SELLACIOUS_EXTERNAL_URL_LINK_HINT');?>"
					       title="" <?php echo $disabled ?>>
					<div class="info-row">
						<?php if ($field->showGroup): ?>
							<input type="text" name="<?php echo $field->name ?>[XXX][group]"
							       id="<?php echo $field->id ?>_XXX_group"
							       class="jff-url-groupname form-control"
							       placeholder="<?php echo JText::_('LIB_SELLACIOUS_MEDIA_GROUPNAME_HINT');?>"
							       title="" <?php echo $disabled ?>>
						<?php endif; ?>
						<input type="text" name="<?php echo $field->name ?>[XXX][title]"
						       id="<?php echo $field->id ?>_XXX_title"
						       class="jff-url-title form-control"
						       placeholder="<?php echo JText::_('LIB_SELLACIOUS_EXTERNAL_URL_FILENAME_HINT');?>"
						       title="" <?php echo $disabled ?>>
					</div>
				</td>
				<td>
					<button type="button" class="btn-remove btn btn-sm btn-danger">&times;</button>
				</td>
				<?php if ($field->showPreview): ?>
					<td class="jff-url-preview-box">

					</td>
				<?php endif; ?>
			</tr>
		</script>
	<?php endif; ?>
</div>
