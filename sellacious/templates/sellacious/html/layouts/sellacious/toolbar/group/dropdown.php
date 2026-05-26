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

/** @var  array  $displayData */
$split    = (bool) $displayData['split'];
$label    = $displayData['label'];
$btnClass = isset($displayData['btnClass']) ? $displayData['btnClass'] : 'btn btn-default';
?>
<button type="button" class="<?php echo $btnClass; ?> dropdown-toggle <?php echo $split ? 'dropdown-toggle-split' : '' ?>"
		data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
	<?php if ($split): ?>
		<span class="sr-only">Toggle Dropdown</span> <i class="fa fa-caret-down"></i>
	<?php else: ?>
		<?php echo $label ?> &nbsp;<i class="fa fa-caret-down"></i>
	<?php endif; ?>
</button>
