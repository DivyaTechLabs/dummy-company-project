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
?>
<?php foreach ($variables as $variable): ?>
	<div class="template-variable pull-left" data-key="<?php echo htmlspecialchars($variable->name) ?>">
		<pre class="text-center w100p" data-clipboardjs="content">%<?php echo strtoupper($variable->name) ?>%</pre>
	</div>
<?php endforeach; ?>
