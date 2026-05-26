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
defined('_JEXEC') or die;

/** @var array $displayData */
$doTask   = $displayData['doTask'];
$class    = $displayData['class'];
$btnClass = $displayData['btnClass'];
$text     = $displayData['text'];
$tip      = $text;

if (strpos($text, '::') !== false)
{
	list($text, $tip) = explode('::', $text, 2);
}
?>
<button type="button" class="<?php echo $btnClass; ?> btn btn-default btn-small hasTooltip" onclick="<?php echo $doTask; ?>" title="<?php echo htmlspecialchars($tip); ?>">
	<i class="<?php echo trim($class); ?>"></i>
	<span class="hidden-xs"><?php echo $text; ?></span>
</button>
