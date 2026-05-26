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

$doTask = $displayData['doTask'];
$class  = $displayData['class'];
$text   = $displayData['text'];
$tip    = $text;

if (strpos($text, '::') !== false)
{
	list($text, $tip) = explode('::', $text, 2);
}
?>
<button type="button" class="btn btn-default btn-small hasTooltip"
		onclick="location.href='<?php echo $doTask; ?>';" title="<?php echo htmlspecialchars($tip); ?>">
	<i class="<?php echo trim($class); ?>"></i>
	<?php echo $text; ?>
</button>
