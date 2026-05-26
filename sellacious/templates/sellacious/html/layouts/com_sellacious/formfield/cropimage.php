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

/** @var array $displayData */
$field   = (object) $displayData;
$images  = $field->value ? (array) $field->value : array();
?>
<!-- row -->
<div class="row" id="<?php echo $field->id ?>_wrapper">
	<input type="file" id="<?php echo $field->id ?>" name="<?php echo $field->name ?>" class="hidden" />
	<!-- SuperBox -->
	<div class="superbox col-sm-12"><?php
		foreach ($images as $image)
		{
			?><div class="superbox-list bg-color-white">
				<img src="<?php echo JUri::root(true).'/'.$image->path ?>" data-img="<?php echo JUri::root(true).'/'.$image->path ?>" data-id="<?php echo $image->id ?>" class="superbox-img">
			</div><?php
		}
		?><div class="superbox-list-add bg-color-white">
			<img src="<?php echo JUri::root(true) . '/media/com_sellacious/images/add-icon.png' ?>" class="jffci-add" style="padding: 20%;">
		</div><!--
		--><div class="superbox-float"></div>
	</div>
	<!-- SuperBox -->
	<div class="superbox-show bg-color-white" style="height:300px; display: none"></div>
</div>
<!-- end row -->
