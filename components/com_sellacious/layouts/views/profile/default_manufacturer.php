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

/** @var  \Joomla\Registry\Registry  $registry */
$registry = $this->registry;

$tabData = $this->loadTemplate('manufacturer_fields', $registry);

if ($tabData):
	echo JHtml::_('ctechBootstrap.addTab', 'profile_tabs_manufacturer', JText::_('COM_SELLACIOUS_PROFILE_FIELDSET_MANUFACTURER'), 'profile_tabs');
	?>

	<fieldset class="w100p users_profile_manufacturer user-profile-info">
		<?php echo $tabData; ?>
	</fieldset>

	<?php echo JHtml::_('ctechBootstrap.endTab');
endif; ?>
