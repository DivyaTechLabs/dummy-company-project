<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Subhas Chandra Show <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Media\Image\ImageHelper;

$input  = JFactory::getApplication()->input;
$userId = $input->get('id');

/** @var   SellaciousViewManufacturer  $this */
JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');
JHtml::_('behavior.keepalive');

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.profile.css', array('version' => S_VERSION_CORE, 'relative' => true));

$manufacturer = $this->helper->manufacturer->loadObject(array('user_id' => $userId, 'state' => 1));

if($manufacturer)
{
	$logo = ImageHelper::getImage('manufacturers', $manufacturer->id, 'logo');
	?>

	<div class="ctech-wrapper mfr-profile">
	<?php $allowed  = AccessHelper::getAllowed('com_sellacious'); ?>
	<?php if ($allowed->get('user.edit')): ?>
		<?php $editUrl = JUri::root() . JPATH_SELLACIOUS_DIR . '/index.php?option=com_sellacious&view=user&layout=edit&id=' . $userId; ?>
		<a target="_blank" class="ctech-btn ctech-btn-mini ctech-btn-default edit-manufacturer ctech-float-right hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_MANUFACTURER_BACKEND_EDIT'); ?>"
		   href="<?php echo $editUrl; ?>"><i class="fa fa-pen-square"></i> </a>&nbsp;
	<?php endif; ?>

		<div class="ctech-form-group">
			<div class="ctech-row">
				<div class="ctech-col-sm-9 mfr-title">
					<h1><?php echo $manufacturer->title; ?></h1>
				</div>
				<?php if ($logo): ?>
				<div class="ctech-col-sm-3 mfr-logo-container">
					<img src="<?php echo $logo->getUrl(); ?>" class="mfr-logo" id="mfr-logo" title="<?php echo JText::sprintf('COM_SELLACIOUS_PRODUCTS_MANUFACTURED_BY', $manufacturer->title);?>" alt="<?php echo JText::sprintf('COM_SELLACIOUS_PRODUCTS_PICTURE_FOR_MANUFACTURER', $manufacturer->title);?>" height="60px" width="60px">
				</div>
				<?php endif; ?>
			</div>
		</div>
		<br>

		<div class="ctech-form-group mfr-description">
			<div class="ctech-col-form-value">
				<?php echo isset($manufacturer->description) ? $manufacturer->description : ''; ?>
			</div>
		</div>

		<div class="ctech-form-group mfr-categories">
			<?php echo $this->loadTemplate('categories'); ?>
		</div>
	</div>
	<?php
}
else
{
	?>
	<div class="alert alert-error alert-warning">
		<button type="button" data-dismiss="alert" class="close">&times;</button>
		<h4 class="alert-heading"></h4><div><?php echo JText::_('COM_SELLACIOUS_MANUFACTURERS_NO_MATCH'); ?></div>
	</div>
	<?php
}
