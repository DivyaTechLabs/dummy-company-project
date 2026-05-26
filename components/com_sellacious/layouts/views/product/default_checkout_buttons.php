<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var array $tplData */
$buttons = $tplData;

foreach ($buttons as $button):
	?>
	<button type="button" class="<?php echo implode(' ', $button['classes'])?>"
        <?php foreach ($button['attributes'] as $attribute => $value): ?>
            <?php echo $attribute . '="' . $value . '"'; ?>
        <?php endforeach; ?>
	>
		<?php echo $button['text']; ?>
	</button><?php
endforeach;
