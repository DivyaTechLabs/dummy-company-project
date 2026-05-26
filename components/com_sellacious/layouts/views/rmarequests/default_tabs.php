<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/** @var SellaciousViewRmarequests $this */
$tabs = $this->getTabs();

$active_uri     = JUri::getInstance()->toString(array('path', 'query', 'fragment'));
$link           = JRoute::_('index.php?option=com_sellacious&view=rmarequests', false);
$request_status = $this->state->get('filter.request_status', SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS);
?>
<ul class="nav nav-tabs filter_request_status">
	<?php foreach ($tabs as $tab):
		$active = $tab['value'] == $request_status ? ' active' : ''; ?>
		<li class="nav-item<?php echo $active; ?>">
			<a data-status="<?php echo $tab['value']; ?>" class="nav-link" href="<?php echo $link ?>"><?php echo $tab['name']; ?></a>
		</li>
	<?php endforeach; ?>
</ul>
