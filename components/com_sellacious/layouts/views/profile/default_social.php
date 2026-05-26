<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

/** @var  \Joomla\Registry\Registry  $registry */
$registry     = $this->registry;
$msgUndefined = JText::_('COM_SELLACIOUS_PROFILE_VALUE_NOT_FOUND');

if ($this->getShowOption('seller.params.social'))
{
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_social', JText::_('COM_SELLACIOUS_PROFILE_FIELD_SELLER_STORE_SOCIAL_LABEL'), 'profile_tabs');
	?>
	<fieldset class="w100p users_profile_basic user-profile-info">
		<div class="profile-basic-container">
			<div class="ctech-form-group">
				<div class="ctech-col-form-label">
					<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_FACEBOOK_SHARE_URL_LABEL'); ?></label>
				</div>
				<div class="ctech-col-form-value">
					<?php echo $registry->get('seller.params.social_share_link.facebook') ?: $msgUndefined; ?>
				</div>
				<div class="clearfix"></div>
			</div>
			<div class="ctech-form-group">
				<div class="ctech-col-form-label">
					<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_TWITTER_SHARE_URL_LABEL'); ?></label>
				</div>
				<div class="ctech-col-form-value">
					<?php echo $registry->get('seller.params.social_share_link.twitter') ?: $msgUndefined; ?>
				</div>
				<div class="clearfix"></div>
			</div>
			<div class="ctech-form-group">
				<div class="ctech-col-form-label">
					<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_INSTAGRAM_SHARE_URL_LABEL'); ?></label>
				</div>
				<div class="ctech-col-form-value">
					<?php echo $registry->get('seller.params.social_share_link.instagram') ?: $msgUndefined; ?>
				</div>
				<div class="clearfix"></div>
			</div>
			<div class="ctech-form-group">
				<div class="ctech-col-form-label">
					<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_LINKEDIN_SHARE_URL_LABEL'); ?></label>
				</div>
				<div class="ctech-col-form-value">
					<?php echo $registry->get('seller.params.social_share_link.linkedin') ?: $msgUndefined; ?>
				</div>
				<div class="clearfix"></div>
			</div>
		</div>
	</fieldset>
	<?php echo JHtml::_('ctechBootstrap.endTab');
}
