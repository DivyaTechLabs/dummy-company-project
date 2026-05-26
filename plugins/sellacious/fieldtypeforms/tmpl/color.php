<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  object  $field */
$color = preg_match('/([a-f0-9]{6})/i', $field->value, $matches) ? $matches[1] : 'ffffff';
?>
<button type="button" style="background: <?php echo '#' . $color ?>; width: 24px; height: 22px; border-radius: 50%; border: 1px solid transparent"></button>
