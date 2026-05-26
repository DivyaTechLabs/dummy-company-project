<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  $this  SellaciousViewSeller */
JHtml::_('behavior.formvalidator');

JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');

JHtml::_('script', 'com_sellacious/util.validator-mobile.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.profile.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.seller.css', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<script>
Joomla.submitbutton = function(task, form) {
	if (document.formvalidator.isValid(document.getElementById('seller-form'))) {
		Joomla.submitform(task, form);
	}
}
</script>
<?php
$fieldsets = $this->form->getFieldsets();
$tab       = array('active' => 'seller_tabs_basic', 'vertical' => true);
?>
<form action="<?php echo JRoute::_('index.php?option=com_sellacious&view=seller'); ?>"
	  method="post" id="seller-form" name="seller-form" class="form-horizontal form-validate profile-tabs" enctype="multipart/form-data">

	<?php
	echo JHtml::_('ctechBootstrap.startTabs', 'seller_tabs', $tab);
	// Get a list of configured segments
	$config   = ConfigHelper::getInstance('com_sellacious');
	$segments = $config->get('profile_fieldset_order');

	// Display configured segments
	if (is_array($segments))
	{
		foreach ($segments as $segment)
		{
			// The captcha segment is not listed so we won't need to check for it here to skip
			if (!empty($fieldsets[$segment]))
			{
				try
				{
					echo $this->loadTemplate('fieldset', array($fieldsets[$segment]));
				}
				catch (Exception $e)
				{
				}

				unset($fieldsets[$segment]);
			}
			// There are multiple custom fieldsets with names like: fs_12, fs_103
			elseif ($segment == 'custom')
			{
				foreach (array_keys($fieldsets) as $key)
				{
					if (preg_match('/^fs_\d+$/i', $key))
					{
						try
						{
							echo $this->loadTemplate('fieldset', array($fieldsets[$key], $segment));
						}
						catch (Exception $e)
						{
						}

						unset($fieldsets[$key]);
					}
				}
			}
		}
	}

	// Display remaining segments except captcha
	foreach (array_keys($fieldsets) as $key)
	{
		if ($key != 'captcha')
		{
			try
			{
				echo $this->loadTemplate('fieldset', array($fieldsets[$key]));
			}
			catch (Exception $e)
			{
			}

			unset($fieldsets[$key]);
		}
	}
	echo JHtml::_('ctechBootstrap.endTabs')
	?>

	<div class="clearfix"></div>
	<br>

	<fieldset class="w100p captcha-fieldset">
		<?php
		$fields = $this->form->getFieldset('captcha');

		foreach ($fields as $field):
			if ($field->hidden):
				echo $field->input;
			else:
				$hiddenLabel = $field->getAttribute('hiddenLabel');
				?>
				<div class="ctech-form-group">
					<?php if ($field->label && !$hiddenLabel): ?>
						<div class="ctech-col-form-label"><?php echo $field->label ?></div>
						<div class="ctech-col-form-input"><?php echo $field->input ?></div>
					<?php else: ?>
						<div class="ctech-col-form-input ctech-col-md-12"><?php echo $field->input ?></div>
					<?php endif; ?>
				</div>
			<?php
			endif;
		endforeach;
		?>
	</fieldset>
	<div class="clearfix"></div>
	<br>

	<fieldset>
		<div class="ctech-wrapper">
			<div class="control-group">
				<div class="controls ctech-text-right">
					<button type="button" class="ctech-btn ctech-btn-primary"
							onclick="return Joomla.submitbutton('seller.save', this.form);"><?php echo JText::_('JSUBMIT') ?></button>
				</div>
			</div>
		</div>
	</fieldset>

	<input type="hidden" name="task"/>
	<?php echo JHtml::_('form.token'); ?>
</form>
<script type="text/javascript">
	jQuery('select').select2();
</script>
