<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/** @var  DistymanSeoViewUrls $this */

?>
<ul id="sparks" style="margin-top: 0">
	<li></li>
	<?php foreach ($this->urlCount as $name => $urlCount): ?>
		<li class="sparks-info span-0">
			<h5> <?php echo $urlCount['label']; ?>
				<span class="txt-color-greenDark">
				<?php echo (int) $urlCount['value']; ?>
			</span>
			</h5>
		</li>
	<?php endforeach; ?>
</ul>
