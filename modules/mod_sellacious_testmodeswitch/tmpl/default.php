<?php
/**
 * @version     2.6.2
 * @package     Sellacious Test Mode Switch Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
defined('_JEXEC') or die('Restricted access');

use Sellacious\TestMode\TestModeHelper;

JHtml::_('ctech.bootstrap');
JHtml::_('stylesheet', 'com_sellacious/util.test_mode.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/field.switch.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'mod_sellacious_testmodeswitch/module.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/field.radioswitch.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'mod_sellacious_testmodeswitch/module.js', array('relative' => true, 'version' => S_VERSION_CORE));

$test_mode = TestModeHelper::isActive();
?>
<div class="ctech-wrapper mod-sellacious-testmodeswitch <?php echo $class_sfx; ?>">
	<label class="switch test-mode-switch">
		<input class="switch-input switch_test_mode_ui" name="switch_test_mode" type="checkbox" value="1" <?php echo $test_mode ? '' : 'checked'; ?>/>
		<span class="switch-label" data-on="<?php echo JText::_('MOD_SELLACIOUS_LIVEMODESWITCH_TITLE');?>" data-off="<?php echo JText::_('MOD_SELLACIOUS_TESTMODESWITCH_TITLE');?>"></span>
		<span class="switch-handle"></span>
	</label>
	<div class="ctech-clearfix"></div>
</div>
