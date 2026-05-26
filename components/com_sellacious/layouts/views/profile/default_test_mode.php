<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

/** @var  \SellaciousHelper  $helper */
/** @var  \Joomla\Registry\Registry  $registry */
$helper   = $this->helper;
$registry = $this->registry;

$testClients = $registry->get('profile.params.test_mode_clients');
$testSellers = $registry->get('profile.params.test_mode_sellers');

if ($testClients || $testSellers):
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_test_mode', JText::_('COM_SELLACIOUS_PROFILE_FIELDSET_TEST_MODE'), 'profile_tabs'); ?>

	<fieldset class="w100p users_profile_profile_test_mode user-profile-info">
		<?php if ($testSellers): ?>
			<div class="ctech-form-group">
				<div class="ctech-col-form-label">
					<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_TEST_MODE_SELLERS_LABEL'); ?></label>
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
						<?php foreach ($testSellers as $testSeller): ?>
							<tr>
								<td><?php echo $testSeller->email; ?></td>
								<td><?php echo $testSeller->name; ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="clearfix"></div>
			</div>
		<?php endif; ?>
		<?php if ($testClients): ?>
			<div class="ctech-form-group">
				<div class="ctech-col-form-label">
					<label><?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_TEST_MODE_CLIENTS_LABEL'); ?></label>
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
						<?php foreach ($testClients as $testClient): ?>
							<tr>
								<td><?php echo $testClient->email; ?></td>
								<td><?php echo $testClient->name; ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="clearfix"></div>
			</div>
		<?php endif; ?>
	</fieldset>
	<?php echo JHtml::_('ctechBootstrap.endTab');
endif;
