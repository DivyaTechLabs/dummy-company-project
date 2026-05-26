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

JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');

/** @var  SellaciousViewCompare $this */
JHtml::_('script', 'sellacious/popper.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.css', array('version' => S_VERSION_CORE, 'relative' => true));

$items = $this->items;
?>
<div class="ctech-wrapper">
	<?php
	if (count($items) == 0)
	{
		echo $this->loadTemplate('nothing');
	}
	else
	{
		echo $this->loadTemplate('specs');
	}
	?>
</div>
