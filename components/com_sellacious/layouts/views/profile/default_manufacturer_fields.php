<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;
/** @var  array $tplData */
/** @var  Joomla\Registry\Registry $registry */
/** @var  \SellaciousHelper $helper */

$registry     = $tplData;
$helper       = $this->helper;
$msgUndefined = JText::_('COM_SELLACIOUS_PROFILE_VALUE_NOT_FOUND');
$logo         = $this->helper->media->getImage('manufacturers.logo', $registry->get('manufacturer.id'), true);

if ($this->getShowOption('manufacturer.title')): ?>
	<div class="ctech-form-group">
		<div class="ctech-col-form-label">
			<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_MANUFACTURER_TITLE_LABEL'); ?></label>
		</div>
		<div class="ctech-col-form-value">
			<?php echo $registry->get('manufacturer.title') ?: $msgUndefined; ?>
		</div>
		<div class="clearfix"></div>
	</div>
<?php endif; ?>

<?php if ($this->getShowOption('manufacturer.code')): ?>
	<div class="ctech-form-group">
		<div class="ctech-col-form-label">
			<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_MANUFACTURER_CODE_LABEL'); ?></label>
		</div>
		<div class="ctech-col-form-value">
			<?php echo $registry->get('manufacturer.code') ?: $msgUndefined; ?>
		</div>
		<div class="clearfix"></div>
	</div>
<?php endif; ?>

<?php if (is_null($this->getShowOption('manufacturer.alias')) || $this->getShowOption('manufacturer.alias')): ?>
    <div class="ctech-form-group">
        <div class="ctech-col-form-label">
            <label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_MANUFACTURER_ALIAS_LABEL'); ?></label>
        </div>
        <div class="ctech-col-form-value">
			<?php echo $registry->get('manufacturer.alias') ?: $msgUndefined; ?>
        </div>
        <div class="clearfix"></div>
    </div>
<?php endif; ?>

<?php if ($this->getShowOption('manufacturer.logo')): ?>
	<div class="profile-avatar-container">
		<span class="profile-avatar" style="background-image: url('<?php echo $logo; ?>')"></span>
	</div>
<?php endif; ?>

<?php if ($this->getShowOption('manufacturer.description')): ?>
	<div class="ctech-form-group">
		<div class="ctech-col-form-label">
			<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_MANUFACTURER_DESCRIPTION_LABEL'); ?></label>
		</div>
		<div class="ctech-col-form-value">
			<?php echo $registry->get('manufacturer.description') ?: $msgUndefined; ?>
		</div>
		<div class="clearfix"></div>
	</div>
<?php endif; ?>
