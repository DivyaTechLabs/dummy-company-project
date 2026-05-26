<?php
/**
 * @version     __DEPLOY_VERSION__
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

extract($displayData);

/**
 * Layout variables
 * ---------------------
 * @var  string $class    Icon class
 * @var  string $btnClass Button class
 * @var  string $text     Button text
 * @var  string $option   Component name
 * @var  string $task     Button task
 */

$tip = $text;

if (strpos($text, '::') !== false)
{
	list($text, $tip) = explode('::', $text, 2);
}
?>
<button
	type="button"
	class="<?php echo $btnClass; ?> btn btn-default btn-small btn-ajax-task hasTooltip"
	title="<?php echo htmlspecialchars($tip, ENT_QUOTES, 'UTF-8'); ?>"
	data-option="<?php echo htmlspecialchars($option, ENT_QUOTES, 'UTF-8'); ?>"
	data-task="<?php echo htmlspecialchars($task, ENT_QUOTES, 'UTF-8'); ?>"
>
	<i class="<?php echo trim($class); ?>"></i>
	<span class="hidden-xs"><?php echo $text; ?></span>
</button>
