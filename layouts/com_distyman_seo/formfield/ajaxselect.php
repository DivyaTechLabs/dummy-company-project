<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access.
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
 * @var   string   $name      Name of the input field.
 * @var   string   $onchange  Onchange attribute for the field.
 * @var   boolean  $required  Is this field required?
 * @var   string   $value     Value attribute of the field.
 * @var   array    $options   Options available for this field.
 * @var   string   $ajaxUrl   AJAX Url for this field.
 * @var   string   $infoUrl   Info AJAX Url for this field.
 */

$options = htmlspecialchars(json_encode($options));
?>
<input type="hidden"
	name="<?php echo $name ?>"
	id="<?php echo $id ?>"
	value="<?php echo htmlspecialchars($value, ENT_COMPAT, 'utf-8') ?>"
	class="field-ajaxselect <?php echo $class ?>"
	onchange="<?php echo $onchange ?>"
	data-ajax-url="<?php echo $ajaxUrl ?>"
	data-info-url="<?php echo $infoUrl ?>"
	data-hint="<?php echo $hint ?>"
	data-default-options="<?php echo $options ?>"
	<?php echo $disabled ? ' disabled' : '' ?>
/>
