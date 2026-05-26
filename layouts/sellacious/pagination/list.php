<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

$list = $displayData['list'];
?>
<ul class="pagination ms-0 mb-4">
	<?php
		if ($list['start']['active'] == 1)
			echo $list['start']['data'];
		if ($list['previous']['active'] == 1)
			echo $list['previous']['data'];
	?>

	<?php foreach ($list['pages'] as $page): ?>
		<?php echo $page['data']; ?>
	<?php endforeach; ?>

	<?php
		if ($list['next']['active'] == 1)
			echo $list['next']['data'];
		if ($list['end']['active'] == 1)
			echo $list['end']['data'];
	?>
</ul>
