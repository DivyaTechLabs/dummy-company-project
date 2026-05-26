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
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Form\FormHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewProduct $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

JHtml::_('behavior.keepalive');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidator');

JHtml::_('script', 'media/com_sellacious/js/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/cookie/jquery.cookie.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/util.tabstate.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.render-messages.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
JText::script('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_STATUS_SUCCESS');
JText::script('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_STATUS_FAILURE');

JHtml::_('script', 'com_sellacious/view.product.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.product.css', array('version' => S_VERSION_CORE, 'relative' => true));

$me        = JFactory::getUser();
$sellerUid = $this->form->getValue('seller_uid');

$defLanguage = JFactory::getLanguage();
$tag         = $defLanguage->getTag();
$languages   = JLanguageHelper::getContentLanguages();

$languages = array_filter($languages, function ($item) use ($tag){
	return ($item->lang_code != $tag);
});
?>
<script type="text/javascript">
	jQuery(document).ready(function ($) {
		$('select[id^="filter_"]').each(function () {
			var w = 0;
			$(this).find('option').each(function () {
				var wt = $(this).text().length;
				w = wt > w ? wt : w;
			});

			$(this).css('max-width', '100%');
			$(this).css('width', (Math.min(w, 1000) + 10) + 'ch');
		});
		$('select').select2();
	});

	Joomla.submitbutton = function (task) {
		var form = document.getElementById('adminForm');
		var task2 = task.split('.')[1] || '';
		if (/set.*/.test(task2) || task2 === 'cancel' || document.formvalidator.isValid(form)) {
			Joomla.submitform(task, form);
		} else {
			alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED', 'Invalid or incomplete form.'));
		}
	}
</script>
<div class="row">

	<form action="<?php echo JUri::getInstance()->toString(); ?>"
		method="post" name="adminForm" id="adminForm" class="form-validate form-horizontal" enctype="multipart/form-data">

		<!-- NEW WIDGET START -->
		<article class="col-sm-12 col-md-12 col-lg-12">

			<?php
			$canDo       = AccessHelper::getAllowed('com_sellacious');
			$config      = ConfigHelper::getInstance('com_sellacious');
			$multiSeller = $config->get('multi_seller');
			$allowList   = $canDo->some(array('listing.create', 'listing.create.product.own', 'listing.edit', 'listing.edit.product.own'));
			$sellerRef   = $multiSeller && $allowList && $sellerUid > 0;
			$langRef     = count($languages) && $this->form->getField('language');
			?>

			<?php if ($langRef || $sellerRef): ?>
			<div class="barhead bordered bg-color-lighten">
				<div class="row">
					<?php if ($sellerRef): ?>
						<div class="<?php echo ($langRef) ? 'col-sm-7' : 'col-sm-12' ?>">
							<div class="notifierhead"><?php
								$sName = JFactory::getUser($sellerUid)->name;
								echo JText::sprintf('COM_SELLACIOUS_PRODUCT_EDIT_NOTE_CURRENT_SELLER', $sName ?: JText::_('COM_SELLACIOUS_SELLER_NONAME')); ?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ($langRef): ?>
						<div class="<?php echo ($sellerRef) ? 'col-sm-5' : 'col-sm-12'?>">
							<div class="lang-dropdown">
								<div class="pull-left form-label margin-right-5"><?php
									echo $this->form->getLabel('language'); ?></div>
								<?php echo $this->form->getInput('language'); ?>
							</div>
						</div>
					<?php endif; ?>
					<div class="clearfix"></div>
				</div>
			</div>
			<?php endif; ?>

			<!-- Widget ID (each widget will need unique ID)-->
			<div class="tabsedit-container-off">

				<!-- widget content -->
				<div class="widget-body edittabs">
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
					<div id="myTabContent3" class="tab-content padding-10">
					<?php
						$this->counter = 0;

						foreach ($fieldsets as $fs_key => $fieldset)
						{
							if ($visible[$fs_key])
							{
								// Special treatment for some tabs
								if ($fieldset->name == 'basic')
								{
									echo $this->loadTemplate('basic', array('visible_tabs' => $visible));
								}
								else
								{
									$fields        = $this->form->getFieldset($fieldset->name);
									$filterVisible = array_filter($visible);
									$tabClass      = (array_key_first($filterVisible) == $fieldset->name) ? 'in active' : '';
									?>
									<div class="tab-pane fade <?php echo $tabClass; ?>" id="tab-<?php echo $fs_key; ?>">
										<fieldset>
											<?php
											foreach ($fields as $field)
											{
												if ($field->getAttribute('name') == 'language')
												{
													continue;
												}

												FormHelper::renderField($field, $fieldset);
											}
											?>
										</fieldset>
									</div>
									<?php
								}
							}
						}
						?>
					</div>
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
					<input type="hidden" name="task" value="" />
					<?php echo JHtml::_('form.token'); ?>
				</div>
				<!-- end widget content -->
			</div>
			<!-- end widget -->
		</article>
		<!-- WIDGET END -->
	</form>
</div>
