<?php
/**
 * @version     2.6.2
 * @package     Sellacious.ctech-bootstrap.startAccordion
 * @subpackage  Layout
 *
 * @copyright   Copyright (C) 2005 - 2019 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */

defined('JPATH_BASE') or die;

/** @var array $displayData */
extract($displayData);

$id = isset($displayData['id']) ? $displayData['id'] : '';

?>
<div class="ctech-wrapper">
	<div class="ctech-accordion" id="<?php echo $id; ?>">
