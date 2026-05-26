<?php
/**
 * @version     2.6.2
 * @package     Sellacious.ctech-bootstrap.endTabs
 * @subpackage  Layout
 *
 * @copyright   Copyright (C) 2005 - 2019 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('JPATH_BASE') or die;

/** @var array $displayData */
extract($displayData);

$vertical = isset($displayData['vertical']) ? $displayData['vertical'] : false;
?>

</div>

<?php if ($vertical): ?>
	</div>
	</div>
<?php endif; ?>
</div>
