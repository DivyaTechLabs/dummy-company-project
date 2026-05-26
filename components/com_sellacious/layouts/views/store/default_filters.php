<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Versha Verma <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

if (!JModuleHelper::isEnabled('mod_sellacious_filters')): ?>
	<div class="ctech-col-lg-3">
		<?php
		$module = JModuleHelper::getModule('mod_sellacious_filters');
		$renMod = JModuleHelper::renderModule($module);

		if (!empty($renMod) && ($module->module === 'mod_sellacious_filters')): ?>
			<?php if ($module->showtitle == 1): ?>
				<h6><?php echo $module->title ?></h6>
			<?php endif; ?>
			<?php echo trim($renMod); ?>
		<?php else: ?>
			<div class="product-bottom <?php echo (isset($module->class_sfx)) ? $module->class_sfx : ''; ?>">
				<?php echo trim($renMod); ?>
			</div>
		<?php endif; ?>
	</div>
<?php endif;
