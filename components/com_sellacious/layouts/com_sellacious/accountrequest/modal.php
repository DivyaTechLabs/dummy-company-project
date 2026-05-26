<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigForm\FrequentBuyerProgramme;

/**
 * Layout variables
 *
 * @var JForm $form The form instance
 */
extract($displayData);

$config        = new FrequentBuyerProgramme;
$fieldsCfg     = new Registry($config->getFieldsConfig());
$visibleFields = array_filter(ArrayHelper::getColumn($fieldsCfg->toArray(), 'show'));
$fullWidth     = ['address'];
$subheading    = $config->getConfig('fbp_drawer_subheading');
?>
<div class="ctech-wrapper request-modal req-modal-body<?php echo $subheading ? ' has-subheading': ''; ?>">
	<a class="btn request-ctechmodal-close" data-dismiss="ctech-modal"><i class="fa fa-times"></i></a>
	<form action="" method="post" id="request-form" name="request-form" class="request-form" enctype="multipart/form-data">
		<div class="req-header">
			<div class="req-header-body">
				<div class="ctech-float-left req-header-left">
					<h2 class="req-modal-title">
						<?php echo $config->getConfig('fbp_drawer_heading', JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_DRAWER_HEADING')); ?>
					</h2>
					<?php if ($subheading): ?>
						<h6 class="req-subheading"><?php echo $subheading; ?></h6>
					<?php endif; ?>
				</div>
				<div class="ctech-float-right req-header-right">
					<?php if ($visibleFields): ?>
						<button type="button" class="ctech-btn ctech-btn-danger fbp-submit ctech-d-none ctech-d-md-block">
							<?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_SUBMIT') ?>
						</button>
					<?php endif; ?>

					<button type="button" data-dismiss="ctech-modal" class="ctech-btn ctech-btn-sm ctech-btn-danger fbp-close">
						<i class="fa fa-times"></i>
					</button>
				</div>
				<div class="ctech-clearfix"></div>
			</div>
		</div>

		<?php
		$fieldsets = $form->getFieldsets();
		$fieldset  = reset($fieldsets);
		$fields    = $form->getFieldset($fieldset->name);
		?>
		<div class="ctech-wrapper custom-attributes-container request-form req-form-body">
			<div class="ctech-form-group">
				<div class="ctech-row"><?php
					foreach ($fields as $field):
						if ($fieldsCfg->get($field->fieldname . '.show', 1) > 0 && $field->fieldname != 'terms'):
							$class = $field->fieldname == 'address' ? "ctech-col-md-12" : "ctech-col-md-6";
							$class .= ' field-' . $field->fieldname;
							?>
							<div class="<?php echo $class; ?>">
								<div class="field-block">
									<?php if ($field->label && (!isset($fieldset->width) || $fieldset->width < 12)): ?>
										<div class="ctech-col-form-label"><?php echo $field->label ?></div>
										<div class="ctech-col-form-input field-<?php echo $field->id; ?>">
											<div class="field-input"><?php echo $field->input ?></div>
										</div>
									<?php else: ?>
										<div class="ctech-col-form-input field-<?php echo $field->id; ?>">
											<div class="field-input"><?php echo $field->input ?></div>
										</div>
									<?php endif; ?>
									<div class="ctech-clearfix"></div>
								</div>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
					<div class="clearfix"></div>
				</div>
			</div>
			<?php
			if ($fieldsCfg->get('terms.show', 1) > 0):
				$field = $fields['jform_terms']; ?>
				<div class="field-<?php echo $field->fieldname; ?>">
					<div class="field-block">
						<div class="ctech-form-group">
							<div class="ctech-col-form-label"><?php echo $field->label ?></div>
							<div class="ctech-col-form-input field-<?php echo $field->id; ?>">
								<div class="field-input"><?php echo $field->input ?></div>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<div class="clearfix"></div>

		<br>
		<div class="req-mobile-buttons">
			<div class="ctech-form-group text-right ctech-d-block ctech-d-md-none">
				<div class="ctech-col-form-input fbp-btn-grp">
					<?php if ($visibleFields): ?>
						<button type="button" class="ctech-btn ctech-btn-danger fbp-submit">
							<?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_SUBMIT') ?>
						</button>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="clearfix"></div>
		<?php echo JHtml::_('form.token'); ?>
	</form>
	<div class="clearfix"></div>
</div>
