<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

/** @var array $displayData */
extract($displayData);

?>
<button type="button" class="<?php echo $btnClass; ?> btn btn-small" data-task="<?php echo $task ?? ''; ?>">
	<i class="icon-<?php echo trim($iconClass); ?>"></i>
	<span class="hidden-xs"><?php echo JText::_($text); ?></span>
</button>
