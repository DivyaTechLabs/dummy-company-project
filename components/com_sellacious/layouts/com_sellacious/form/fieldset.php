<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var JFormField[] $displayData */
$fields = $displayData;

foreach ($fields as $field):
	$type           = $field->getAttribute('type');
	$togglePassword = $type === 'password' && $field->getAttribute('toggle_password', false) == 'true';

	if ($field->hidden):
		echo $field->input;
	else:
		?>
		<div class="ctech-form-group">
			<?php if ($field->label && (!isset($fieldset->width) || $fieldset->width < 12)): ?>
				<div class="ctech-col-form-label"><?php echo $field->label ?></div>
				<div class="ctech-col-form-input<?php echo $togglePassword ? ' tggle-pwd-field' : ''; ?>">
					<?php echo $field->input ?>
					<?php if ($togglePassword): ?>
						<i class="fa fa-eye-slash toggle-password"></i>
					<?php endif; ?>
				</div>
			<?php else: ?>
				<div class="ctech-col-form-input<?php echo $togglePassword ? ' tggle-pwd-field' : ''; ?>">
					<?php echo $field->input ?>
					<?php if ($togglePassword): ?>
						<i class="fa fa-eye-slash toggle-password"></i>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="ctech-clearfix"></div>
		</div>
	<?php
	endif;
endforeach;
