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

/** @var  array  $displayData */
$field = (object) $displayData;

$options = array(
	'showFooter' => false,
	'posFixed'   => false,
);

$content = '<div style="padding:20px">' . $field->content . '</div>';
$title   = $field->tnc_title ?: JText::_('COM_SELLACIOUS_REGISTER_TERMS_AGREEMENT_AGREE');

echo JHtml::_('ctech.lightBoxPopup', 'uta-tnc-lightbox', JText::_('COM_SELLACIOUS_REGISTER_TERMS_AGREEMENT'), $content, $options);
?>
<div class="field-usertermsagreement layout-lighbox">
	<input type="checkbox" name="<?php echo $field->name ?>" id="<?php echo $field->id ?>" value="1" style="margin-top: -2px"
		<?php echo $field->class ?> <?php echo $field->checked ?> <?php echo $field->disabled ?>
		<?php echo $field->required ?> title=""/>

	<a href="#" data-target="#uta-tnc-lightbox" style="font-weight: bold; margin-top: 10px">
		&nbsp;<?php echo $title ?></a>
</div>
