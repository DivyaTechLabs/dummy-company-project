<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var SellaciousViewProduct $this */
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
?>
<div style="text-align: center;">
	<h1 class="red"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_QUERY_FORM_SUBMIT_SUCCESS_HEADING') ?></h1>
	<h3><?php echo JText::_('COM_SELLACIOUS_PRODUCT_QUERY_FORM_SUBMIT_SUCCESS') ?></h3>
</div>
