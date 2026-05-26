<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Sellacious\Template\TemplateVariable;

/** @var  array  $displayData  */
/** @var  TemplateVariable[]  $variables */

extract($displayData);

$classes = $class ? ' ' . $class : '';
?>
<table class="table table-hover<?php echo $classes; ?>">
	<?php foreach ($variables as $variable): ?>
	<tr>
		<th style="min-width: 20px; width: 10%; white-space: nowrap;" class="template-variable" data-key="<?php echo htmlspecialchars($variable->name) ?>">
			<pre class="text-center w100p" style="padding: 1px; margin: 0;" data-clipboardjs="content">%<?php echo strtoupper($variable->name) ?>%</pre>
		</th>
		<td><?php echo $variable->description ?></td>
	</tr>
	<?php endforeach; ?>
</table>
