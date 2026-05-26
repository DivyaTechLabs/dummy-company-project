<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\User\Import\ManufacturerSellerImport;

JHtml::_('stylesheet', 'com_sellacious/field.fileplus.css', array('version' => S_VERSION_CORE, 'relative' => true));

$sellerUid = (int) $this->state->get('manufacturer.alias_uid');
$import    = new ManufacturerSellerImport($sellerUid);
?>
<div class="uploadform overlay"></div>
<form action="<?php echo JUri::getInstance()->toString(); ?>" id="import-form" method="post"
      enctype="multipart/form-data">
	<div class="uploadform content">
		<a class="uploadform-close txt-color-red pull-right cursor-pointer"><i class="fa fa-times"></i></a>
		<br/>
		<div class="jff-fileplus-wrapper" id="upload_wrapper">
			<div class="jff-fileplus-active center">
				<div class="alert"><?php echo JText::sprintf('COM_SELLACIOUS_MANUFACTURERS_IMPORT_NOTICE', implode(', ', $import->headers)); ?></div>
				<div class="bg-color-white upload-input w100p">
					<a class="btn btn-sm btn-primary jff-fileplus-add" style="float:none;"><i
							class="fa fa-upload"></i>&nbsp;<?php echo JText::_('COM_SELLACIOUS_MANUFACTURERS_IMPORT_SELECT_FILE'); ?>
					</a>
					<input type="file" name="jform[import_file]" id="jform_import_file" class="hidden" accept=".csv"/>
				</div>
				<div class="upload-process hidden" style="margin: auto; width: 10px;">
					<i class="jff-fileplus-progress"></i>
				</div>
				<div class="clearfix"></div>
			</div>
		</div>
	</div>
	<input type="hidden" name="task" value="manufacturers.import"/>
	<?php echo JHtml::_('form.token'); ?>
</form>

