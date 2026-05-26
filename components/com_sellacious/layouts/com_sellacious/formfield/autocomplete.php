<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/** @var  array  $displayData */
extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   string   $class     Classes for the input.
 * @var   boolean  $disabled  Is this field disabled?
 * @var   string   $hint      Placeholder for the field.
 * @var   string   $id        DOM id of the field.
 * @var   boolean  $multiple  Does this field support multiple values?
 * @var   string   $name      Name of the input field.
 * @var   string   $onchange  Onchange attribute for the field.
 * @var   boolean  $required  Is this field required?
 * @var   string   $value     Value attribute of the field.
 * @var   array    $options   Options available for this field.
 * @var   string   $ajaxUrl   AJAX Url for this field.
 * @var   string   $infoUrl   Info AJAX Url for this field.
 * @var   string   $limit     No. of items to show in autocomplete for this field.
 */

$options = htmlspecialchars(json_encode($options));
?>
<input type="hidden"
	name="<?php echo $name ?>"
	id="<?php echo $id ?>"
	value="<?php echo htmlspecialchars($value, ENT_COMPAT, 'utf-8') ?>"
	class="field-autocomplete <?php echo $class ?>"
	onchange="<?php echo $onchange ?>"
	data-ajax-url="<?php echo $ajaxUrl ?>"
	data-info-url="<?php echo $infoUrl ?>"
	data-multiple="<?php echo $multiple ? 'true' : 'false' ?>"
	data-hint="<?php echo $hint ?>"
	data-limit="<?php echo $limit ?>"
	data-default-options="<?php echo $options ?>"
	<?php echo $disabled ? ' disabled' : '' ?>
/>

