<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Form\FormHelper;

defined('_JEXEC') or die;

/** @var SellaciousViewUser $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

JHtml::_('behavior.keepalive');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidator');

JHtml::_('script', 'media/com_sellacious/js/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/cookie/jquery.cookie.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/util.tabstate.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
JText::script('COM_SELLACIOUS_USER_LOAD_WAIT_ADDRESS', true);
JText::script('COM_SELLACIOUS_USER_PROFILE_TAB_SAVING');

JHtml::_('script', 'com_sellacious/view.user.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.user.css', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<script type="text/javascript">
    (function ($) {
		$(document).ready(function () {
			$('select').css('width', '100%').select2();
		});

		Joomla.submitbutton = function (task, form) {
			var task2 = task.split('.')[1] || '';
			if (task2 === 'setType' || task2 === 'cancel' || document.formvalidator.isValid(form)) {
	            if (task === 'profile.apply') {
                    let $btn = $('.profile-tab-save');

                    $btn.prop('disabled', true);
                    $btn.find('i').hide();
                    $btn.prepend('<span class="ajax-loader"></span>');
                    $btn.find('span').text(Joomla.JText._('COM_SELLACIOUS_USER_PROFILE_TAB_SAVING'));
	            }

				Joomla.submitform(task, form);
			} else {
				alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
			}
		}
    })(jQuery);
</script>
<div class="row">
	<!-- NEW WIDGET START -->
	<article class="col-sm-12 col-md-12 col-lg-12">

		<!-- Widget ID (each widget will need unique ID)-->
		<div class="tabsedit-container-off">

			<!-- widget content -->
			<div class="widget-body">
				<div class="tab-menu-head">
					<a class="tabbar-toggler" href="javascript:void(0);">
						<span class="active-tab"><?php echo JText::_('COM_SELLACIOUS_TAB_BAR_LABEL'); ?></span>
						<div class="hamburger">
							<span></span>
							<span></span>
							<span></span>
						</div>
					</a>
				</div>
				<?php
				$fieldsets = $this->form->getFieldsets();
				$visible   = array();

				// Find visible tabs
				foreach ($fieldsets as $fs_key => $fieldset)
				{
					$fields = $this->form->getFieldset($fieldset->name);

					$visible[$fs_key] = 0;

					// Skip if fieldset is empty.
					if (count($fields) == 0)
					{
						continue;
					}

					foreach ($fields as $field)
					{
						if (!$field->hidden)
						{
							$visible[$fs_key]++;
						}
					}
				}

				// Add links for visible tabs
				?>
				<ul id="myTab3" class="nav nav-tabs tabs-pull-left bordered">
					<?php
					$this->counter = 0;

					foreach ($fieldsets as $fs_key => $fieldset)
					{
						if ($visible[$fs_key])
						{
							$css = (isset($fieldset->align) && $fieldset->align == 'right') ? 'pull-right' : '';
							?>
							<li class="<?php echo ($this->counter++) ? '' : ' active' ?> <?php echo $css ?>">
								<a href="#tab-<?php echo $fs_key; ?>" data-toggle="tab">
									<?php echo JText::_($fieldset->label, true) ?>
								</a>
							</li>
							<?php
						}
					}
					?>
				</ul>

				<div id="myTabContent3" class="tab-content padding-10"><?php
					$this->counter = 0;

					foreach ($fieldsets as $fs_key => $fieldset)
					{
						if ($visible[$fs_key])
						{
							// Special treatment for some tabs
							if ($fieldset->name == 'addresses')
							{
								echo $this->loadTemplate($fieldset->name);
							}
							else
							{
								$fields = $this->form->getFieldset($fieldset->name); ?>
								<div id="tab-<?php echo $fs_key; ?>"
									class="tab-pane fade <?php echo ($this->counter++) ? '' : 'in active' ?>">
									<form action="<?php echo JUri::getInstance()->toString(); ?>"
									      method="post" name="adminForm" id="adminForm" class="form-validate form-horizontal" enctype="multipart/form-data">
										<?php if ($this->helper->access->check('user.edit.own')): ?>
											<button type="submit" class="pull-right profile-tab-save button-apply btn-success btn btn-default btn-small hasTooltip" onclick="Joomla.submitbutton('profile.apply', this.form);" title="" data-original-title="<?php echo JText::_('JTOOLBAR_APPLY'); ?>">
												<i class="icon-save icon-white"></i>
												<span class="hidden-xs"><?php echo JText::_('JTOOLBAR_APPLY'); ?></span>
											</button>
										<?php endif; ?>
										<fieldset>
											<?php FormHelper::renderFields($fields, $fieldset); ?>
										</fieldset>
										<input type="hidden" name="task" value="" />
										<input type="hidden" name="tab_name" value="<?php echo JText::_($fieldset->label, true) ?>" />
										<?php echo JHtml::_('form.token'); ?>
										<?php

										// Add (remaining) content for invisible tabs
										foreach ($fieldsets as $fs_key => $fieldset)
										{
											if (!$visible[$fs_key])
											{
												$fields = $this->form->getFieldset($fieldset->name);

												foreach ($fields as $field)
												{
													echo $field->input;
												}
											}
										}

										?>
									</form>
								</div>
								<?php
							}
						}
					}
				?></div>
			</div>
			<!-- end widget content -->
		</div>
		<!-- end widget -->

	</article>
	<!-- WIDGET END -->
</div>
