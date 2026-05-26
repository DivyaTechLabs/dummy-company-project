<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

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

$class   = empty($options['class']) ? '' : $options['class'];
$rel     = empty($options['rel']) ? '' : $options['rel'];
$onlyLbl = empty($options['onlyLabel']) ? false : $options['onlyLabel'];
$hideLbl = empty($options['hiddenLabel']) ? false : $options['hiddenLabel'];
?>
<div class="ctech-form-group <?php echo $class ?>" <?php echo $rel; ?>>
	<?php if ($onlyLbl) : ?>
		<div class="'ctech-col-form-label full-width"><?php echo $label; ?></div>
	<?php elseif ($hideLbl) : ?>
		<div class="'ctech-col-form-input"><?php echo $input; ?></div>
	<?php else: ?>
		<div class="ctech-col-form-label"><?php echo $label; ?></div>
		<div class="ctech-col-form-input"><?php echo $input; ?></div>
	<?php endif; ?>
	<div class="ctech-clearfix"></div>
</div>
