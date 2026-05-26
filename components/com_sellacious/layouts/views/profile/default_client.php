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

/** @var  \SellaciousHelper  $helper */
/** @var  \Joomla\Registry\Registry  $registry */
$helper   = $this->helper;
$registry = $this->registry;

$tabData = $this->loadTemplate('client_fields', $registry);

if ($tabData):
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_client', JText::_('COM_SELLACIOUS_PROFILE_FIELDSET_CLIENT'), 'profile_tabs')
	?>

	<fieldset class="w100p users_profile_client user-profile-info">
		<?php echo $tabData; ?>
	</fieldset>

	<?php echo JHtml::_('ctechBootstrap.endTab');
endif;?>

<?php if ($teamEmails = $registry->get('client.params.team_emails')):
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_communications', JText::_('COM_SELLACIOUS_PROFILE_FIELDSET_COMMUNICATIONS'), 'profile_tabs'); ?>

	<fieldset class="w100p users_profile_client_communications user-profile-info">
		<div class="ctech-form-group">
			<div class="ctech-col-form-label">
				<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_TEAM_EMAILS_LABEL'); ?></label>
			</div>
			<div class="ctech-col-form-value">
				<table class="ctech-table ctech-table-bordered ctech-table-striped table-email">
					<thead>
					<tr>
						<th class="text-center"><?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_EMAIL') ?></th>
						<th class="text-center"><?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_NAME') ?></th>
					</tr>
					</thead>
					<tbody>
						<?php foreach ($teamEmails as $teamEmail): ?>
							<tr>
								<td><?php echo $teamEmail->email; ?></td>
								<td><?php echo $teamEmail->name; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="clearfix"></div>
		</div>
	</fieldset>

	<?php echo JHtml::_('ctechBootstrap.endTab');
endif;
