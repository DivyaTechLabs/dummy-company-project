<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;

/** @var  array  $displayData */
extract($displayData);

/**
 * Layout variables
 * ---------------------
 * @var  array   $options  Optional parameters
 * @var  string  $label    The html code for the label (not required if $options['hiddenLabel'] is true)
 * @var  string  $input    The input field html code
 */
if (!empty($options['showonEnabled']))
{
	JHtml::_('jquery.framework');
	JHtml::_('script', 'jui/cms.js', array('version' => 'auto', 'relative' => true));
}

if (!empty($options['lockable']))
{
	JHtml::_('jquery.framework');
	JHtml::_('script', 'sellacious/util.lockable-formfield.js', array('version' => 'auto', 'relative' => true));
}

$lock    = '';
$class   = ArrayHelper::getValue($options, 'class', '');
$rel     = ArrayHelper::getValue($options, 'rel', '');
$lblSize = ArrayHelper::getValue($options, 'lblSize', 'sm');
$onlyLbl = ArrayHelper::getValue($options, 'onlyLabel', false);
$hideLbl = ArrayHelper::getValue($options, 'hiddenLabel', false);
$noWrap  = ArrayHelper::getValue($options, 'noWrapper', false);
$ctxLock = ArrayHelper::getValue($options, 'lockable');
$isLock  = ArrayHelper::getValue($options, 'locked') === true;

if ($ctxLock)
{
	$lock = '<button type="button" class="fld-lock" data-field-lock="' . $ctxLock .  '"><i class="fa"></i></button>';
}
elseif ($isLock)
{
	$lock = '<button type="button" class="fld-lock locked disabled"><i class="fa fa-lock"></i></button>';
}
?>
<?php if (!$noWrap):?>
<div class="hasTooltip row <?php echo $class ?>" <?php echo $rel; ?> style="border-bottom: 1px solid #fafafa">
<?php else: ?>
<div <?php echo $rel; ?>>
<?php endif; ?>
	<?php if ($onlyLbl) : ?>
		<div class="<?php echo $noWrap ? 'col-md-12' : 'controls col-md-12'; ?>"><?php echo $label; ?></div>
	<?php elseif ($hideLbl) : ?>
		<div class="<?php echo $noWrap ? 'col-md-12' : 'controls col-md-12'; ?>">
			<?php echo $input; ?><?php  echo $lock; ?>
		</div>
	<?php elseif ($lblSize == 'lg'): ?>
		<div class="form-label col-sm-4 col-md-4 col-lg-3"><?php echo $label; ?></div>
		<div class="controls col-sm-8 col-md-8 col-lg-9">
			<?php echo $input; ?><?php  echo $lock; ?>
		</div>
	<?php elseif ($lblSize): ?>
		<div class="form-label col-xs-12 col-sm-3 col-md-3 col-lg-2"><?php echo $label; ?></div>
		<div class="controls col-xs-12 col-sm-9 col-md-9 col-lg-10">
			<?php echo $input; ?><?php  echo $lock; ?>
		</div>
	<?php endif; ?>
</div>
<div class="clearfix"></div>
