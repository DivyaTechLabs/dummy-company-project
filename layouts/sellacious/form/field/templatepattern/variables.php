<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Sellacious\Template\TemplateVariable;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   TemplateVariable[] $variables List of template variables.
 */
?>
<div>
	<?php foreach ($variables as $variable): ?>
		<div>
			<kbd>{<?php echo strtoupper($variable->name); ?>}</kbd> = <span><?php echo $variable->description; ?></span>
		</div>
	<?php endforeach; ?>
</div>
